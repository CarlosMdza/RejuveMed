<?php
    session_start();

    include("../connection.php");

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        //obtener datos del formulario
        $nombre = $_POST['nombre'];
        $detalles = $_POST['detalles'];
        $precio = $_POST['precio'];
        $imagenURL = $_POST['imagenURL'];
        $duracion = $_POST['duracion']; //campo nuevo

        //validar información
        if (!empty($nombre) && !empty($detalles) && !empty($precio) && !empty($imagenURL) && !empty($duracion)) {
            //validar que imagenURL sea una URL válida de imagen
            if (filter_var($imagenURL, FILTER_VALIDATE_URL) && preg_match('/\.(jpeg|jpg|png|gif)$/i', $imagenURL)) {
                //insertar en tabla Tratamientos
                $query = "INSERT INTO Tratamientos (nombre, detalles, precio, imagenURL, duracion) VALUES (?, ?, ?, ?, ?)";
                $stmt = $con->prepare($query);
                $stmt->bind_param("ssdsi", $nombre, $detalles, $precio, $imagenURL, $duracion);
                $result = $stmt->execute();

                if ($result) {
                    echo "<script>alert('Tratamiento registrado exitosamente.'); window.location.href='tablaTratamientos.php';</script>";
                } else {
                    echo "<script>alert('Error al registrar el tratamiento.');</script>";
                }
                $stmt->close();
            } else {
                echo "<script>alert('Por favor, ingrese una URL válida de imagen (jpeg, jpg, png, gif).');</script>";
            }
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
    <title>Registrar Nuevo Tratamiento</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/registrar.css">
    <link rel="stylesheet" href="../css/Medico/color_Tratamientos.css">
</head>
<body>
    <div class="contenedor-registro">
        <div class="encabezado-registro">
            <h1 class="titulo-registro">
                <i class="fas fa-prescription-bottle-alt"></i> Registrar Tratamiento
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="POST">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre del Tratamiento</label>
                    <input type="text" class="control-formulario" id="nombre" name="nombre" required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="detalles">Detalles</label>
                    <textarea class="textarea-control" id="detalles" name="detalles" rows="3" required></textarea>
                </div>
                
                <div class="grupo-formulario">
                    <label for="precio">Precio ($)</label>
                    <div class="icono-entrada">
                        <input type="number" class="control-formulario" id="precio" name="precio" step="0.01" required>
                        <i class="fas fa-dollar-sign"></i>
                    </div>
                </div>
                
                <div class="grupo-formulario">
                    <label for="imagenURL">URL de la Imagen</label>
                    <div class="icono-entrada">
                        <input type="url" class="control-formulario" id="imagenURL" name="imagenURL" required>
                        <i class="fas fa-image"></i>
                    </div>
                </div>

                <div class="grupo-formulario">
                    <label for="duracion">Duración (horas)</label>
                    <input type="number" class="control-formulario" id="duracion" name="duracion" required>
                </div>
                
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-save"></i> Registrar Tratamiento
                </button>

                <a href="tablaTratamientos.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de tratamientos
                </a>
            </form>
        </div>
    </div>
</body>
</html>