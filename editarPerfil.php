<?php
    session_start();

    include("connection.php");

    //validar que el usuario inició sesión
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        die("Acceso denegado. Por favor, inicie sesión.");
    }

    $user_id = $_SESSION['user_id']; //obtener id del usuario actual
    $user_type = $_SESSION['user_type']; //obtener tipo de usuario actual

    //obtener los datos del usuario según su tipo
    if ($user_type === 'Paciente') {
        $query = "SELECT * FROM Pacientes WHERE IDpaciente = '$user_id' LIMIT 1";
    } elseif ($user_type === 'Personal') {
        $query = "SELECT * FROM Personal WHERE IDpersonal = '$user_id' LIMIT 1";
    } else {
        die("Tipo de usuario no válido.");
    }

    $result = mysqli_query($con, $query);

    if ($result && mysqli_num_rows($result) > 0) {
        $user_data = mysqli_fetch_assoc($result);
    } else {
        die("Error al obtener los datos del usuario.");
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
        $new_password = $_POST['password'];
        $new_telefono = $_POST['telefono'];
        $new_detalles = $_POST['detalles'];

        //validar entradas
        if (empty($new_password) || empty($new_telefono)) {
            echo "<script>alert('Todos los campos son obligatorios.');</script>";
        } else {
            //determinar la tabla a actualizar dependiendo el tipo de usuario
            if ($user_type === 'Paciente') {
                $query_update = "UPDATE Pacientes SET password = ?, telefono = ?, detalles = ? WHERE IDpaciente = ?";
            } elseif ($user_type === 'Personal') {
                $query_update = "UPDATE Personal SET password = ?, telefono = ?, detalles = ? WHERE IDpersonal = ?";
            }

            //ejecutar el query de actualización
            $stmt = $con->prepare($query_update);
            $stmt->bind_param("sssi", $new_password, $new_telefono, $new_detalles, $user_id);

            if ($stmt->execute()) {
                echo "<script>alert('Perfil actualizado exitosamente.'); window.location.href='verPerfil.php';</script>";
            } else {
                echo "<script>alert('Error al actualizar el perfil.');</script>";
            }
            $stmt->close();
        }
    }
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Perfil del Usuario</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <link rel="stylesheet" href="css/Style/user_style.css">
    <link rel="stylesheet" href="css/General/global.css">
    <link rel="stylesheet" href="css/Perfil/editarPerfil.css">
</head>
<body>
    <div class="contenedor-perfil">
        <div class="encabezado-perfil">
            <h2 class="titulo-formulario">Editar Perfil</h2>
            <span class="insignia-tipo-usuario" style="--user-type-color: <?php echo $user_type === 'Paciente' ? '#4a6fa5' : '#ff7e5f'; ?>">
                <?php echo $user_type === 'Paciente' ? 'Paciente' : 'Personal'; ?>
            </span>
        </div>

        <div class="elemento-detalle">
                    <span class="etiqueta-detalle">Nombre</span>
                    <div class="valor-detalle">
                        <?php echo htmlspecialchars($user_data['nombre']); ?>
                    </div>
                </div>

                <div class="elemento-detalle">
                    <span class="etiqueta-detalle">Edad</span>
                    <div class="valor-detalle">
                        <?php echo htmlspecialchars($user_data['edad']); ?>
                    </div>
                </div>

        <form method="POST" action="">
            <div class="detalles-perfil">
                <div class="columna-izquierda">
                <div class="elemento-detalle contenedor-contrasena">
                    <span class="etiqueta-detalle">Contraseña</span>
                    <div class="envoltura-contrasena">
                        <input type="password" class="valor-detalle" id="password" name="password" 
                            value="<?php echo htmlspecialchars($user_data['password']); ?>" 
                            pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$" 
                            title="La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra" 
                            required>

                        <button type="button" class="boton-alternar-contrasena" onclick="togglePassword()">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>


                    <div class="elemento-detalle">
                        <span class="etiqueta-detalle">Teléfono</span>
                        <input type="text" class="valor-detalle" id="telefono" name="telefono" 
                               value="<?php echo htmlspecialchars($user_data['telefono']); ?>" 
                               pattern="^\d{10}$" 
                               title="El teléfono debe contener exactamente 10 dígitos" 
                               required>
                    </div>
                </div>

                <div class="columna-derecha">
                    <div class="elemento-detalle">
                        <span class="etiqueta-detalle">Detalles</span>
                        <textarea class="valor-detalle" id="detalles" name="detalles" rows="8" 
                                  placeholder="Ingrese detalles adicionales"><?php echo htmlspecialchars($user_data['detalles']); ?></textarea>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="update_profile" class="boton-editar-contrasena">
                <i class="fas fa-save"></i> Confirmar cambios
            </button>
        </form>
        
        <button class="boton-salir" onclick="window.location.href='verPerfil.php'">
            <i class="fas fa-cancel"></i> Cancelar
        </button>
    </div>

    <script src="scripts/editarPerfil.js"></script>

</body>
</html>