<?php
    session_start();

    include("../connection.php");
    include("../functions.php");

    $query = "select * from Pacientes";
    $result = mysqli_query($con, $query);
    
    
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/Personal/tablaPacientes.css">
    <link rel="stylesheet" href="../bootstrap.min.css">
    
    <title>Registros de Pacientes</title>

</head>
<body>

<div class="contenedor-encabezado">
        <div class="contenedor">
            <h1 class="centrar-texto mb-0"><i class="fa-solid fa-user"></i>Pacientes</h1>
            <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                <i class="fas fa-user-circle"></i> Mi Perfil
            </button>
        </div>
    </div>

    <div class="botones-navegacion">
        <button class="boton-navegacion" onclick="window.location.href='verCitasPacientes_Personal.php'">
            <i class="fas fa-calendar-alt"></i> Citas
        </button>
    </div>

    <div class="contenedor">
        <div class="tarjeta">
            <div class="tarjeta-encabezado">
                <h2 class="h6 mb-0">Pacientes registrados</h2>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="tabla table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID del paciente</th>
                                <th>Nombre</th>
                                <th>Edad</th>
                                <th>Teléfono</th>

                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                while($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>".htmlspecialchars($row['IDpaciente'])."</td>";
                                    echo "<td>".htmlspecialchars($row['nombre'])."</td>";
                                    echo "<td>".htmlspecialchars($row['edad'])."</td>";
                                    echo "<td>".htmlspecialchars($row['telefono'])."</td>";
                                   echo "</tr>";
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    
    <button class="boton-regresar" onclick="window.location.href='CtalogoRecepcionista.php'">
        <i class="fas fa-arrow-left"></i> Regresar
    </button>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>