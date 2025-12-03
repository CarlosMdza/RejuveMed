<?php
    include("../connection.php");

    //verificar si se recibió el ID del tratamiento
    if (isset($_GET['IDtratamiento']) && is_numeric($_GET['IDtratamiento'])) {
        $id = $_GET['IDtratamiento'];

        // Consulta que incluye la duración
        $query = "SELECT nombre, detalles, precio, imagenURL, duracion FROM Tratamientos WHERE IDtratamiento = $id LIMIT 1";
        $result = mysqli_query($con, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            $treatment = mysqli_fetch_assoc($result);
        } else {
            die("Tratamiento no encontrado.");
        }
    } else {
        die("ID de tratamiento no válido.");
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Tratamiento</title>
    <link rel="stylesheet" href="../css/General/detalleTratamiento.css">
</head>
<body>
    <div class="contenedor">
        <h1><?php echo htmlspecialchars($treatment['nombre']); ?></h1>
        <img src="<?php echo htmlspecialchars($treatment['imagenURL']); ?>" alt="<?php echo htmlspecialchars($treatment['nombre']); ?>">
        <p><strong>Detalles:</strong> <?php echo htmlspecialchars($treatment['detalles']); ?></p>
        <p><strong>Precio:</strong> $<?php echo htmlspecialchars($treatment['precio']); ?></p>
        <p><strong>Duración:</strong> <?php echo htmlspecialchars($treatment['duracion']); ?> horas/s</p>
        <a href="catalogoTratamientos.php" class="boton">Regresar</a>
    </div>
</body>
</html>
