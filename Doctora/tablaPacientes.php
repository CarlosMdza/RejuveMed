<?php
    session_start();

    include("../connection.php");
    include("../functions.php");

    function hasHistorialMedico($con, $id_paciente) {
        $query = "SELECT COUNT(*) as count FROM `Historial Medico` WHERE IDpaciente = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("i", $id_paciente);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        return $row['count'] > 0;
    }

    $query = "select * from Pacientes";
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
    <title>Registros de Pacientes</title>
    <link rel="stylesheet" href="../css/General/tablas.css">
    <link rel="stylesheet" href="../css/Medico/color_HistorialYPacientes.css">
</head>
<body>
    <div class="contenedor-encabezado">
        <div class="contenedor">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="page-title"><i class="fas fa-user-injured"></i> Pacientes</h1>
                <button class="boton-perfil" onclick="window.location.href='../verPerfil.php'">
                    <i class="fas fa-user-circle"></i> Perfil
                </button>
            </div>
        </div>
    </div>

    <div class="botones-navegacion">
        <button class="boton-navegacion" onclick="window.location.href='tablaTratamientos.php'">
            <i class="fas fa-pills"></i> Tratamientos
        </button>
        <button class="boton-navegacion" onclick="window.location.href='tablaPersonal.php'">
            <i class="fas fa-user-shield"></i> Personal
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
                <h2 class="h6 mb-0">Listado de pacientes</h2>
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
                                while ($row = mysqli_fetch_assoc($result)) {
                                    $id_paciente = $row['IDpaciente'];
                                    $has_historial = hasHistorialMedico($con, $id_paciente);

                                    echo "<tr>";
                                    echo "<td>" . $id_paciente . "</td>";
                                    echo "<td>" . $row['nombre'] . "</td>";
                                    echo "<td>" . $row['edad'] . "</td>";
                                    echo "<td>" . $row['telefono'] . "</td>";
                                    echo "<td class='d-flex justify-content-center'>";
                                    echo "<a href='editarPaciente.php?id=" . $id_paciente . "' class='enlace-accion' title='Editar'><i class='fas fa-edit'></i>Editar</a>";
                                    if ($has_historial) {
                                        echo "<a href='editarHistorialMedico.php?id=" . $id_paciente . "' class='enlace-accion' title='Ver Historial Médico'><i class='fas fa-notes-medical'></i> Editar Historial Medico</a>";
                                    } else {
                                        echo "<a href='registrarHistorial.php?id=" . $id_paciente . "' class='enlace-accion' title='Registrar Historial Médico'><i class='fas fa-notes-medical'></i> Registrar Historial Medico</a>";
                                    }
                                    echo "<a href='eliminarPaciente.php?id=" . $id_paciente . "' class='enlace-accion eliminar' title='Eliminar' onclick='return confirm(\"¿Eliminar este paciente?\")'><i class='fas fa-trash-alt'></i>Eliminar</a>";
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
            <button onclick="window.location.href='registrarPaciente.php'">
                <i class="fas fa-plus-circle"></i> Registrar Nuevo Paciente
            </button>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>