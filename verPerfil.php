<?php
    session_start();

    include("connection.php");

    // Ensure the user is logged in
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        die("Acceso denegado. Por favor, inicie sesión.");
    }

    $user_id = $_SESSION['user_id']; // Get the current user's ID
    $user_type = $_SESSION['user_type']; // Get the current user's type

    // Determine the return URL based on user type and ID
    $return_url = '';
    if ($user_type === 'Paciente') {
        $return_url = './Paciente/catalogoTratamientos.php';
        $query = "SELECT * FROM Pacientes WHERE IDpaciente = '$user_id' LIMIT 1";
    } elseif ($user_type === 'Personal') {
        if ($user_id == 1) {
            $return_url = './Doctora/tablaTratamientos.php';
        } else {
            $return_url = './Personal/CtalogoRecepcionista.php';
        }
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
    <link rel="stylesheet" href="css/Perfil/verPerfil.css">
</head>
<body>
    <div class="profile-container">
        <div class="profile-header">
            <h2 class="form-title">Mi Perfil</h2>
            <span class="user-type-badge" style="--user-type-color: <?php echo $user_type === 'Paciente' ? '#4a6fa5' : '#ff7e5f'; ?>">
                <?php echo $user_type === 'Paciente' ? 'Paciente' : 'Personal'; ?>
            </span>
        </div>
        
        <div class="profile-details">
            <div class="detail-item">
                <span class="detail-label">ID de Usuario</span>
                <div class="detail-value">
                    <?php echo htmlspecialchars($user_type === 'Paciente' ? $user_data['IDpaciente'] : $user_data['IDpersonal']); ?>
                </div>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Nombre</span>
                <div class="detail-value">
                    <?php echo htmlspecialchars($user_data['nombre']); ?>
                </div>
            </div>
            
            <div class="detail-item password-container">
                <span class="detail-label">Contraseña</span>
                <div class="detail-value" 
                    id="password" 
                    data-pass="<?php echo htmlspecialchars($user_data['password']); ?>">
                    ********
                    <button class="btn-toggle-password" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            
            <div class="detail-item">
                <span class="detail-label">Teléfono</span>
                <div class="detail-value">
                    <?php echo htmlspecialchars($user_data['telefono']); ?>
                </div>
            </div>
            
            <div class="detail-item">
                <span class="detail-label">Edad</span>
                <div class="detail-value">
                    <?php echo htmlspecialchars($user_data['edad']); ?>
                </div>
            </div>
            
            <div class="detail-item" style="grid-column: span 2">
                <span class="detail-label">Detalles</span>
                <div class="detail-value">
                    <?php echo htmlspecialchars($user_data['detalles']); ?>
                </div>
            </div>
        </div>
        
        <button class="btn-edit-password" onclick="window.location.href='editarPerfil.php'">
            <i class="fas fa-pencil"></i> Editar 
        </button>
        
        <button class="btn-salir" onclick="window.location.href='logout.php'">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </button>

        <button class="btn-volver" onclick="window.location.href='<?php echo $return_url; ?>'">
            <i class="fas fa-arrow-left"></i> Volver
        </button>
    </div>

    <script src="scripts/verPerfil.js"></script>
    
</body>
</html>