<?php
session_start();
require_once '../connection.php';
require_once '../functions.php';

// Get the current logged-in user's ID
$IDpaciente = $_SESSION['user_id']; // Ensure the user is logged in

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
              WHERE c.IDcita = ? AND c.IDpaciente = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ii", $cita_id, $IDpaciente);
    $stmt->execute();
    $cita = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    
    if (!$cita) {
        $mensaje = "Cita no encontrada o no pertenece al paciente actual.";
    }
}

// Fetch available treatments
$query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos ORDER BY IDtratamiento";
$result = mysqli_query($con, $query);
$tratamientos = $result->fetch_all(MYSQLI_ASSOC);

// Procesar actualización de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['actualizar_cita'])) {
    $cita_id = $_POST['cita_id'];
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $estado = $_POST['estado'];
    $tratamiento_id = $_POST['tratamiento'];
    $duracion = (int)$_POST['duracion']; // Ensure duracion is cast to an integer
    
    // Validar datos
    if (empty($fecha) || empty($hora) || empty($tratamiento_id)) {
        $mensaje = "Por favor complete todos los campos requeridos";
    } else {
        // Get the current date
        $currentDate = date('Y-m-d');

        // Validate that the selected date is not in the past and not the same as today
        if ($fecha <= $currentDate) {
            $mensaje = "La fecha tiene que ser después de mañana como mínimo.";
        } elseif ($hora < "10:00:00" || $hora > "18:00:00" || $startDateTime->format('H:i') > "18:00") {
            // Validate that the hour is within the allowed range
            $mensaje = "La hora debe estar entre las 10:00 AM y las 6:00 PM.";
        } else {
            // Combine date and time into a single datetime value
            $datetime = $fecha . ' ' . $hora;

            // Calculate fechaFin by adding the duration to the start time
            $startDateTime = new DateTime($datetime);
            $startDateTime->modify("+$duracion hours"); // Add the duration as hours
            $fechaFin = $startDateTime->format('Y-m-d H:i:s');

            // Check for overlapping appointments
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
                // Actualizar en base de datos
                $query = "UPDATE Citas SET 
                          fecha = ?, 
                          estado = ?, 
                          IDtratamiento = ? 
                          WHERE IDcita = ?";
                $stmt = $con->prepare($query);
                $stmt->bind_param("ssii", $datetime, $estado, $tratamiento_id, $cita_id);

                if ($stmt->execute()) {
                    $mensaje = "Cita actualizada correctamente";
                    // Actualizar datos mostrados
                    $cita['fecha'] = $datetime;
                    $cita['estado'] = $estado;
                    $cita['IDtratamiento'] = $tratamiento_id;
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
    <link rel="stylesheet" href="../css/General/editarCita.css">
    <link rel="stylesheet" href="../css/Paciente/editarCita.css">
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-calendar-edit"></i> Editar Cita</h1>
        
        <?php if (!empty($mensaje)): ?>
            <div class="alert alert-<?= strpos($mensaje, 'Error') !== false ? 'danger' : 'success' ?>">
                <i class="fas <?= strpos($mensaje, 'Error') !== false ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i>
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>
        
        <?php if (empty($cita)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i>
                Cita no encontrada
            </div>
        <?php else: ?>
            <div class="patient-card">
                <h2><i class="fas fa-user-injured"></i> Información del Paciente</h2>
                <div class="patient-info">
                    <div class="info-item">
                        <span class="info-label">Nombre completo</span>
                        <span class="info-value"><?= htmlspecialchars($cita['paciente_nombre']) ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Tratamiento actual</span>
                        <span class="info-value"><?= htmlspecialchars($cita['tratamiento_nombre']) ?></span>
                    </div>
                    
                    <div class="info-item">
                        <span class="info-label">Estado de la cita</span>
                        <span class="status-badge status-<?= strtolower($cita['estado']) ?>">
                            <i class="fas <?= 
                                $cita['estado'] == 'Pendiente' ? 'fa-clock' : 
                                ($cita['estado'] == 'Cancelada' ? 'fa-times-circle' : 'fa-check-circle') 
                            ?>"></i>
                            <?= htmlspecialchars($cita['estado']) ?>
                        </span>
                    </div>
                </div>
            </div>
            
            <div class="form-container">
                <form method="POST">
                    <input type="hidden" name="cita_id" value="<?= $cita['IDcita'] ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                            <input type="date" id="fecha" name="fecha" required 
                                   value="<?= htmlspecialchars(date('Y-m-d', strtotime($cita['fecha']))) ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="hora"><i class="far fa-clock"></i> Hora*</label>
                            <input type="time" id="hora" name="hora" required 
                                   value="<?= htmlspecialchars(date('H:i', strtotime($cita['fecha']))) ?>">
                        </div>
                        
                        <div class="form-group">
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
                        
                        <div class="form-group">
                            <label for="estado"><i class="fas fa-info-circle"></i> Estado*</label>
                            <select id="estado" name="estado" required>
                                <option value="Pendiente" <?= $cita['estado'] == 'Pendiente' ? 'selected' : '' ?>>Pendiente</option>
                                <option value="Cancelada" <?= $cita['estado'] == 'Cancelada' ? 'selected' : '' ?>>Cancelada</option>
                                <option value="Completada" <?= $cita['estado'] == 'Completada' ? 'selected' : '' ?>>Completada</option>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="duracion"><i class="fas fa-hourglass-half"></i> Duración</label>
                            <input type="text" id="duracion" name="duracion" readonly 
                                   value="<?= htmlspecialchars($tratamientos[array_search($cita['IDtratamiento'], array_column($tratamientos, 'IDtratamiento'))]['duracion'] ?? '') ?> horas">
                        </div>
                        
                        <div class="form-group">
                            <label for="fechaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
                            <input type="text" id="fechaFin" name="fechaFin" readonly>
                        </div>
                    </div>
                    
                    <div class="button-group">
                        <a href="verCitas_Paciente.php" class="btn btn-secondary">
                            <i class="fas fa-arrow-left"></i> Cancelar
                        </a>
                        <button type="submit" name="actualizar_cita" class="btn btn-primary">
                            <i class="fas fa-save"></i> Guardar Cambios
                        </button>
                    </div>
                </form>
            </div>
        <?php endif; ?>
    </div>
    <script>
    window.tratamientosData = <?= json_encode($tratamientos) ?>;
    window.citaActual = <?= json_encode($cita) ?>;
    window.citaId = <?= isset($cita_id) ? $cita_id : 'null' ?>;
    </script>
    <script src="../scripts/editarCita.js"></script>
</body>
</html>
<?php $con->close(); ?>

