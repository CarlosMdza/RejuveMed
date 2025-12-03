<?php
    session_start();

    include("../connection.php");
    include("../functions.php");

    $query = "SELECT * FROM Tratamientos";
    $result = mysqli_query($con, $query);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <title>Registros de Tratamientos</title>
    <link rel="stylesheet" href="../css/General/tablas.css">
    <link rel="stylesheet" href="../css/Medico/color_Tratamientos.css">
</head>
<body>
    <div class="contenedor-encabezado">
        <div class="contenedor">
            <h1 class="centrar-texto mb-0"><i class="fas fa-prescription-bottle-alt"></i> Tratamientos Registrados</h1>
            <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                <i class="fas fa-user-circle"></i> Mi Perfil
            </button>
        </div>
    </div>

    <div class="botones-navegacion">
        <button class="boton-navegacion" onclick="window.location.href='tablaPersonal.php'">
            <i class="fas fa-user-shield"></i> Personal
        </button>
        <button class="boton-navegacion" onclick="window.location.href='tablaPacientes.php'">
            <i class="fas fa-user-injured"></i> Pacientes
        </button>
        <button class="boton-navegacion" onclick="window.location.href='verCitasPacientes_Doctora.php'">
            <i class="fas fa-calendar-alt"></i> Citas
        </button>
        <button class="boton-navegacion" onclick="window.location.href='calendario.php'">
            <i class="fas fa-calendar-alt"></i> Calendario
        </button>
        <button class="boton-navegacion" onclick="window.location.href='HistorialArchivo.php'">
            <i class="fas fa-user-injured"></i> Archivo
        </button>
    </div>

    <div class="contenedor">
        <div class="tarjeta">
            <div class="encabezado-tarjeta">
                <h2 class="h6 mb-0">Listado de Tratamientos</h2>
            </div>
            <div class="card-body p-0">
                <div class="tabla-responsiva">
                    <table class="tabla table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Detalles</th>
                                <th>Precio</th>
                                <th>Duración</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                while ($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>".$row['IDtratamiento']."</td>";
                                    echo "<td>".$row['nombre']."</td>";
                                    echo "<td class='details-cell' title='".htmlspecialchars($row['detalles'])."'>".$row['detalles']."</td>";
                                    echo "<td>$".number_format($row['precio'], 2)."</td>";
                                    echo "<td>".$row['duracion']." ".($row['duracion'] == 1 ? "hora" : "horas")."</td>"; // Conditional for singular/plural
                                    echo "<td>";
                                    echo "<a href='editarTratamiento.php?id=".$row['IDtratamiento']."' class='boton-enlace' title='Editar'><i class='fas fa-edit'></i> Editar</a>";
                                    echo "<a href='eliminarTratamiento.php?id=".$row['IDtratamiento']."' class='boton-enlace eliminar' title='Eliminar' onclick='return confirm(\"¿Eliminar este tratamiento?\")'><i class='fas fa-trash-alt'></i> Eliminar</a>";
                                    echo "</td>";
                                    echo "</tr>";
                                }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        
        <div class="boton-agregar">
            <button onclick="window.location.href='registrarTratamiento.php'">
                <i class="fas fa-plus-circle"></i> Registrar Nuevo Tratamiento
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>