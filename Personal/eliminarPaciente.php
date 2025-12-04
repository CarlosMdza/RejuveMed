<?php
    session_start();

    include("../connection.php");

    //verificar si la id está en la url
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];

        //eliminar el registro del paciente de la base de datos
        $query = "DELETE FROM Pacientes WHERE IDpaciente = $id";
        $result = mysqli_query($con, $query);

        if ($result) {
            echo "Paciente eliminado exitosamente.";
        } else {
            echo "Error al eliminar el paciente.";
        }

        //redireccionar de vuelta a la tabla de pacientes
        header("Location: tablaPacientes.php");
        die;
    } else {
        die("ID de paciente no válido.");
    }
?>