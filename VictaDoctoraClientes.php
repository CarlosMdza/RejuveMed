<?php
session_start();
require_once 'connection.php';
require_once 'functions.php';

//verificar login
$doctor_data = check_login($con);
$doctor_id = $_SESSION['user_id'];

//procesar búsqueda de pacientes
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
if (isset($_GET['paciente_id'])) {
    $paciente_id = $_GET['paciente_id'];
    $query = "SELECT * FROM Pacientes WHERE IDpaciente = ?";
    $stmt = $con->prepare($query);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $result = $stmt->get_result();
    $paciente_actual = $result->fetch_assoc();
    $stmt->close();
    
    //obtener citas del paciente
    $query_citas = "SELECT c.fecha, t.nombre as tratamiento, c.estado 
                   FROM Citas c
                   JOIN Tratamientos t ON c.IDtratamiento = t.IDtratamiento
                   WHERE c.IDpaciente = ?";
    $stmt = $con->prepare($query_citas);
    $stmt->bind_param("i", $paciente_id);
    $stmt->execute();
    $citas = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Vista Doctor - RejuveMed</title>
  <link rel="stylesheet" href="css/Medico/VistaMedicoClientes.css">
</head>

<body>
  <div class="barra-lateral">
    <form action="" method="GET" class="barra-busqueda">
      <input type="search" name="search" pattern=".*\S.*" required 
             placeholder="Buscar paciente..." value="<?= htmlspecialchars($_GET['search'] ?? '') ?>">
      <button class="boton-busqueda" type="submit">
        <span>Buscar</span>
      </button>
    </form>

    <h2>Pacientes:</h2>
    <ul class="lista-pacientes">
      <?php if (!empty($pacientes)): ?>
        <?php foreach ($pacientes as $paciente): ?>
          <li class="<?= (isset($_GET['paciente_id']) && $_GET['paciente_id'] == $paciente['IDpaciente']) ? 'active' : '' ?>"
              onclick="window.location.href='?search=<?= urlencode($_GET['search'] ?? '') ?>&paciente_id=<?= $paciente['IDpaciente'] ?>'">
            <?= htmlspecialchars($paciente['nombre']) ?> 
            (<?= htmlspecialchars($paciente['edad']) ?> años)
          </li>
        <?php endforeach; ?>
      <?php else: ?>
        <li>Ingrese un término de búsqueda</li>
      <?php endif; ?>
    </ul>
  </div>

  <!--contenido principal (Formulario de detalles del paciente) -->
  <div class="contenido-principal">
    <?php if (isset($paciente_actual)): ?>
      <div class="informacion-paciente">
        <h2>Información del Paciente</h2>
        
        <form>
          <!--datos personales -->
          <div class="grupo-formulario">
            <label for="nombre">Nombre:</label>
            <input type="text" id="nombre" name="nombre" readonly
                   value="<?= htmlspecialchars($paciente_actual['nombre'] ?? '') ?>">
          </div>

          <div class="grupo-formulario">
            <label for="edad">Edad:</label>
            <input type="text" id="edad" name="edad" readonly
                   value="<?= htmlspecialchars($paciente_actual['edad'] ?? '') ?>">
          </div>

          <div class="grupo-formulario">
            <label for="telefono">Teléfono:</label>
            <input type="text" id="telefono" name="telefono" readonly
                   value="<?= htmlspecialchars($paciente_actual['telefono'] ?? '') ?>">
          </div>

          <!--Detalles médicos -->
          <h3>Detalles Médicos</h3>
          <div class="grupo-formulario">
            <textarea id="detalles" name="detalles" readonly rows="4"><?= 
              htmlspecialchars($paciente_actual['detalles'] ?? '') 
            ?></textarea>
          </div>

          <!--Citas -->
          <h3>Citas Agendadas</h3>
          <ul class="lista-citas">
            <?php if (!empty($citas)): ?>
              <?php foreach ($citas as $cita): ?>
                <li>
                  <strong>Fecha:</strong> <?= htmlspecialchars($cita['fecha']) ?><br>
                  <strong>Tratamiento:</strong> <?= htmlspecialchars($cita['tratamiento']) ?><br>
                  <strong>Estado:</strong> <?= htmlspecialchars($cita['estado']) ?>
                </li>
              <?php endforeach; ?>
            <?php else: ?>
              <li>No hay citas agendadas</li>
            <?php endif; ?>
          </ul>

          <!--detalles de nueva cita -->
          <h3>Nueva Cita</h3>
          <div class="contenedor-formulario">
            <div class="grupo-formulario">
              <label for="fecha">Fecha:</label>
              <input type="date" id="fecha" name="fecha">
            </div>
            <div class="grupo-formulario">
              <label for="hora">Hora:</label>
              <input type="time" id="hora" name="hora">
            </div>
          </div>

          <div class="grupo-formulario">
            <label for="tratamiento">Tratamiento:</label>
            <select id="tratamiento" name="tratamiento">
              <?php
              $query = "SELECT IDtratamiento, nombre FROM Tratamientos";
              $result = $con->query($query);
              while ($tratamiento = $result->fetch_assoc()):
              ?>
                <option value="<?= $tratamiento['IDtratamiento'] ?>">
                  <?= htmlspecialchars($tratamiento['nombre']) ?>
                </option>
              <?php endwhile; ?>
            </select>
          </div>

          <div class="acciones">
            <button type="submit" class="boton boton-guardar">Agendar Cita</button>
            <button type="button" class="boton boton-eliminar">Cancelar</button>
          </div>
        </form>
      </div>
    <?php else: ?>
      <div class="informacion-paciente">
        <h2>Seleccione un paciente</h2>
        <p>Busque y seleccione un paciente de la lista para ver su información médica y citas.</p>
      </div>
    <?php endif; ?>
  </div>

  <script src="scripts/VistaMedicoClientes.js"></script>
</body>

</html>
<?php $con->close(); ?>