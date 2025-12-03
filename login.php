
<?php
    session_start();

    include("connection.php");
    include("functions.php");

    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        // Something was posted
        $username = $_POST['username'];
        $password = $_POST['password'];

        if (!empty($username) && !empty($password) && !is_numeric($username)) {
            // Check in Pacientes table
            $query = "SELECT * FROM Pacientes WHERE nombre = '$username' LIMIT 1";
            $result = mysqli_query($con, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                $user_data = mysqli_fetch_assoc($result);

                if ($user_data['password'] === $password) {
                    $_SESSION['user_id'] = $user_data['IDpaciente'];
                    $_SESSION['user_type'] = 'Paciente'; // Store user type
                    echo "<script>alert('Login exitoso como Paciente'); window.location.href='Paciente/catalogoTratamientos.php';</script>";
                    die;
                }
            }

            // Check in Personal table
            $query = "SELECT * FROM Personal WHERE nombre = '$username' LIMIT 1";
            $result = mysqli_query($con, $query);

            if ($result && mysqli_num_rows($result) > 0) {
                $user_data = mysqli_fetch_assoc($result);

                if ($user_data['password'] === $password) {
                    $_SESSION['user_id'] = $user_data['IDpersonal'];
                    $_SESSION['user_type'] = 'Personal'; // Store user type

                    // Redirect based on the "nombre" value
                    if ($user_data['nombre'] === "Doctora") {
                        echo "<script>alert('Login exitoso como Doctora'); window.location.href='Doctora/tablaPersonal.php';</script>";
                    } else {
                        echo "<script>alert('Login exitoso como Personal'); window.location.href='Personal/CtalogoRecepcionista.php';</script>";
                    }
                    die;
                }
            }

            // Show error message for incorrect username or password
            echo "<script>alert('Usuario o contraseña incorrectos');</script>";
        } else {
            // Show error message for invalid input
            echo "<script>alert('Introducir información válida');</script>";
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RejuveMed - Inicio de Sesión</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/General/global.css">
    <link rel="stylesheet" href="css/Style/login.css">
</head>
<body>
    <div class="contenedor-login">
        <div class="encabezado-login">
            <img src="IMG/imagenlogin.png" alt="Icono RejuveMed">
            <h1>Iniciar sesión</h1>
        </div>
        
        <div class="contenido-login">
            <div class="contenedor-logo">
                <img src="IMG/logoRejuvemed.png" alt="Logo RejuveMed">
            </div>
            
            <h2 class="titulo-login">Ingresa tus datos</h2>
            
            <form method="post">
                <div class="grupo-formulario">
                    <i class="fas fa-user"></i>
                    <input type="text" name="username" class="entrada-formulario" placeholder="Usuario" required>
                </div>
                
                <div class="grupo-formulario">
                    <i class="fas fa-lock"></i>
                    <input type="password" name="password" class="entrada-formulario" placeholder="Contraseña" required>
                </div>
                
                <button type="submit" class="boton boton-primario">Iniciar sesión</button>
            </form>
            
            <button class="boton boton-secundario" onclick="window.location.href='signup.php'">Regístrate</button>
            
            <div class="olvido-contrasena">
                <a href="#">¿Olvidaste tu contraseña?</a>
            </div>
        </div>
    </div>
</body>
</html>