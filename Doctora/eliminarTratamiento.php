<?php
    session_start();

    include("../connection.php");

    //revisar si el id viene en el url
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];

        //eliminar el registro de tratamiento de la base de datos
        $query = "DELETE FROM Tratamientos WHERE IDtratamiento = $id";
        $result = mysqli_query($con, $query);

        if ($result) {
            echo "<script>alert('Tratamiento eliminado exitosamente.'); window.location.href='tablaTratamientos.php';</script>";
        } else {
            echo "<script>alert('Error al eliminar el tratamiento.');</script>";
        }
    } else {
        die("ID de tratamiento no válido.");
    }
?>