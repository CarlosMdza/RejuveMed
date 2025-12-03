<?php
    session_start();

    include("../connection.php");
    include("../functions.php");

    $query = "select * from Personal";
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
    <title>Registros de Personal</title>
    <link rel="stylesheet" href="../css/General/tablas.css">
    <link rel="stylesheet" href="../css/Medico/color_Personal.css">
</head>
<body>
    <div class="contenedor-encabezado">
        <div class="contenedor">
            <h1 class="centrar-texto mb-0"><i class="fas fa-user-shield"></i> Personal Registrado</h1>
            <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                <i class="fas fa-user-circle"></i> Mi Perfil
            </button>
        </div>
    </div>

    <div class="botones-navegacion">
        <button class="boton-navegacion" onclick="window.location.href='tablaTratamientos.php'">
            <i class="fas fa-pills"></i> Tratamientos
        </button>
        <button class="boton-navegacion" onclick="window.location.href='tablaPacientes.php'">
            <i class="fas fa-user-injured"></i> Pacientes
        </button>
        <button class="boton-navegacion" onclick="window.location.href='verCitasPacientes_Doctora.php'">
            <i class="fas fa-calendar-alt"></i> Citas
        </button>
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
                <h2 class="h6 mb-0">Listado de Personal</h2>
            </div>
            <div class="card-body p-0">
                <div class="tabla-responsiva">
                    <table class="tabla table-hover mb-0">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Nombre</th>
                                <th>Edad</th>
                                <th>Teléfono</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                                while($row = mysqli_fetch_assoc($result)) {
                                    echo "<tr>";
                                    echo "<td>".$row['IDpersonal']."</td>";
                                    echo "<td>".$row['nombre']."</td>";
                                    echo "<td>".$row['edad']."</td>";
                                    echo "<td>".$row['telefono']."</td>";
                                    echo "<td>";
                                    echo "<a href='editarPersonal.php?id=".$row['IDpersonal']."' class='enlace-accion' title='Editar'><i class='fas fa-edit'></i> Editar</a>";
                                    echo "<a href='eliminarPersonal.php?id=".$row['IDpersonal']."' class='enlace-accion eliminar' title='Eliminar' onclick='return confirm(\"¿Eliminar este miembro del personal?\")'><i class='fas fa-trash-alt'></i> Eliminar</a>";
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
            <button onclick="window.location.href='registrarPersonal.php'">
                <i class="fas fa-user-plus"></i> Registrar Nuevo Personal
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>