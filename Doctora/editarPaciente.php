<?php
    session_start();

    include("../connection.php");

    //validar si el id viene en la url
    if (isset($_GET['id']) && is_numeric($_GET['id'])) {
        $id = $_GET['id'];

        //obtener los datos actuales del paciente
        $query = "SELECT * FROM Pacientes WHERE IDpaciente = $id LIMIT 1";
        $result = mysqli_query($con, $query);

        if ($result && mysqli_num_rows($result) > 0) {
            $patient = mysqli_fetch_assoc($result);
        } else {
            die("Paciente no encontrado.");
        }
    } else {
        die("ID de paciente no válido.");
    }

    //manejar la información del formulario para actualizar los datos del paciente
    if ($_SERVER['REQUEST_METHOD'] == "POST") {
        $nombre = $_POST['nombre'];
        $edad = $_POST['edad'];
        $telefono = $_POST['telefono'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];

        if (!empty($nombre) && is_numeric($edad) && is_numeric($telefono) && $edad > 0 && $telefono > 0) {
            //verificar si los campos de contraseña están llenos y coinciden
            if (!empty($new_password) && $new_password === $confirm_password) {
                //actualizar los datos del paciente incluyendo la contraseña
                $query = "UPDATE Pacientes SET nombre = '$nombre', edad = $edad, telefono = '$telefono', password = '$new_password' WHERE IDpaciente = $id";
            } else if (empty($new_password)) {
                //actualizar los datos del paciente sin cambiar la contraseña
                $query = "UPDATE Pacientes SET nombre = '$nombre', edad = $edad, telefono = '$telefono' WHERE IDpaciente = $id";
            } else {
                echo "Las contraseñas no coinciden.";
                die;
            }

            mysqli_query($con, $query);

            echo "Paciente actualizado exitosamente.";
            header("Location: tablaPacientes.php");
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
    <title>Editar Paciente</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../css/General/Edicion.css">
    <link rel="stylesheet" href="../css/Medico/editarPaciente.css">
    <style>
        
    </style>
</head>
<body>
    <div class="contenedor-edicion">
        <div class="encabezado-edicion">
            <h1 class="titulo-edicion">
                <i class="fas fa-user-edit"></i> Editar Paciente
            </h1>
        </div>
        
        <div class="contenido-formulario">
            <form method="post">
                <div class="grupo-formulario">
                    <label for="nombre">Nombre completo</label>
                    <input type="text" class="control-formulario" id="nombre" name="nombre" 
                           value="<?php echo htmlspecialchars($patient['nombre']); ?>" required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="edad">Edad</label>
                    <input type="number" class="control-formulario" id="edad" name="edad" 
                           value="<?php echo htmlspecialchars($patient['edad']); ?>" 
                           min="18" 
                           oninvalid="this.setCustomValidity('Edad mínima 18 años')" 
                           oninput="this.setCustomValidity('')" 
                           required>
                </div>
                
                <div class="grupo-formulario">
                    <label for="telefono">Teléfono</label>
                    <div class="icono-entrada">
                        <input type="text" class="control-formulario" id="telefono" name="telefono" 
                               value="<?php echo htmlspecialchars($patient['telefono']); ?>" 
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
                    <i class="fas fa-save"></i> Actualizar Paciente
                </button>
                
                <a href="tablaPacientes.php" class="boton-enlace">
                    <i class="fas fa-arrow-left"></i> Volver a la lista de pacientes
                </a>
            </form>
        </div>
    </div>

    <script src="../scripts/editarPaciente.js"></script>
</body>
</html>