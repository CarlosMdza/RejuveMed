<?php
session_start();
require_once('../connection.php');
require_once('../functions.php');

// Verificar login
$personal_data = check_login($con);
$personal_id = $_SESSION['user_id'];

function showSweetAlert($icon, $title, $text, $redirect = null) {
  echo "<script>
  document.addEventListener('DOMContentLoaded', function() {
      Swal.fire({
          icon: '$icon',
          title: '$title',
          text: '$text',
          confirmButtonColor: '#3085d6'
      })";
  if ($redirect) {
      echo ".then((result) => { if (result.isConfirmed) { window.location.href = '$redirect'; } })";
  }
  echo ";});
  </script>";
}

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

// Procesar búsqueda de pacientes
$pacientes = [];
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['search'])) {
    $search_term = $_GET['search'];
    $query = "SELECT IDpaciente, nombre, edad, telefono, detalles FROM Pacientes 
              WHERE nombre LIKE ? OR telefono LIKE ?";
    $stmt = $con->prepare($query);
    $search_param = "%$search_term%";
    $stmt->bind_param("ss", $search_param, $search_param);
    $stmt->execute();
    $result = $stmt->get_result();
    $pacientes = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Obtener datos de un paciente específico
$paciente_actual = null;
$historial_medico = null;
$citas = [];
$error_message = '';
$success_message = '';

if (isset($_GET['success']) && $_GET['success'] == 1) {
    $success_message = "La cita se agendó correctamente.";
}

if (isset($_GET['paciente_id'])) {
    $paciente_id = $_GET['paciente_id'];

    // Query para obtener detalles del paciente
    $query = "SELECT * FROM Pacientes WHERE IDpaciente = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $paciente_actual = $result->fetch_assoc();
    $stmt->close();

    // Obtener citas del paciente
    $query_citas = "SELECT c.IDcita, c.fecha, t.nombre as tratamiento, c.estado, 
                TIMESTAMPDIFF(HOUR, c.fecha, c.fechaFin) as duracion_real 
                FROM Citas c
                JOIN Tratamientos t ON c.IDtratamiento = t.IDtratamiento
                WHERE c.IDpaciente = ?
                ORDER BY c.fecha ASC";
    $stmt = $con->prepare($query_citas);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $citas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

// Procesar agendamiento de nueva cita
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['agendar_cita'])) {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $IDtratamiento = $_POST['IDtratamiento'];
    $duracion = (int)$_POST['duracion'];
    $paciente_id = $_POST['paciente_id'];
    $estado = 'Pendiente';

    // Combine date and time into a single datetime value
    $datetime = $fecha . ' ' . $hora . ':00';

    // Calculate fechaFin by adding the selected duration to the start time
    $startDateTime = new DateTime($datetime);
    $startDateTime->modify("+$duracion hours");
    $fechaFin = $startDateTime->format('Y-m-d H:i:s');
    
   // Validate that the hour is within the allowed range
  $hora_inicio = new DateTime($hora . ':00'); // Hora de inicio seleccionada
  if ($hora_inicio->format('H') < 10 || $hora_inicio->format('H') >= 18) {
      showSweetAlert('error', 'Horario no válido', 'La hora de inicio debe ser entre las 10:00 AM y las 5:00 PM.', null);
      exit;
  }

  // Validate the end time
  if ($startDateTime->format('H:i') > "18:00") {
      showSweetAlert('error', 'Horario no válido', 'El fin del tratamiento no debe exceder las 6:00 PM.', null);
      exit;
  }

  
    // Check for overlapping appointments
    // La fórmula correcta para un traslape estricto es:
    // (CitaExistente.fecha < NuevaCita.fechaFin) AND (CitaExistente.fechaFin > NuevaCita.datetime)
    $query = "SELECT * FROM Citas WHERE 
              (fecha < ? AND fechaFin > ?) AND estado != 'Cancelada'";
    $stmt = $con->prepare($query);
    
    // Parámetros: [ NuevaCita.fechaFin, NuevaCita.datetime ]
    $stmt->bind_param("ss", $fechaFin, $datetime); // El orden es el mismo, pero el operador SQL es clave
    
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        showSweetAlert('warning', 'Horario ocupado', 'Ya existe una cita en ese horario. Por favor, elija otro.', null);
    } else {
        // Insert the new appointment into the Citas table
        $query = "INSERT INTO Citas (fecha, fechaFin, IDpaciente, IDtratamiento, estado) VALUES (?, ?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("sssis", $datetime, $fechaFin, $paciente_id, $IDtratamiento, $estado);

        if ($stmt->execute()) {
            header("Location: verCitasPacientes_Personal.php?paciente_id=$paciente_id&success=1");
            exit;
        } else {
            $error_message = "Error al agendar la cita: " . $con->error;
        }
        $stmt->close();
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vista Recepcionista - RejuveMed</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="../css/General/verCitas.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</head>

<body>
  <div class="sidebar">
    <form action="" method="GET" class="search-container">
      <i class="fas fa-search search-icon"></i>
      <input type="search" name="search" class="search-input" 
             placeholder="Buscar paciente..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
    </form>

    <h2 class="sidebar-title"><i class="fas fa-users"></i> Pacientes</h2>
    <ul class="patient-list">
      <?php if (!empty($pacientes)): ?>
        <?php foreach ($pacientes as $paciente): ?>
          <li class="patient-item <?= (isset($_GET['paciente_id']) && $_GET['paciente_id'] == $paciente['IDpaciente']) ? 'active' : '' ?>"
              onclick="window.location.href='?search=<?= urlencode($_GET['search'] ?? '') ?>&paciente_id=<?= $paciente['IDpaciente'] ?>'">
            <div class="patient-name"><?= htmlspecialchars($paciente['nombre']) ?></div>
            <div class="patient-age"><?= htmlspecialchars($paciente['edad']) ?> años</div>
          </li>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="empty-state">
          <i class="fas fa-search"></i>
          <p>Ingrese un término de búsqueda</p>
        </div>
      <?php endif; ?>
    </ul>
  </div>

  <div class="main-content">
    <?php if (isset($paciente_actual)): ?>
      <div class="tarjeta-paciente">
        <h2 class="card-title"><i class="fas fa-user-injured"></i> Información del Paciente</h2>
        
        <?php if (!empty($success_message)): ?>
          <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
          </div>
        <?php elseif (!empty($error_message)): ?>
          <div class="alert alert-danger">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
          </div>
        <?php endif; ?>

        <div class="form-grid">
          <div class="grupo-formulario">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" readonly
                   value="<?= htmlspecialchars($paciente_actual['nombre'] ?? '') ?>">
          </div>

          <div class="grupo-formulario">
            <label for="edad">Edad</label>
            <input type="text" id="edad" name="edad" readonly
                   value="<?= htmlspecialchars($paciente_actual['edad'] ?? '') ?>">
          </div>

          <div class="grupo-formulario">
            <label for="telefono">Teléfono</label>
            <input type="text" id="telefono" name="telefono" readonly
                   value="<?= htmlspecialchars($paciente_actual['telefono'] ?? '') ?>">
          </div>
        </div>

        <h3 class="section-title"><i class="fas fa-info-circle"></i> Detalles</h3>
        <div class="grupo-formulario">
          <textarea id="detalles" name="detalles" readonly><?= 
            htmlspecialchars($paciente_actual['detalles'] ?? '') 
          ?></textarea>
        </div>

        <h3 class="section-title"><i class="fas fa-calendar-check"></i> Citas Agendadas</h3>
        <ul class="appointments-list">
          <?php if (!empty($citas)): ?>
            <?php foreach ($citas as $cita): 
              // Determinar clase CSS según el estado
              $clase_estado = 'appointment-' . strtolower($cita['estado']);
              $clase_status = 'status-' . strtolower($cita['estado']);
              
              // Formatear fecha y hora
              $fecha_obj = new DateTime($cita['fecha']);
              $fecha_formateada = $fecha_obj->format('d/m/Y H:i');
            ?>
              <li class="appointment-item <?= $clase_estado ?>">
                <span class="appointment-status <?= $clase_status ?>">
                  <?php 
                    $icono = (strtolower($cita['estado']) == 'pendiente') ? 'fa-clock' : 
                            ((strtolower($cita['estado']) == 'cancelada') ? 'fa-times-circle' : 'fa-check-circle');
                  ?>
                  <i class="fas <?= $icono ?>"></i> <?= htmlspecialchars($cita['estado']) ?>
                </span>
                
                <div class="appointment-field">Fecha y Hora</div>
                <div class="appointment-value"><?= htmlspecialchars($fecha_formateada) ?></div>
                
                <div class="appointment-field">Tratamiento</div>
                <div class="appointment-value"><?= htmlspecialchars($cita['tratamiento']) ?></div>
                
                <div class="appointment-field">Duración</div>
                <div class="appointment-value"><?= htmlspecialchars($cita['duracion_real']) ?> hora<?= $cita['duracion_real'] > 1 ? 's' : '' ?></div>
                
                <div class="appointment-actions">
                  <a href="editarCita_Personal.php?id=<?= $cita['IDcita'] ?>" class="edit-link">
                    <i class="fas fa-edit"></i> Editar Cita
                  </a>
                </div>
              </li>
            <?php endforeach; ?>
          <?php else: ?>
            <div class="empty-state">
              <i class="far fa-calendar-times"></i>
              <p>No hay citas agendadas</p>
            </div>
          <?php endif; ?>
        </ul>

        <!-- Formulario de Nueva Cita -->
        <h3 class="section-title"><i class="fas fa-plus-circle"></i> Nueva Cita</h3>
        <form method="POST" id="citaForm" class="appointment-form">
          <input type="hidden" name="paciente_id" value="<?= $paciente_actual['IDpaciente'] ?>">
          
          <div class="form-grid">
            <div class="form-group">
              <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
              <input type="date" id="fecha" name="fecha" required>
            </div>
            <div class="form-group">
              <label for="hora"><i class="far fa-clock"></i> Hora*</label>
              <select id="hora" name="hora" required>
                <option value="">Seleccione una hora</option>
                <?php 
                for ($h = 10; $h <= 17; $h++) {
                  echo '<option value="'.str_pad($h, 2, '0', STR_PAD_LEFT).':00">'.str_pad($h, 2, '0', STR_PAD_LEFT).':00</option>';
                }
                ?>
              </select>
            </div>
          </div>
         
          <div class="form-group">
            <label for="IDtratamiento"><i class="fas fa-pills"></i> Tratamiento*</label>
            <select id="IDtratamiento" name="IDtratamiento" required>
                <option value="">Seleccione un tratamiento</option>
                <?php
                $query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos";
                $result = $con->query($query);
                while ($tratamiento = $result->fetch_assoc()):
                ?>
                    <option value="<?= $tratamiento['IDtratamiento'] ?>" data-duracion="<?= $tratamiento['duracion'] ?>">
                        <?= htmlspecialchars($tratamiento['nombre']) ?>
                    </option>
                <?php endwhile; ?>
            </select>
          </div>

          <div class="form-grid">
            <div class="form-group">
              <label><i class="fas fa-hourglass-half"></i> Duración</label>
              <div class="duration-display" id="duracion-display">Seleccione un tratamiento</div>
              <input type="hidden" id="duracion" name="duracion">
            </div>
            <div class="form-group">
              <label for="horaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
              <input type="text" id="horaFin" name="horaFin" readonly>
            </div>
          </div>

          <div class="form-actions">
            <button type="submit" name="agendar_cita" class="boton boton-primario">
              <i class="fas fa-calendar-plus"></i> Agendar Cita
            </button>
          </div>
        </form>
      </div>
    <?php else: ?>
      <div class="tarjeta-paciente">
        <div class="empty-state">
          <i class="fas fa-user-injured"></i>
          <h2>Seleccione un paciente</h2>
          <p>Busque y seleccione un paciente de la lista para ver su información médica y citas.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="botones-navegacion">
    <button class="boton-navegacion" onclick="window.location.href='CtalogoRecepcionista.php'">
      <i class="fas fa-pills"></i> Tratamientos
    </button>
  </div>
  <script src="../scripts/verCitas.js" type="module"></script>
<script src="../scripts/verCitasPacientes_Personal.js" type="module"></script>
</body>
</html>
<?php $con->close(); ?>