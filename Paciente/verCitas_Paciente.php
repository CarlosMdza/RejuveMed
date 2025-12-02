<?php
session_start();
require_once '../connection.php';
require_once '../functions.php';

// Verificar login y obtener datos del paciente
$user_data = check_login($con);
$paciente_id = $_SESSION['user_id'];

// Manejar solicitud AJAX para horarios ocupados
if (isset($_GET['get_occupied_hours'])) {
    $fecha = $_GET['fecha'];
    $occupiedHours = [];
    
    try {
        $query = "SELECT TIME(fecha) as hora, TIME(fechaFin) as horaFin FROM Citas 
                 WHERE DATE(fecha) = ? AND estado != 'Cancelada'";
        $stmt = $con->prepare($query);
        $stmt->bind_param("s", $fecha);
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
        exit();
        
    } catch (Exception $e) {
        error_log("Error al obtener horarios ocupados: " . $e->getMessage());
        header('HTTP/1.1 500 Internal Server Error');
        echo json_encode(['error' => $e->getMessage()]);
        exit();
    }
}

// Procesar cancelación de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cancelar_cita'])) {
    $cita_id = $_POST['cita_id'];
    
    $update_query = "UPDATE Citas SET estado = 'Cancelada' WHERE IDcita = ? AND IDpaciente = ?";
    $stmt = $con->prepare($update_query);
    $stmt->bind_param("ii", $cita_id, $paciente_id);
    $stmt->execute();
    
    if ($stmt->affected_rows > 0) {
        $mensaje = "Cita cancelada correctamente";
    } else {
        $mensaje = "Error al cancelar la cita";
    }
    $stmt->close();
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Procesar edición de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_cita'])) {
    $cita_id = $_POST['cita_id'];
    $nueva_fecha = $_POST['fecha'];
    $nueva_hora = $_POST['hora'];
    
    $nueva_fecha_hora = new DateTime($nueva_fecha . ' ' . $nueva_hora . ':00');
    $ahora = new DateTime();
    
    if ($nueva_fecha_hora <= $ahora) {
        $mensaje = "Error: No puedes reagendar una cita para una fecha/hora pasada";
    } else {
        $duracion = $_POST['duracion'];
        $nueva_fecha_fin = clone $nueva_fecha_hora;
        $nueva_fecha_fin->modify("+$duracion hours");
        
        // Procesar edición de cita
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['editar_cita'])) {
    // ... código de validación de hora y duración ...

    // Lógica para verificar traslape
    // $nueva_fecha_hora y $nueva_fecha_fin ya están calculadas.

    // Check for overlapping appointments, excluding the one being edited
    // La lógica de SQL es: (cita_existente.fecha < nueva_fecha_fin) AND (cita_existente.fechaFin > nueva_fecha_hora)
    $query = "SELECT IDcita FROM Citas WHERE 
              (fecha < ? AND fechaFin > ?) AND IDcita != ? AND estado != 'Cancelada'"; 
    $stmt = $con->prepare($query);
    
    // Aquí se corrige el orden de los parámetros
    $fecha_fin_str = $nueva_fecha_fin->format('Y-m-d H:i:s'); // B.End
    $fecha_str = $nueva_fecha_hora->format('Y-m-d H:i:s');     // B.Start
    
    // Bindear: [ nueva_fecha_fin (B.End), nueva_fecha_hora (B.Start), cita_id ]
    $stmt->bind_param("ssi", $fecha_fin_str, $fecha_str, $cita_id);
    $stmt->execute();
    $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $mensaje = "Error: Ya existe una cita en ese horario";
        } else {
            $update_query = "UPDATE Citas SET fecha = ?, fechaFin = ? WHERE IDcita = ? AND IDpaciente = ?";
            $stmt = $con->prepare($update_query);
            $stmt->bind_param("ssii", $fecha_str, $fecha_fin_str, $cita_id, $paciente_id);
            $stmt->execute();
            
            if ($stmt->affected_rows > 0) {
                $mensaje = "Cita reagendada correctamente";
            } else {
                $mensaje = "Error al reagendar la cita";
            }
        }
        $stmt->close();
    }
    
    header("Location: ".$_SERVER['PHP_SELF']);
    exit();
}

// Actualizar automáticamente citas pasadas pendientes a Canceladas
$ahora = new DateTime();
$query = "UPDATE Citas SET estado = 'Cancelada' 
          WHERE IDpaciente = ? AND estado = 'Pendiente' AND fecha < ?";
$stmt = $con->prepare($query);
$ahora_str = $ahora->format('Y-m-d H:i:s');
$stmt->bind_param("is", $paciente_id, $ahora_str);
$stmt->execute();
$stmt->close();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RejuveMed - Mis Citas</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
      <link rel="stylesheet" href="../css/General/verCitas.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    
</head>
<body>
    <div class="header-container">
        <h1 class="page-title"><i class="fas fa-file-medical"></i> Historial Clínico</h1>
        
        <div class="action-buttons">
            <a href="VerHistorial_Paciente.php" class="btn btn-primary">
                <i class="fas fa-history"></i> Ver Historial
            </a>
            <a href="../verPerfil.php" class="btn btn-outline">
                <i class="fas fa-user"></i> Ver Perfil
            </a>
            <a href="catalogoTratamientos.php" class="btn btn-outline">
                <i class="fas fa-spa"></i> Catálogo
            </a>
        </div>
    </div>

    <!-- Mostrar mensajes -->
    <?php if (!empty($mensaje)): ?>
        <div class="alert alert-<?php echo strpos($mensaje, 'Error') !== false ? 'danger' : 'success'; ?>">
            <i class="fas <?php echo strpos($mensaje, 'Error') !== false ? 'fa-exclamation-circle' : 'fa-check-circle'; ?>"></i>
            <?php echo htmlspecialchars($mensaje); ?>
        </div>
    <?php endif; ?>

    <!-- Contenedor principal -->
    <div class="content-container">
        <!-- Sección izquierda (datos del usuario) -->
        <div class="card">
            <h2 class="card-title"><i class="fas fa-user-circle"></i> Datos del Paciente</h2>
            
            <div class="form-group">
                <label for="nombre">Nombre completo</label>
                <input type="text" id="nombre" name="nombre" readonly 
                       value="<?php echo htmlspecialchars($user_data['nombre'] ?? ''); ?>">
            </div>
            
            <div class="inline-fields">
                <div class="form-group" style="flex: 1;">
                    <label for="edad">Edad</label>
                    <input type="text" id="edad" name="edad" readonly 
                           value="<?php echo htmlspecialchars($user_data['edad'] ?? ''); ?>">
                </div>
                
                <div class="form-group" style="flex: 2;">
                    <label for="telefono">Teléfono</label>
                    <input type="text" id="telefono" name="telefono" readonly
                           value="<?php echo htmlspecialchars($user_data['telefono'] ?? ''); ?>">
                </div>
            </div>
            
            <div class="form-group">
                <label for="detalles">Detalles médicos</label>
                <textarea id="detalles" name="detalles" readonly><?php 
                    echo htmlspecialchars($user_data['detalles'] ?? ''); 
                ?></textarea>
            </div>
        </div>
        
        <!-- Sección derecha (citas agendadas) -->
        <div class="card">
            <h2 class="card-title"><i class="fas fa-calendar-check"></i> Citas Agendadas</h2>
            
            <?php
            // Consulta para obtener las citas con información completa
            $query = "SELECT 
                        c.IDcita,
                        c.fecha, 
                        t.nombre as tratamiento, 
                        t.detalles as descripcion,
                        t.precio,
                        t.duracion,
                        c.estado
                      FROM Citas c
                      JOIN Tratamientos t ON c.IDtratamiento = t.IDtratamiento
                      WHERE c.IDpaciente = ? AND c.estado != 'Cancelada'
                      ORDER BY c.fecha";
            
            $stmt = $con->prepare($query);
            $stmt->bind_param("i", $paciente_id);
            $stmt->execute();
            $result = $stmt->get_result();
            
            if ($result->num_rows > 0) {
                while ($row = $result->fetch_assoc()) {
                    // Formatear fecha y hora
                    $fecha_obj = new DateTime($row['fecha']);
                    $fecha_formateada = $fecha_obj->format('d/m/Y');
                    $hora_formateada = $fecha_obj->format('H:i a');
                    $fecha_iso = $fecha_obj->format('Y-m-d');
                    $hora_iso = $fecha_obj->format('H:i');

                    // Calcular si faltan menos de 24 horas para la cita
                    $ahora = new DateTime();
                    $diferencia = $ahora->diff($fecha_obj);
                    $horas_restantes = ($diferencia->days * 24) + $diferencia->h;
                    $puede_editar = ($horas_restantes >= 24 && strtolower($row['estado']) == 'pendiente');

                    // Formatear precio
                    $precio_formateado = '$' . number_format($row['precio'], 2);

                    // Determinar clases CSS según el estado
                    $clase_estado = 'appointment-' . strtolower($row['estado']);
                    $clase_status = 'status-' . strtolower($row['estado']);

                    echo '<div class="appointment-item">';
                    echo '<div class="appointment-card '.$clase_estado.'">';
                    echo '<span class="appointment-status '.$clase_status.'">';
                    $icono = (strtolower($row['estado']) == 'pendiente') ? 'fa-clock' : 
                            ((strtolower($row['estado']) == 'cancelada') ? 'fa-times-circle' : 'fa-check-circle');
                    echo '<i class="fas '.$icono.'"></i> ' . htmlspecialchars($row['estado']);
                    echo '</span>';
                    
                    echo '<div class="appointment-field">Fecha y hora</div>';
                    echo '<div class="appointment-value">'.htmlspecialchars($fecha_formateada).' a las '.htmlspecialchars($hora_formateada).'</div>';
                    
                    echo '<div class="appointment-field">Tratamiento</div>';
                    echo '<div class="appointment-value">'.htmlspecialchars($row['tratamiento']).'</div>';
                    
                    echo '<div class="appointment-field">Precio</div>';
                    echo '<div class="appointment-value">'.htmlspecialchars($precio_formateado).'</div>';
                    
                    echo '<div class="appointment-field">Descripción</div>';
                    echo '<div class="appointment-value">'.nl2br(htmlspecialchars($row['descripcion'])).'</div>';
                    echo '</div>';

                    echo '<div class="appointment-actions">';
                    
                    // Botón de editar (solo para citas pendientes y con más de 24 horas)
                    if (strtolower($row['estado']) == 'pendiente') {
                        if ($puede_editar) {
                            echo '<button type="button" class="btn btn-outline btn-sm editar-cita-btn" 
                                  data-id="'.$row['IDcita'].'"
                                  data-fecha="'.$fecha_iso.'"
                                  data-hora="'.$hora_iso.'"
                                  data-duracion="'.$row['duracion'].'">
                                <i class="fas fa-edit"></i> Editar
                            </button>';
                        } else {
                            echo '<button type="button" class="btn btn-disabled btn-sm" title="No se puede editar con menos de 24 horas de anticipación">
                                <i class="fas fa-edit"></i> Editar
                            </button>';
                        }
                    }

                    // Botón de cancelar (solo para citas pendientes)
                    if (strtolower($row['estado']) == 'pendiente') {
                        echo '<form method="POST" style="display: inline;">';
                        echo '<input type="hidden" name="cita_id" value="'.$row['IDcita'].'">';
                        echo '<button type="submit" name="cancelar_cita" class="btn btn-danger btn-sm">';
                        echo '<i class="fas fa-times"></i> Cancelar';
                        echo '</button>';
                        echo '</form>';
                    }
                    
                    echo '</div>';
                    echo '</div>';
                }
            } else {
                echo '<div class="no-appointments">';
                echo '<i class="far fa-calendar-times" style="font-size: 24px; margin-bottom: 10px;"></i>';
                echo '<p>No tienes citas agendadas actualmente</p>';
                echo '</div>';
            }
            
            $stmt->close();
            $con->close();
            ?>
        </div>
    </div>

    <!-- Modal para editar cita -->
    <div id="editarCitaModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title"><i class="fas fa-calendar-edit"></i> Reagendar Cita</h2>
                <span class="close-modal">&times;</span>
            </div>
            
            <form id="editarCitaForm" method="POST" class="modal-form">
                <input type="hidden" name="cita_id" id="modalCitaId">
                <input type="hidden" name="duracion" id="modalDuracion">
                <input type="hidden" name="editar_cita" value="1">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="modalFecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                        <input type="date" id="modalFecha" name="fecha" required min="<?php 
                            $minDate = new DateTime('now');
                            $minDate->modify('+1 day');
                            echo $minDate->format('Y-m-d'); 
                        ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="modalHora"><i class="far fa-clock"></i> Hora*</label>
                        <select id="modalHora" name="hora" required>
                            <option value="">Seleccione una hora</option>
                            <?php 
                            for ($h = 10; $h <= 17; $h++) {
                                echo '<option value="'.str_pad($h, 2, '0', STR_PAD_LEFT).':00">'.str_pad($h, 2, '0', STR_PAD_LEFT).':00</option>';
                            }
                            ?>
                        </select>
                    </div>
                </div>
                
                <div class="form-row">
                    <div class="form-group">
                        <label><i class="fas fa-hourglass-half"></i> Duración</label>
                        <div class="duration-display" id="modalDuracionDisplay">Seleccione un tratamiento</div>
                    </div>
                    
                    <div class="form-group">
                        <label for="modalFechaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
                        <input type="text" id="modalFechaFin" name="fechaFin" readonly>
                    </div>
                </div>
                
                <div class="alert alert-danger" id="modalError" style="display: none;">
                    <i class="fas fa-exclamation-circle"></i>
                    <span id="modalErrorText"></span>
                </div>
                
                <div class="button-group">
                    <button type="button" class="btn btn-secondary close-modal-btn">
                        <i class="fas fa-times"></i> Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> Guardar Cambios
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="../scripts/verCitas.js"></script>
    <script src="../scripts/verCitas_Paciente.js"></script>
</body>
</html>
