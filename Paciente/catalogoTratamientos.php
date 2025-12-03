<?php
    session_start();
    
    include("../connection.php");
    include("../functions.php");    

    $user_data = check_login($con);

    //obtener información de la tabla tratamientos
    $query = "SELECT IDtratamiento, nombre, imagenURL FROM Tratamientos";
    $result = mysqli_query($con, $query);

    if (!$result) {
        die("Error al obtener los tratamientos: " . mysqli_error($con));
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
    <title>Tratamientos</title>
    <link rel="stylesheet" href="../css/General/catalogos.css">
    <link rel="stylesheet" href="../css/Medico/catalogoTratamientos.css">
</head>
<body>
    <div class="contenedor-encabezado">
        <div class="contenedor">
            <h1 class="centrar-texto mb-0">Hola, <?php echo $user_data['nombre']; ?></h1>
            <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                <i class="fas fa-user-circle"></i> Hola, <?php echo $user_data['nombre']; ?>
            </button>
        </div>
    </div>

    <!-- Botones principales -->
    <div class="contenedor-botones">
        <button class="boton-principal" onclick="window.location.href='pacienteAgendarCita.php'">
            <i class="fas fa-calendar-plus"></i> Agendar una cita
        </button>
        
        <button class="boton-principal" onclick="window.location.href='verCitas_Paciente.php'">
            <i class="fas fa-calendar-check"></i> Ver citas agendadas
        </button>

      <!-- Botón de Ver Historial -->
    <button class="boton-principal" onclick="window.location.href='VerHistorial_Paciente.php'">
        <i class="fas fa-history"></i> Ver Historial Clínico
    </button>

    <button class="boton-principal" onclick="window.location.href='calendario_Paciente.php'">
        <i class="fas fa-calendar"></i> Calendario
    </button>
</div>


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">


    <!-- Tratamientos con imágenes -->
    <div class="tratamientos">
        <?php
            // Loop through the fetched data and display each treatment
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

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
