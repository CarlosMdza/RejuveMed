<?php
session_start();
require_once('../connection.php');
require_once('../functions.php');

//verificar login
$doctor_data = check_login($con);

// --- Bloque AJAX para Horarios Ocupados ---
if (isset($_GET['get_occupied_hours']) && isset($_GET['fecha'])) {
    header('Content-Type: application/json');
    $fecha_consulta = $_GET['fecha'];
    
    //obtener todas las citas PENDIENTES que se superponen con ese día
    $query = "SELECT 
                DATE_FORMAT(fecha, '%H:%i:%s') as start, 
                DATE_FORMAT(fechaFin, '%H:%i:%s') as end 
              FROM Citas 
              WHERE DATE(fecha) = ? AND estado = 'Pendiente'";
    
    $stmt = $con->prepare($query);
    $stmt->bind_param("s", $fecha_consulta);
    $stmt->execute();
    $result = $stmt->get_result();
    $occupied_hours = $result->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
    
    //devolver el resultado como JSON
    echo json_encode($occupied_hours);
    $con->close();
    exit;
}
// ----------------------------------------

$doctor_id = $_SESSION['user_id'];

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

//procesamiento de búsqueda de pacientes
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

//obtener datos de un paciente específico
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

    //query para obtener detalles del paciente
    $query = "SELECT * FROM Pacientes WHERE IDpaciente = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $paciente_actual = $result->fetch_assoc();
    $stmt->close();

    //query para obtener historial médico
    $query_historial = "SELECT detalles FROM `Historial Medico` WHERE IDpaciente = ?";
    $stmt = $con->prepare($query_historial);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $result_historial = $stmt->get_result();
    $historial_medico = $result_historial->fetch_assoc();
    $stmt->close();

    //obtener citas del paciente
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

//procesar agendamiento de nueva cita
if ($_SERVER['REQUEST_METHOD'] == "POST" && isset($_POST['agendar_cita'])) {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $IDtratamiento = $_POST['IDtratamiento'];
    $duracion = (int)$_POST['duracion']; //usar la duración seleccionada
    $paciente_id = $_POST['paciente_id'];
    $estado = 'Pendiente';

    //combinar fecha y hora
    $datetime = $fecha . ' ' . $hora . ':00';
            
    //validar el timepo entre las 10 am y 6 pm
    $horaMin = '10:00:00';
    $horaMax = '18:00:00';
    $horaCompleta = $hora . ':00';
    
    if ($horaCompleta < $horaMin || $horaCompleta > $horaMax) {
        showSweetAlert('error', 'Error', 'La hora debe estar entre las 10:00 AM y 6:00 PM.', 'pacienteAgendarCita_Personal.php');
        exit;
    }

    $startDateTime = new DateTime($datetime);
    $endDateTime = clone $startDateTime;
    $endDateTime->modify("+$duracion hours");
                
    $fechaFin = $endDateTime->format('Y-m-d H:i:s');
    $datetime = $startDateTime->format('Y-m-d H:i:s');

    //revisar por citas superpuestas
    $query = "SELECT * FROM Citas WHERE (fecha <= ? AND fechaFin >= ?) AND estado = 'Pendiente'";
    $stmt = $con->prepare($query);
    $stmt->bind_param("ss", $fechaFin, $datetime);
    $stmt->execute();
    $result = $stmt->get_result();
    $stmt->close();

    if ($result->num_rows > 0) {
        showSweetAlert('warning', 'Horario ocupado', 'Ya existe una cita en ese horario. Por favor, elija otro.', 'verCitasPacientes_Doctora.php');
    } else {
        //insertar la nueva cita en la tabla Citas
        $query = "INSERT INTO Citas (fecha, fechaFin, IDpaciente, IDtratamiento, estado) VALUES (?, ?, ?, ?, ?)";
        $stmt = $con->prepare($query);
        $stmt->bind_param("sssis", $datetime, $fechaFin, $paciente_id, $IDtratamiento, $estado);

        if ($stmt->execute()) {
            header("Location: verCitasPacientes_Doctora.php?paciente_id=$paciente_id&success=1");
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
  <title>Vista Doctor - RejuveMed</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
  <link rel="stylesheet" href="../css/General/verCitas.css">
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>

<body>
  <div class="barra-lateral">
    <form action="" method="GET" class="contenedor-busqueda">
      <i class="fas fa-search icono-busqueda"></i>
      <input type="search" name="search" class="entrada-busqueda" 
             placeholder="Buscar paciente..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
    </form>

    <h2 class="titulo-barra-lateral"><i class="fas fa-users"></i> Pacientes</h2>
    <ul class="lista-pacientes">
      <?php if (!empty($pacientes)): ?>
        <?php foreach ($pacientes as $paciente): ?>
          <li class="elemento-paciente <?= (isset($_GET['paciente_id']) && $_GET['paciente_id'] == $paciente['IDpaciente']) ? 'active' : '' ?>"
              onclick="window.location.href='?search=<?= urlencode($_GET['search'] ?? '') ?>&paciente_id=<?= $paciente['IDpaciente'] ?>'">
            <div class="nombre-paciente"><?= htmlspecialchars($paciente['nombre']) ?></div>
            <div class="edad-paciente"><?= htmlspecialchars($paciente['edad']) ?> años</div>
          </li>
        <?php endforeach; ?>
      <?php else: ?>
        <div class="estado-vacio">
          <i class="fas fa-search"></i>
          <p>Ingrese un término de búsqueda</p>
        </div>
      <?php endif; ?>
    </ul>
  </div>

  <div class="main-content">
    <?php if (isset($paciente_actual)): ?>
      <div class="tarjeta-paciente">
        <h2 class="titulo-tarjeta"><i class="fas fa-user-injured"></i> Información del Paciente</h2>
        
        <?php if (!empty($success_message)): ?>
          <div class="alerta alerta-exito">
            <i class="fas fa-check-circle"></i> <?= htmlspecialchars($success_message) ?>
          </div>
        <?php elseif (!empty($error_message)): ?>
          <div class="alerta alerta-peligro">
            <i class="fas fa-exclamation-circle"></i> <?= htmlspecialchars($error_message) ?>
          </div>
        <?php endif; ?>

        <div class="grid-formulario">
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

        <h3 class="titulo-seccion"><i class="fas fa-info-circle"></i> Detalles</h3>
        <div class="grupo-formulario">
          <textarea id="detalles" name="detalles" readonly><?= 
            htmlspecialchars($paciente_actual['detalles'] ?? '') 
          ?></textarea>
        </div>

        <h3 class="titulo-seccion"><i class="fas fa-file-medical"></i> Historial Médico</h3>
        <div class="grupo-formulario">
          <textarea id="historial" name="historial" readonly><?= 
            htmlspecialchars($historial_medico['detalles'] ?? '') 
          ?></textarea>
        </div>

        <h3 class="titulo-seccion"><i class="fas fa-calendar-check"></i> Citas Agendadas</h3>
        <ul class="lista-citas">
    <?php if (!empty($citas)): ?>
        <?php foreach ($citas as $cita): ?>
            <li class="elemento-cita">
                <div class="campo-cita">Fecha y Hora</div>
                <div class="valor-cita"><?= htmlspecialchars($cita['fecha']) ?></div>
                
                <div class="campo-cita">Tratamiento</div>
                <div class="valor-cita"><?= htmlspecialchars($cita['tratamiento']) ?></div>
                
                <div class="campo-cita">Estado</div>
                <div class="valor-cita"><?= htmlspecialchars($cita['estado']) ?></div>
                
                <div class="campo-cita">Duración</div>
                <div class="valor-cita"><?= htmlspecialchars($cita['duracion_real']) ?> hora<?= $cita['duracion_real'] > 1 ? 's' : '' ?></div>
                
                <div class="acciones-cita">
                    <a href="EditarCita.php?id=<?= $cita['IDcita'] ?>" class="enlace-editar">
                        <i class="fas fa-edit"></i> Editar Cita
                    </a>
                </div>
            </li>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="estado-vacio">
            <i class="far fa-calendar-times"></i>
            <p>No hay citas agendadas</p>
        </div>
    <?php endif; ?>
</ul>

        <!--formulario de Nueva Cita -->
        <h3 class="titulo-seccion"><i class="fas fa-plus-circle"></i> Nueva Cita</h3>
        
        <form method="POST" id="citaForm" class="formulario-cita">
          <input type="hidden" name="paciente_id" value="<?= $paciente_actual['IDpaciente'] ?>">
          
          <div class="grid-formulario">
            <div class="grupo-formulario">
                    <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                    <input type="date" id="fecha" name="fecha" required min="<?php 
                        $minDate = new DateTime('now');
                        $minDate->modify('+1 day');
                        echo $minDate->format('Y-m-d'); 
                    ?>">
            </div>
            <div class="grupo-formulario">
              <label for="hora">Hora</label>
              <input type="time" id="hora" name="hora" required min="10:00" max="18:00"  step="3600">
            </div>
          </div>
         
          <div class="grupo-formulario">
            <label for="tratamiento">Tratamiento</label>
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

          <div class="grid-formulario">
            <div class="grupo-formulario">
              <label for="duracion">Duración</label>
              <select id="duracion" name="duracion" required>
                <option value="">Seleccione la duración</option>
              </select>
            </div>
            <div class="grupo-formulario">
              <label for="horaFin">Hora de Fin</label>
              <input type="text" id="horaFin" name="horaFin" readonly>
            </div>
          </div>

          <div class="acciones-formulario">
            <button type="submit" name="agendar_cita" class="boton boton-primario">
              <i class="fas fa-calendar-plus"></i> Agendar Cita
            </button>
          </div>
        </form>
      </div>
    <?php else: ?>
      <div class="tarjeta-paciente">
        <div class="estado-vacio">
          <i class="fas fa-user-injured"></i>
          <h2>Seleccione un paciente</h2>
          <p>Busque y seleccione un paciente de la lista para ver su información médica y citas.</p>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <div class="botones-navegacion">
    <button class="boton-navegacion" onclick="window.location.href='tablaPersonal.php'">
      <i class="fas fa-user-shield"></i> Personal
    </button>
    <button class="boton-navegacion" onclick="window.location.href='tablaTratamientos.php'">
      <i class="fas fa-pills"></i> Tratamientos
    </button>
  </div>
  <script src="../scripts/verCitas_Doctora"></script>
  <script src="../scripts/verCitasPacientes_Doctora"></script>
</body>
</html>
<?php $con->close(); ?>
