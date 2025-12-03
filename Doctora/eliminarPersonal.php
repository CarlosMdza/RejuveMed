<?php
    session_start();

    include("../connection.php");

    //revisar si el id viene en el url
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];

        //eliminar el registro de personal de la base de datos
        $query = "DELETE FROM Personal WHERE IDpersonal = $id";
        $result = mysqli_query($con, $query);

        if ($result) {
            echo "Personal eliminado exitosamente.";
        } else {
            echo "Error al eliminar el personal.";
        }

        //redirigir de vuelta a la tabla de personal
        header("Location: tablaPersonal.php");
        die;
    } else {
        die("ID de personal no válido.");
    }
?>