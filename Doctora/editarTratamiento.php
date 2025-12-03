<?php
session_start();

include("../connection.php");

//revisar si el id viene en el url
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];

    // Obtener los datos actuales del tratamiento
    $query = "SELECT * FROM Tratamientos WHERE IDtratamiento = $id LIMIT 1";
    $result = mysqli_query($con, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $tratamiento = mysqli_fetch_assoc($result);
    } else {
        die("Tratamiento no encontrado.");
    }
} else {
    die("ID de tratamiento no válido.");
}

// Manejar la información del formulario para actualizar los datos del tratamiento
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $nombre = $_POST['nombre'];
    $detalles = $_POST['detalles'];
    $precio = $_POST['precio'];
    $imagenURL = $_POST['imagenURL'];
    $duracion = $_POST['duracion']; // Obtener el nuevo valor de 'duracion'

    if (!empty($nombre) && !empty($detalles) && is_numeric($precio) && $precio > 0 && !empty($imagenURL) && is_numeric($duracion) && $duracion > 0) {
        // Actualizar los datos del tratamiento en la base de datos
        $query = "UPDATE Tratamientos SET nombre = ?, detalles = ?, precio = ?, imagenURL = ?, duracion = ? WHERE IDtratamiento = ?";
        $stmt = $con->prepare($query);
        $stmt->bind_param("ssdssi", $nombre, $detalles, $precio, $imagenURL, $duracion, $id);
        $result = $stmt->execute();

        if ($result) {
            echo "<script>alert('Tratamiento actualizado exitosamente.'); window.location.href='tablaTratamientos.php';</script>";
        } else {
            echo "<script>alert('Error al actualizar el tratamiento.');</script>";
        }
        $stmt->close();
    } else {
        echo "<script>alert('Por favor, complete todos los campos correctamente.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Tratamiento</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/Edicion.css">
    <link rel="stylesheet" href="../css/Medico/editarTratamiento.css">
</head>
<body>
    <div class="contenedor-edicion">
        <div class="encabezado-edicion">
            <h1 class="titulo-edicion">
                <i class="fas fa-prescription-bottle-alt"></i> Editar Tratamiento
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="post">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre del Tratamiento</label>
                    <input type="text" class="control-formulario" id="nombre" name="nombre" 
                           value="<?php echo htmlspecialchars($tratamiento['nombre']); ?>" required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="detalles">Detalles</label>
                    <textarea class="textarea-control" id="detalles" name="detalles" required><?php echo htmlspecialchars($tratamiento['detalles']); ?></textarea>
                </div>
                
                <div class="grupo-formulario">
                    <label for="precio">Precio ($)</label>
                    <div class="icono-entrada">
                        <input type="number" class="control-formulario" id="precio" name="precio" 
                               value="<?php echo htmlspecialchars($tratamiento['precio']); ?>" min="0" step="0.01" required>
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                
                <div class="grupo-formulario">
                    <label for="imagenURL">URL de la Imagen</label>
                    <div class="icono-entrada">
                        <input type="text" class="control-formulario" id="imagenURL" name="imagenURL" 
                               value="<?php echo htmlspecialchars($tratamiento['imagenURL']); ?>" required>
                        <i class="fas fa-image"></i>
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label for="duracion">Duración (horas)</label>
                    <div class="icono-entrada">
                        <input type="number" class="control-formulario" id="duracion" name="duracion" 
                               value="<?php echo htmlspecialchars($tratamiento['duracion']); ?>" min="1" required>
                        <i class="fas fa-clock"></i>
                    </div>
                </div>
                
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-save"></i> Actualizar Tratamiento
                </button>
                
                <a href="tablaTratamientos.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de tratamientos
                </a>
            </form>
        </div>
    </div>
</body>
</html>