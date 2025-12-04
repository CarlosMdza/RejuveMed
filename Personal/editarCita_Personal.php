<?php
session_start();
require_once '../connection.php';
require_once '../functions.php';

//verificar login y permisos
$user_data = check_login($con);
if ($_SESSION['user_type'] !== 'Personal') {
    header("Location: ../unauthorized.php");
    exit();
}

//obtener datos de la cita a editar
$cita = [];
$paciente = [];
$tratamientos = [];
$mensaje = '';

if (isset($_GET['id'])) {
    $cita_id = $_GET['id'];
    
    // Obtener información de la cita
    $query = "SELECT c.*, t.nombre as tratamiento_nombre, p.nombre as paciente_nombre, p.IDpaciente
              FROM Citas c
              JOIN Tratamientos t ON c.IDtratamiento = t.IDtratamiento
              JOIN Pacientes p ON c.IDpaciente = p.IDpaciente
              WHERE c.IDcita = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $cita_id);
    $stmt->execute();
    $cita = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$cita) {
        $mensaje = "Cita no encontrada";
    }
}

//obtener lista de tratamientos para el select
$query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos ORDER BY nombre";
$result = $con->query($query);
$tratamientos = $result->fetch_all(MYSQLI_ASSOC);

//obtener pacientes para autocomplete
$pacientes_query = "SELECT IDpaciente, nombre FROM Pacientes";
$pacientes_result = $con->query($pacientes_query);
$pacientes = [];
while ($row = $pacientes_result->fetch_assoc()) {
    $pacientes[] = [
        'id' => $row['IDpaciente'],
        'nombre_completo' => $row['nombre']
    ];
}

//obtener horarios ocupados si se solicita via AJAX
if (isset($_GET['get_occupied_hours'])) {
    $fecha = $_GET['fecha'];
    $occupiedHours = [];
    
    $query = "SELECT TIME(fecha) as hora, TIME(fechaFin) as horaFin 
          FROM Citas 
          WHERE DATE(fecha) = ? AND estado != 'Cancelada' AND IDcita != ?";
    
    $stmt = $con->prepare($query);
    $stmt->bind_param("si", $fecha, $cita_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($row = $result->fetch_assoc()) {
        $occupiedHours[] = [
            'start' => $row['hora'],
            'end' => $row['horaFin']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($occupiedHours);
    exit;
}

//procesar actualización de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cita'])) {
    $cita_id = $_POST['cita_id'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $estado = $_POST['estado'];
    $tratamiento_id = $_POST['tratamiento'];
    $IDpaciente = $_POST['IDpaciente'];

    //obtener la duración del tratamiento seleccionado
    $query = "SELECT duracion FROM Tratamientos WHERE IDtratamiento = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $tratamiento_id);
    $stmt->execute();
    $stmt->bind_result($duracion);
    $stmt->fetch();
    $stmt->close();

    //combinar fecha y hora en un solo valor datetime
    $horaCompleta = $hora . ':00';
    $datetime = $fecha . ' ' . $horaCompleta;

    //definir horario laboral
    $horaMin = '10:00:00';
    $horaMax = '18:00:00';
    
    //validar tiempo mínimo de anticipación (1 día completo)
    $now = new DateTime('now');
    $now->setTime(0, 0, 0); //considerar el día completo
    
    $datetimeLocal = new DateTime($datetime);
    $diferencia = $now->diff($datetimeLocal);
    
    if ($diferencia->days < 1 || $datetimeLocal <= $now) {
        $mensaje = "Debes agendar con al menos 1 día completo de anticipación.";
    }
    //validar horario laboral
    elseif ($horaCompleta < $horaMin || $horaCompleta > $horaMax) {
        $mensaje = "La hora debe estar entre las 10:00 AM y 6:00 PM.";
    } else {
        //calcular fecha de fin
        $datetimeFinLocal = clone $datetimeLocal;
        $datetimeFinLocal->modify("+$duracion hours");
        
        //validar que no pase de las 18:00 horas
        $horaFin = $datetimeFinLocal->format('H:i:s');
        if ($horaFin > $horaMax) {
            $mensaje = "El tratamiento no puede terminar después de las 18:00. Por favor, elija una hora más temprana o un tratamiento más corto.";
        }
        //validar citas después de 17:00 (incluyendo las 17:00 exactas)
        elseif ($datetimeLocal->format('H:i:s') >= '17:00:00' && $duracion > 1) {
            $mensaje = "Solo se permiten citas de 1 hora después de las 17:00.";
        } else {
            //formatear para consulta SQL
            $fechaBD = $datetimeLocal->format('Y-m-d H:i:s');
            $fechaFinBD = $datetimeFinLocal->format('Y-m-d H:i:s');

            //validar citas superpuestas
            $query = "SELECT * FROM Citas WHERE 
                (fecha < ? AND fechaFin > ?) AND IDcita != ? AND estado != 'Cancelada'";
            $stmt = $con->prepare($query);
            $stmt->bind_param("ssi", $fechaFinBD, $fechaBD, $cita_id);
            $stmt->execute();
            $overlapping = $stmt->get_result();
            $stmt->close();

            if ($overlapping->num_rows > 0) {
                $mensaje = "Ya existe una cita en ese horario. Por favor, elija otro horario.";
            } else {
                //actualizar la cita en la base de datos
                $query = "UPDATE Citas SET fecha = ?, fechaFin = ?, estado = ?, IDtratamiento = ?, IDpaciente = ? WHERE IDcita = ?";
                $stmt = $con->prepare($query);
                $stmt->bind_param("sssiii", $fechaBD, $fechaFinBD, $estado, $tratamiento_id, $IDpaciente, $cita_id);

                if ($stmt->execute()) {
                    $mensaje = "Cita actualizada correctamente.";
                } else {
                    $mensaje = "Error al actualizar la cita: " . $con->error;
                }
                $stmt->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Cita - RejuveMed</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="../css/General/editarCita.css">
    <link rel="stylesheet" href="../css/Personal/editarCita.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
    <div class="contenedor">
        <h1><i class="fas fa-calendar-edit"></i> Editar Cita</h1>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alerta alerta-<?= strpos($mensaje, 'Error') !== false ? 'peligro' : 'exito' ?>">
                <i class="fas <?= strpos($mensaje, 'Error') !== false ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cita)): ?>
            <div class="alerta alerta-peligro">
                <i class="fas fa-exclamation-circle"></i>
                Cita no encontrada
            </div>
        <?php else: ?>
            <div class="tarjeta-paciente">
                <h2><i class="fas fa-user-injured"></i> Información del Paciente</h2>
                <div class="info-paciente">
                    <div class="elemento-info">
                        <span class="etiqueta-info">Nombre completo</span>
                        <span class="valor-info"><?= htmlspecialchars($cita['paciente_nombre']) ?></span>
                    </div>
                    
                    <div class="elemento-info">
                        <span class="etiqueta-info">Tratamiento actual</span>
                        <span class="valor-info"><?= htmlspecialchars($cita['tratamiento_nombre']) ?></span>
                    </div>
                    
                    <div class="elemento-info">
                        <span class="etiqueta-info">Estado de la cita</span>
                        <span class="insignia-estado estado-<?= strtolower($cita['estado']) ?>">
                            <i class="fas <?= 
                                $cita['estado'] == 'Pendiente' ? 'fa-clock' : 
                                ($cita['estado'] == 'Cancelada' ? 'fa-times-circle' : 'fa-check-circle') 
                            ?>"></i>
                            <?= htmlspecialchars($cita['estado']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="contenedor-formulario">
                <form method="POST" id="citaForm">
                    <input type="hidden" name="cita_id" value="<?= $cita['IDcita'] ?>">
                    
                    <div class="grupo-formulario">
                        <label for="paciente"><i class="fas fa-user"></i> Paciente*</label>
                        <input type="text" id="paciente" name="paciente" placeholder="Buscar paciente..." 
                               value="<?= htmlspecialchars($cita['paciente_nombre']) ?>" autocomplete="off">
                        <input type="hidden" id="IDpaciente" name="IDpaciente" value="<?= $cita['IDpaciente'] ?>">
                    </div>
                    
                    <div class="grid-formulario">
                        <div class="grupo-formulario">
                            <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                            <input type="date" id="fecha" name="fecha" required 
                                   min="<?php 
                                        $minDate = new DateTime('now');
                                        $minDate->modify('+1 day');
                                        echo $minDate->format('Y-m-d'); 
                                   ?>"
                                   value="<?= htmlspecialchars(date('Y-m-d', strtotime($cita['fecha']))) ?>">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="hora"><i class="far fa-clock"></i> Hora*</label>
                            <select id="hora" name="hora" required>
                                <option value="">Seleccione una hora</option>
                                <?php 
                                // Generar opciones de hora de 10:00 a 17:00
                                for ($h = 10; $h <= 17; $h++) {
                                    $horaFormato = str_pad($h, 2, '0', STR_PAD_LEFT) . ':00';
                                    $selected = date('H:i', strtotime($cita['fecha'])) == $horaFormato ? 'selected' : '';
                                    echo "<option value='$horaFormato' $selected>$horaFormato</option>";
                                }
                                ?>
                            </select>
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="tratamiento"><i class="fas fa-pills"></i> Tratamiento*</label>
                            <select id="tratamiento" name="tratamiento" required onchange="updateDuration()">
                                <option value="">Seleccione un tratamiento</option>
                                <?php foreach ($tratamientos as $tratamiento): ?>
                                    <option value="<?= $tratamiento['IDtratamiento'] ?>" 
                                            data-duracion="<?= $tratamiento['duracion'] ?>"
                                            <?= $tratamiento['IDtratamiento'] == $cita['IDtratamiento'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tratamiento['nombre']) ?> (Duración: <?= $tratamiento['duracion'] ?> hora<?= $tratamiento['duracion'] > 1 ? 's' : '' ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="estado"><i class="fas fa-info-circle"></i> Estado*</label>
                            <select id="estado" name="estado" required>
                                <option value="Pendiente" <?= $cita['estado'] == 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                <option value="Cancelada" <?= $cita['estado'] == 'Cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                <option value="Completada" <?= $cita['estado'] == 'Completada' ? 'selected' : '' ?>>Completada</option>
                            </select>
                        </div>
                        
                        <div class="grupo-formulario">
                            <label><i class="fas fa-hourglass-half"></i> Duración</label>
                            <div class="duration-display" id="duracion-display">
                                <?php 
                                    $duracionActual = $tratamientos[array_search($cita['IDtratamiento'], array_column($tratamientos, 'IDtratamiento'))]['duracion'] ?? 0;
                                    echo $duracionActual . ' hora' . ($duracionActual > 1 ? 's' : '');
                                ?>
                            </div>
                            <input type="hidden" id="duracion" name="duracion" value="<?= $duracionActual ?>">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="fechaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
                            <input type="text" id="fechaFin" name="fechaFin" readonly
                                   value="<?= date('H:i', strtotime($cita['fechaFin'])) ?>">
                        </div>
                    </div>
                    
                    <div class="grupo-botones">
                        <a href="verCitasPacientes_Personal.php" class="boton boton-secundario">
                            <i class="fas fa-arrow-left"></i> Cancelar
                        </a>
                        <button type="submit" name="actualizar_cita" class="boton boton-primario">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
    window.tratamientosData = <?= json_encode($tratamientos) ?>;
    window.pacientesData = <?= json_encode($pacientes) ?>;
    window.citaActual = <?= json_encode($cita) ?>;
    window.citaId = <?= isset($cita['IDcita']) ? $cita['IDcita'] : 'null' ?>;
    </script>
    <script src="../scripts/editarCita.js"></script>
</body>
</html>
<?php $con->close(); ?>
