<?php
session_start();
require_once '../connection.php';
require_once '../functions.phap';

// Verificar login y permisos
$user_data = check_login($con);
if ($_SESSION['user_type'] !== 'Personal') {
    header("Location: ../unauthorized.php");
    exit();
}

// Obtener datos de la cita a editar
$cita = [];
$paciente = [];
$tratamientos = [];
$mensaje = '';

if (isset($_GET['id'])) {
    $cita_id = $_GET['id'];
    
    // Obtener información de la cita
    $query = "SELECT c.*, t.nombre as tratamiento_nombre, p.nombre as paciente_nombre 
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

// Obtener lista de tratamientos para el select
$query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos ORDER BY nombre";
$result = $con->query($query);
$tratamientos = $result->fetch_all(MYSQLI_ASSOC);

// Procesar actualización de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cita'])) {
    $cita_id = $_POST['cita_id'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $estado = $_POST['estado'];
    $tratamiento_id = $_POST['tratamiento'];

    //duración del tratamiento seleccionado
    $query = "SELECT duracion FROM Tratamientos WHERE IDtratamiento = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $tratamiento_id);
    $stmt->execute();
    $stmt->bind_result($duracion);
    $stmt->fetch();
    $stmt->close();

    //combinar fecha y hora en un solo valor tipo datetime
    $datetime = $fecha . ' ' . $hora;

    //calcular fechaFin contando desde la fecha y hora inicial
    $startDateTime = new DateTime($datetime);
    $startDateTime->modify("+$duracion hours");
    $fechaFin = $startDateTime->format('Y-m-d H:i:s');

    //fecha actual
    $currentDate = date('Y-m-d');

    //validar fecha
    if ($fecha <= $currentDate) {
        $mensaje = "La fecha tiene que ser después de mañana como mínimo.";
    }

    //validar fecha
    if ($fecha <= $currentDate) {
        $mensaje = "La fecha debe ser un día futuro. No puede ser hoy ni una fecha pasada.";
    }
    //validar rango de hora
    elseif ($hora < "10:00:00" || $hora > "18:00:00" || $startDateTime->format('H:i') > "18:00") {
        $mensaje = "La hora debe estar entre las 10:00 AM y las 6:00 PM.";
    }
    //validar solapamiento de citas
    else {
        $query = "SELECT * FROM Citas WHERE 
                  (fecha <= ? AND fechaFin >= ?) AND IDcita != ? AND estado = 'Pendiente'";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ssi", $fechaFin, $datetime, $cita_id);
        $stmt->execute();
        $overlapping = $stmt->get_result();
        $stmt->close();

        if ($overlapping->num_rows > 0) {
            $mensaje = "Ya existe una cita en ese horario. Por favor, elija otro horario.";
        } else {
            //actualizar la cita en la base de datos
            $query = "UPDATE Citas SET fecha = ?, fechaFin = ?, estado = ?, IDtratamiento = ? WHERE IDcita = ?";
            $stmt = $con->prepare($query);
            $stmt->bind_param("sssii", $datetime, $fechaFin, $estado, $tratamiento_id, $cita_id);

            if ($stmt->execute()) {
                $mensaje = "Cita actualizada correctamente.";
            } else {
                $mensaje = "Error al actualizar la cita: " . $con->error;
            }
            $stmt->close();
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
    <link rel="stylesheet" href="../css/General/editarCita.css">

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
                <form method="POST">
                    <input type="hidden" name="cita_id" value="<?= $cita['IDcita'] ?>">
                    
                    <div class="grid-formulario">
                        <div class="grupo-formulario">
                            <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                            <input type="date" id="fecha" name="fecha" required 
                                   value="<?= htmlspecialchars(date('Y-m-d', strtotime($cita['fecha']))) ?>">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="hora"><i class="far fa-clock"></i> Hora*</label>
                            <input type="time" id="hora" name="hora" required 
                                   value="<?= htmlspecialchars(date('H:i', strtotime($cita['fecha']))) ?>">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="tratamiento"><i class="fas fa-pills"></i> Tratamiento*</label>
                            <select id="tratamiento" name="tratamiento" required>
                                <?php foreach ($tratamientos as $tratamiento): ?>
                                    <option value="<?= $tratamiento['IDtratamiento'] ?>" 
                                            data-duracion="<?= $tratamiento['duracion'] ?>"
                                            <?= $tratamiento['IDtratamiento'] == $cita['IDtratamiento'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($tratamiento['nombre']) ?>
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
                            <label for="duracion"><i class="fas fa-hourglass-half"></i> Duración</label>
                            <input type="text" id="duracion" name="duracion" readonly 
                                   value="<?= htmlspecialchars($tratamientos[array_search($cita['IDtratamiento'], array_column($tratamientos, 'IDtratamiento'))]['duracion'] ?? '') ?> horas">
                        </div>
                        
                        <div class="grupo-formulario">
                            <label for="fechaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
                            <input type="text" id="fechaFin" name="fechaFin" readonly>
                        </div>
                    </div>
                    
                    <div class="grupo-botones">
                        <a href="verCitasPacientes_Doctora.php" class="boton boton-secundario">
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
    <script>
    // Pasamos los datos al JS unificado
    window.pacientesData = <?= $pacientesJSON ?>;
    window.citaId = <?= isset($citaId) ? $citaId : 'null' ?>; // si editamos una cita
    </script>
    <script src="../scripts/editarCita.js"></script>
</body>
</html>
<?php $con->close(); ?>
