<?php
    session_start();
    
    include("../connection.php");
    include("../functions.php");    

    $user_data = check_login($con);

    // Fetch data from the "Tratamientos" table
    $query = "SELECT IDtratamiento, nombre, imagenURL FROM Tratamientos";
    $result = mysqli_query($con, $query);

    if (!$result) {
        die("Error al obtener los tratamientos: " . mysqli_error($con));
    }
    
    // Obtener citas del día actual
    $today = date('Y-m-d');
    $citas_hoy = [];
    $citas_query = "SELECT c.IDcita, c.fecha, p.nombre AS paciente_nombre, t.nombre AS tratamiento_nombre 
                    FROM Citas c
                    JOIN Pacientes p ON c.IDpaciente = p.IDpaciente
                    JOIN Tratamientos t ON c.IDtratamiento = t.IDtratamiento
                    WHERE DATE(c.fecha) = '$today'
                    ORDER BY c.fecha ASC";
    $citas_result = mysqli_query($con, $citas_query);
    if ($citas_result) {
        $citas_hoy = mysqli_fetch_all($citas_result, MYSQLI_ASSOC);
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../css/General/catalogos.css">
    <link rel="stylesheet" href="../css/Personal/catalogoRecepcionista.css">
    <title>Tratamientos</title>
</head>
<body>
    <div class="contenedor-encabezado">
        <div class="container">
            <h1 class="text-center mb-0">Hola, <?php echo htmlspecialchars($user_data['nombre']); ?></h1>
            <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                <i class="fas fa-user-circle"></i> Mi Perfil
            </button>
        </div>
    </div>

    <!-- Botones principales -->
    <div class="contenedor-botones">
        <button class="boton-principal" onclick="location.href='pacienteAgendarCita_Personal.php'">
            <i class="fas fa-calendar-plus"></i> Agendar una cita
        </button>
        
        <button class="boton-principal" onclick="location.href='verCitasPacientes_Personal.php'">
            <i class="fas fa-calendar-check"></i> Ver todas las citas
        </button>

        <button class="boton-principal" onclick="location.href='tablaPacientes.php'">
            <i class="fas fa-users"></i> Ver Pacientes
        </button>

        <button class="boton-principal" onclick="location.href='calendario_Personal.php'">
            <i class="fas fa-calendar"></i> Calendario
        </button>
        
         <!-- Botón de Citas de Hoy con badge -->
         <div class="citas-btn-container">
            <button class="boton-principal" id="verCitasHoyBtn">
                <i class="fas fa-calendar-day"></i> Citas de hoy
            </button>
            <?php if(count($citas_hoy) > 0): ?>
                <span class="citas-badge"><?php echo count($citas_hoy); ?></span>
            <?php endif; ?>
        </div>
    </div>

    <!-- Tratamientos con imágenes -->
    <div class="tratamientos">
        <?php
            while ($row = mysqli_fetch_assoc($result)) {
                echo "<div class='tratamiento'>";
                echo "<h3>" . htmlspecialchars($row['nombre']) . "</h3>";
                echo "<img src='" . htmlspecialchars($row['imagenURL']) . "' alt='" . htmlspecialchars($row['nombre']) . "'>";
                echo "<form action='detalleTratamiento.php' method='GET'>";
                echo "<input type='hidden' name='IDtratamiento' value='" . htmlspecialchars($row['IDtratamiento']) . "'>";
                echo "<button type='submit'><i class='fas fa-eye'></i> Ver tratamiento</button>";
                echo "</form>";
                echo "</div>";
            }
        ?>
    </div>
    <!-- Overlay de citas de hoy -->
    <div class="citas-overlay" id="citasOverlay">
        <div class="citas-contenedor">
            <div class="citas-encabezado">
                <h2>Citas programadas para hoy (<?php echo date('d/m/Y'); ?>)</h2>
                <button class="boton-cerrar" id="closeCitasOverlay">&times;</button>
            </div>
            <?php if(count($citas_hoy) > 0): ?>
                <?php foreach($citas_hoy as $cita): ?>
                    <div class="cita-item">
                        <div class="cita-hora">
                            <?php echo date('H:i', strtotime($cita['fecha'])); ?>
                        </div>
                        <div class="cita-paciente">
                            <?php echo htmlspecialchars($cita['paciente_nombre']); ?>
                        </div>
                        <div class="cita-tratamiento">
                            <?php echo htmlspecialchars($cita['tratamiento_nombre']); ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="sin-citas">
                    <i class="fas fa-calendar-check fa-3x" style="color: #ccc; margin-bottom: 15px;"></i>
                    <p>No hay citas programadas para hoy</p>
                </div>
            <?php endif; ?>
            </div>
        </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../scripts/citas.js"></script>
</body>
</html>
