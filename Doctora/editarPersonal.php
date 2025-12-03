<?php
    session_start();

    include("../connection.php");

    //revisar si el id viene en el url
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];

        //obtener los datos actuales del personal
        $query = "SELECT * FROM Personal WHERE IDpersonal = $id LIMIT 1";
        $result = mysqli_query($con, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            $personal = mysqli_fetch_assoc($result);
        } else {
            die("Personal no encontrado.");
        }
    } else {
        die("ID de personal no válido.");
    }

    //manejar la información del formulario para actualizar los datos del personal
    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        $nombre = $_POST['nombre'];
        $edad = $_POST['edad'];
        $telefono = $_POST['telefono'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (!empty($nombre) && is_numeric($edad) && is_numeric($telefono) && $edad > 0 && $telefono > 0) {
            // revisar si los campos de contraseña están llenos y coinciden
            if (!empty($new_password) && $new_password === $confirm_password) {
                // actualizar los datos del personal incluyendo la contraseña
                $query = "UPDATE Personal SET nombre = '$nombre', edad = $edad, telefono = '$telefono', password = '$new_password' WHERE IDpersonal = $id";
            } else if (empty($new_password)) {
                // actualizar los datos del personal sin cambiar la contraseña
                $query = "UPDATE Personal SET nombre = '$nombre', edad = $edad, telefono = '$telefono' WHERE IDpersonal = $id";
            } else {
                echo "Las contraseñas no coinciden.";
                die;
            }

            mysqli_query($con, $query);

            echo "Personal actualizado exitosamente.";
            header("Location: tablaPersonal.php");
            die;
        } else {
            echo "Por favor, introduzca información válida.";
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Editar Personal</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/Edicion.css">
    <link rel="stylesheet" href="../css/Medico/editarHistorialMedico.css">
</head>
<body>
    <div class="contenedor-edicion">
        <div class="encabezado-edicion">
            <h1 class="titulo-edicion">
                <i class="fas fa-user-shield"></i> Editar Personal
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="post">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" class="control-formulario" id="nombre" name="nombre" 
                           value="<?php echo htmlspecialchars($personal['nombre']); ?>" required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="edad">Edad</label>
                    <input type="number" class="control-formulario" id="edad" name="edad" 
                           value="<?php echo htmlspecialchars($personal['edad']); ?>" 
                           min="18" 
                           oninvalid="this.setCustomValidity('Edad mínima 18 años')" 
                           oninput="this.setCustomValidity('')" 
                           required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="telefono">Teléfono</label>
                    <div class="icono-entrada">
                        <input type="text" class="control-formulario" id="telefono" name="telefono" 
                               value="<?php echo htmlspecialchars($personal['telefono']); ?>" 
                               pattern="^\d{10}$" 
                               title="El teléfono debe contener exactamente 10 dígitos" 
                               required>
                        <i class="fas fa-phone"></i>
                    </div>
                </div>
                
                <div class="grupo-formulario">
                    <label for="new_password">Nueva contraseña (opcional)</label>
                    <div class="icono-entrada">
                        <input type="password" class="control-formulario" id="new_password" name="new_password" 
                               pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$" 
                               title="La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra" 
                               placeholder="Actualizar Contraseña">
                        <i class="fas fa-lock"></i>
                    </div>
                    <p class="nota-contrasena">Mínimo 8 caracteres, incluir números y letras</p>
                </div>
                
                <div class="grupo-formulario">
                    <label for="confirm_password">Confirmar nueva contraseña</label>
                    <div class="icono-entrada">
                        <input type="password" class="control-formulario" id="confirm_password" name="confirm_password" 
                               placeholder="Repite la nueva contraseña">
                        <i class="fas fa-lock"></i>
                    </div>
                </div>
                
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-save"></i> Actualizar Personal
                </button>
                
                <a href="tablaPersonal.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de personal
                </a>
            </form>
        </div>
    </div>

    <script>
        const edadInput = document.getElementById('edad');
        const telefonoInput = document.getElementById('telefono');
        const newPasswordInput = document.getElementById('new_password');
        const confirmPasswordInput = document.getElementById('confirm_password');

        //validación de edad
        edadInput.addEventListener('input', function () {
            if (edadInput.value < 18) {
                edadInput.setCustomValidity('Edad mínima 18 años');
            } else {
                edadInput.setCustomValidity('');
            }
        });

        //validación de teléfono
        telefonoInput.addEventListener('input', function () {
            const pattern = /^\d{10}$/;
            if (!pattern.test(telefonoInput.value)) {
                telefonoInput.setCustomValidity('El teléfono debe contener exactamente 10 dígitos');
            } else {
                telefonoInput.setCustomValidity('');
            }
        });

        //validación de contraseña
        newPasswordInput.addEventListener('input', function () {
            const pattern = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/;
            if (!pattern.test(newPasswordInput.value)) {
                newPasswordInput.setCustomValidity('La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra');
            } else {
                newPasswordInput.setCustomValidity('');
            }
        });

        //validación de confirmación de contraseña
        confirmPasswordInput.addEventListener('input', function () {
            if (confirmPasswordInput.value !== newPasswordInput.value) {
                confirmPasswordInput.setCustomValidity('Las contraseñas no coinciden');
            } else {
                confirmPasswordInput.setCustomValidity('');
            }
        });
    </script>
</body>
</html>