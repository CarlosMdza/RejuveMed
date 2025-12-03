<?php
session_start();
include("../connection.php");
include("../functions.php");

//verificación de usuario
$user_data = check_login($con);
if ($_SESSION['user_type'] !== 'Paciente') {
    header("Location: ../login.php");
    die();
}

$id_paciente = $user_data['IDpaciente'];
$fecha_actual = date('Y-m-d H:i:s');

//obtener datos del paciente (nombre y edad)
$paciente_query = "SELECT nombre, edad FROM Pacientes WHERE IDpaciente = ?";
$paciente_stmt = $con->prepare($paciente_query);
$paciente_stmt->bind_param("i", $id_paciente);
$paciente_stmt->execute();
$paciente_result = $paciente_stmt->get_result();
$paciente_data = $paciente_result->fetch_assoc();

//obtener historial médico del paciente
$historial_query = "SELECT * FROM `Historial Medico` WHERE idpaciente = ?";
$historial_stmt = $con->prepare($historial_query);
$historial_stmt->bind_param("i", $id_paciente);
$historial_stmt->execute();
$historial_result = $historial_stmt->get_result();
$historial_data = $historial_result->fetch_assoc();

//procesar actualización del historial
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['actualizar_historial'])) {
    $nuevos_detalles = $_POST['detalles'];
    
    if ($historial_data) {
        //actualizar historial existente
        $update_query = "UPDATE `Historial Medico` SET detalles = ? WHERE idpaciente = ?";
        $update_stmt = $con->prepare($update_query);
        $update_stmt->bind_param("si", $nuevos_detalles, $id_paciente);
        $update_stmt->execute();
    } else {
        //crear nuevo registro de historial
        $insert_query = "INSERT INTO `Historial Medico` (idpaciente, detalles) VALUES (?, ?)";
        $insert_stmt = $con->prepare($insert_query);
        $insert_stmt->bind_param("is", $id_paciente, $nuevos_detalles);
        $insert_stmt->execute();
    }
    
    //recargar los datos actualizados
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

//consulta de procedimientos realizados (modificada)
$query = "SELECT c.IDcita, c.fecha, t.nombre as tratamiento
          FROM Citas c
          JOIN Tratamientos t ON c.idtratamiento = t.IDtratamiento
          WHERE c.idpaciente = ? AND c.fecha < ? AND c.estado = 'completada'
          ORDER BY c.fecha DESC";
$stmt = $con->prepare($query);
$stmt->bind_param("is", $id_paciente, $fecha_actual);
$stmt->execute();
$result = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mi Historial Médico | VisionClinic</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="../css/General/verCitas.css">
  <link rel="stylesheet" href="../css/Paciente/verCitas.css">
</head>
<body>
    <div class="encabezado">
        <div class="contenedor">
            <h1><i class="fas fa-file-medical"></i> Historial Médico</h1>
            <p>Registro completo de tus procedimientos y detalles médicos</p>
        </div>
    </div>

    <div class="contenedor">
        <button onclick="window.location.href='catalogoTratamientos.php'" class="back-button glass-card">
            <i class="fas fa-arrow-left"></i> Volver al Panel
        </button>

        <div class="historial-container glass-card">
            <!--sección de Información del Paciente -->
            <div class="historial-section">
                <h2 class="section-title">
                    <i class="fas fa-user"></i> Información del Paciente
                </h2>
                <div class="info-paciente glass-card">
                    <p><strong>Nombre:</strong> <?php echo htmlspecialchars($paciente_data['nombre']); ?></p>
                    <p><strong>Edad:</strong> <?php echo htmlspecialchars($paciente_data['edad']); ?> años</p>
                </div>
            </div>

            <!-- Sección de Edición del Historial Médico -->
            <div class="historial-section">
                <h2 class="titulo-seccion">
                    <i class="fas fa-edit"></i> Mis Datos Médicos
                </h2>
                
                <div id="viewMode" class="view-mode">
                    <div class="editable-text glass-card">
                        <?php echo !empty($historial_data['detalles']) ? nl2br(htmlspecialchars($historial_data['detalles'])) : 'No hay información médica registrada.'; ?>
                    </div>
                    <button id="editButton" class="boton btn-warning">
                        <i class="fas fa-edit"></i> Editar Historial
                    </button>
                </div>
                
                <form id="editMode" method="POST" class="historial-form edit-mode">
                    <div class="grupo-formulario">
                        <label for="detalles">Detalles de mi historial médico:</label>
                        <textarea id="detalles" name="detalles" class="control-formulario glass-card" 
                                  placeholder="Describe cualquier condición médica, alergias, medicamentos, etc."><?php 
                                  echo htmlspecialchars($historial_data['detalles'] ?? ''); ?></textarea>
                    </div>
                    
                    <button type="submit" name="actualizar_historial" class="boton btn-success">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                    <button type="button" id="cancelEdit" class="boton boton-primario">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                </form>
            </div>

            <!--sección de Procedimientos Realizados -->
            <div class="historial-section">
                <h2 class="titulo-seccion">
                    <i class="fas fa-procedures"></i> Procedimientos Realizados
                </h2>
                
                <?php if ($result->num_rows > 0): ?>
                    <?php while ($row = $result->fetch_assoc()): ?>
                        <div class="historial-item glass-card">
                            <div class="historial-header">
                                <span class="tratamiento-nombre"><?php echo htmlspecialchars($row['tratamiento']); ?></span>
                                <span class="tratamiento-fecha">
                                    <i class="far fa-calendar-alt"></i> 
                                    <?php echo date('d/m/Y H:i', strtotime($row['fecha'])); ?>
                                </span>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php else: ?>
                    <div class="no-historial glass-card">
                        <i class="fas fa-file-import"></i>
                        <h3>No hay procedimientos realizados</h3>
                        <p>No se encontraron tratamientos completados en tu historial</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="../scripts/verHistorial_Paciente.js"></script>
</body>
</html>