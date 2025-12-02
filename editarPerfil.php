<?php
    session_start();

    include("connection.php");

    // Ensure the user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        die("Acceso denegado. Por favor, inicie sesión.");
    }

    $user_id = $_SESSION['user_id']; // Get the current user's ID
    $user_type = $_SESSION['user_type']; // Get the current user's type

    // Fetch the user's data based on their type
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

        // Validate inputs
        if (empty($new_password) || empty($new_telefono)) {
            echo "<script>alert('Todos los campos son obligatorios.');</script>";
        } else {
            // Determine the table to update based on user type
            if ($user_type === 'Paciente') {
                $query_update = "UPDATE Pacientes SET password = ?, telefono = ?, detalles = ? WHERE IDpaciente = ?";
            } elseif ($user_type === 'Personal') {
                $query_update = "UPDATE Personal SET password = ?, telefono = ?, detalles = ? WHERE IDpersonal = ?";
            }

            // Execute the update query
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
    <div class="profile-container">
        <div class="profile-header">
            <h2 class="form-title">Editar Perfil</h2>
            <span class="user-type-badge" style="--user-type-color: <?php echo $user_type === 'Paciente' ? '#4a6fa5' : '#ff7e5f'; ?>">
                <?php echo $user_type === 'Paciente' ? 'Paciente' : 'Personal'; ?>
            </span>
        </div>

        <div class="detail-item">
                    <span class="detail-label">Nombre</span>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($user_data['nombre']); ?>
                    </div>
                </div>

                <div class="detail-item">
                    <span class="detail-label">Edad</span>
                    <div class="detail-value">
                        <?php echo htmlspecialchars($user_data['edad']); ?>
                    </div>
                </div>

        <form method="POST" action="">
            <div class="profile-details">
                <div class="left-column">
                <div class="detail-item password-container">
                    <span class="detail-label">Contraseña</span>
                    <div class="password-wrapper">
                        <input type="password" class="detail-value" id="password" name="password" 
                            value="<?php echo htmlspecialchars($user_data['password']); ?>" 
                            pattern="^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$" 
                            title="La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra" 
                            required>

                        <button type="button" class="btn-toggle-password" onclick="togglePassword()">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>


                    <div class="detail-item">
                        <span class="detail-label">Teléfono</span>
                        <input type="text" class="detail-value" id="telefono" name="telefono" 
                               value="<?php echo htmlspecialchars($user_data['telefono']); ?>" 
                               pattern="^\d{10}$" 
                               title="El teléfono debe contener exactamente 10 dígitos" 
                               required>
                    </div>
                </div>

                <div class="right-column">
                    <div class="detail-item">
                        <span class="detail-label">Detalles</span>
                        <textarea class="detail-value" id="detalles" name="detalles" rows="8" 
                                  placeholder="Ingrese detalles adicionales"><?php echo htmlspecialchars($user_data['detalles']); ?></textarea>
                    </div>
                </div>
            </div>
            
            <button type="submit" name="update_profile" class="btn-edit-password">
                <i class="fas fa-save"></i> Confirmar cambios
            </button>
        </form>
        
        <button class="btn-salir" onclick="window.location.href='verPerfil.php'">
            <i class="fas fa-cancel"></i> Cancelar
        </button>
    </div>

    <script src="scripts/editarPerfil.js"></script>

</body>
</html>