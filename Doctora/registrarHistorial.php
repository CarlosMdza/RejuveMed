<?php
    session_start();

    include("../connection.php");

    //revisar si se tiene el id del paciente
    if (isset($_GET['id'])) {
        $id_paciente = $_GET['id'];
    } else {
        echo "ID del paciente no proporcionado.";
        exit;
    }

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        // obtener datos del formulario
        $detalles = isset($_POST['detalles']) ? $_POST['detalles'] : '';

        //validar información del formulario
        if (!empty($detalles)) {
            //insertar en Historial Médico
            $query = "INSERT INTO `Historial Medico` (IDpaciente, detalles) VALUES (?, ?)";
            $stmt = $con->prepare($query);
            $stmt->bind_param("is", $id_paciente, $detalles);
            $stmt->execute();

            if ($stmt->affected_rows > 0) {
                echo "<script>alert('Historial médico registrado exitosamente.'); window.location.href='tablaPacientes.php';</script>";
            } else {
                echo "<script>alert('Error al registrar el historial médico.');</script>";
            }
            $stmt->close();
        } else {
            echo "<script>alert('Por favor, complete el campo de detalles.');</script>";
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrar Historial Médico</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/registrar.css">
    <link rel="stylesheet" href="../css/Medico/color_HistorialYPaciente.css">
</head>
<body>
    <div class="contenedor-registro">
        <div class="encabezado-registro">
            <h1 class="titulo-registro">
                <i class="fas fa-notes-medical"></i> Registrar Historial Médico
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="post">
            <div class="grupo-formulario">
                <label for="id_paciente">ID del Paciente</label>
                <input type="text" class="control-formulario" id="id_paciente" name="id_paciente" value="<?= htmlspecialchars($id_paciente) ?>" readonly>
            </div>
                
                <div class="grupo-formulario">
                    <label for="detalles">Detalles del Historial Médico</label>
                    <textarea class="textarea-control" id="detalles" name="detalles" rows="3" required></textarea>
                </div>
                
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-save"></i> Guardar Historial
                </button>
                
                <a href="tablaPacientes.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de pacientes
                </a>
            </form>
        </div>
    </div>
</body>
</html>