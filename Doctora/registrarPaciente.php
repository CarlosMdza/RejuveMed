<?php
    session_start();

    include("../connection.php");

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        //obtener los datos del formulario
        $nombre = $_POST['nombre'];
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        $telefono = $_POST['telefono'];
        $edad = $_POST['edad'];
        $detalles = isset($_POST['detalles']) ? $_POST['detalles'] : '';

        //validar teléfono
        if (!preg_match('/^\d{10}$/', $telefono)) {
            echo "<script>alert('El número de teléfono debe tener exactamente 10 dígitos.');</script>";
        }
        //validar contraseña
        elseif (!preg_match('/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/', $password)) {
            echo "<script>alert('La contraseña debe tener al menos 8 caracteres, incluyendo al menos 1 letra y 1 número.');</script>";
        }
        //validar confirmación de contraseña
        elseif ($password !== $confirm_password) {
            echo "<script>alert('Las contraseñas no coinciden.');</script>";
        }
        elseif (!empty($nombre) && !empty($password) && !empty($confirm_password) && !empty($telefono) && !empty($edad)) {
            //insertar en tabla Pacientes
            $query = "INSERT INTO Pacientes (nombre, password, telefono, edad, detalles) VALUES ('$nombre', '$password', '$telefono', '$edad', '$detalles')";
            $result = mysqli_query($con, $query);

            if ($result) {
                //obtener el ID del paciente recién insertado
                $new_paciente_id = mysqli_insert_id($con);

                //redireccionar a la siguiente pantalla con el id como parámetro
                echo "<script>window.location.href='registrarHistorial.php?id=$new_paciente_id';</script>";
            } else {
                echo "<script>alert('Error al registrar el paciente.');</script>";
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
    <title>Registrar Nuevo Personal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/registrar.css">
    <<link rel="stylesheet" href="../css/Medico/color_HistorialYPacientes.css">
</head>
<body>
    <div class="contenedor-registro">
        <div class="encabezado-registro">
            <h1 class="titulo-registro">
                <i class="fas fa-user-plus"></i> Registrar Nuevo Paciente como Doctora
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="post">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre Completo</label>
                    <input type="text" class="control-formulario" id="nombre" name="nombre" required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="password">Contraseña</label>
                    <div class="icono-entrada">
                        <input type="password" class="control-formulario" id="password" name="password" 
                               pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$" 
                               title="La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra" 
                               required>
                        <i class="fas fa-lock"></i>
                    </div>
                    <p class="nota-contrasena">Mínimo 8 caracteres, incluir números y letras</p>
                </div>
                
                <div class="grupo-formulario">
                    <label for="confirm_password">Confirmar Contraseña</label>
                    <div class="icono-entrada">
                        <input type="password" class="control-formulario" id="confirm_password" name="confirm_password" 
                               required>
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
                
                <div class="grupo-formulario">
                    <label for="telefono">Teléfono</label>
                    <div class="icono-entrada">
                        <input type="text" class="control-formulario" id="telefono" name="telefono" 
                               pattern="^\d{10}$" 
                               title="El teléfono debe contener exactamente 10 dígitos" 
                               required>
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
                
                <div class="grupo-formulario">
                    <label for="edad">Edad</label>
                    <input type="number" class="control-formulario" id="edad" name="edad" 
                           min="18" 
                           oninvalid="this.setCustomValidity('Edad mínima 18 años')" 
                           oninput="this.setCustomValidity('')" 
                           required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="detalles">Detalles (Opcional)</label>
                    <textarea class="textarea-control" id="detalles" name="detalles" rows="3"></textarea>
                </div>
                
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-user-plus"></i> Registrar Paciente
                </button>
                
                <a href="tablaPacientes.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de pacientes
                </a>
            </form>
        </div>
    </div>

    <script src="../scripts/registrar.js"></script>
</body>
</html>