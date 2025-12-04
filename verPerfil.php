<?php
    session_start();

    include("connection.php");

    //verificar que el usuario inició sesión
    if (!isset($_SESSION['user_id']) || !isset($_SESSION['user_type'])) {
        die("Acceso denegado. Por favor, inicie sesión.");
    }

    $user_id = $_SESSION['user_id']; //obtener el ID del usuario actual
    $user_type = $_SESSION['user_type']; //obtener el tipo de usuario actual

    //determinar la URL de retorno basada en su tipo e ID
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
    <div class="contenedor-perfil">
        <div class="encabezado-perfil">
            <h2 class="titulo-formulario">Mi Perfil</h2>
            <span class="insignia-tipo-usuario" style="--user-type-color: <?php echo $user_type === 'Paciente' ? '#4a6fa5' : '#ff7e5f'; ?>">
                <?php echo $user_type === 'Paciente' ? 'Paciente' : 'Personal'; ?>
            </span>
        </div>
        
        <div class="detalles-perfil">
            <div class="elemento-detalle">
                <span class="etiqueta-detalle">ID de Usuario</span>
                <div class="valor-detalle">
                    <?php echo htmlspecialchars($user_type === 'Paciente' ? $user_data['IDpaciente'] : $user_data['IDpersonal']); ?>
                </div>
            </div>
            
            <div class="elemento-detalle">
                <span class="etiqueta-detalle">Nombre</span>
                <div class="valor-detalle">
                    <?php echo htmlspecialchars($user_data['nombre']); ?>
                </div>
            </div>
            
            <div class="elemento-detalle contenedor-contrasena">
                <span class="etiqueta-detalle">Contraseña</span>
                <div class="valor-detalle" 
                    id="password" 
                    data-pass="<?php echo htmlspecialchars($user_data['password']); ?>">
                    ********
                    <button class="boton-alternar-contrasena" onclick="togglePassword()">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>

            
            <div class="elemento-detalle">
                <span class="etiqueta-detalle">Teléfono</span>
                <div class="valor-detalle">
                    <?php echo htmlspecialchars($user_data['telefono']); ?>
                </div>
            </div>
            
            <div class="elemento-detalle">
                <span class="etiqueta-detalle">Edad</span>
                <div class="valor-detalle">
                    <?php echo htmlspecialchars($user_data['edad']); ?>
                </div>
            </div>
            
            <div class="elemento-detalle" style="grid-column: span 2">
                <span class="etiqueta-detalle">Detalles</span>
                <div class="valor-detalle">
                    <?php echo htmlspecialchars($user_data['detalles']); ?>
                </div>
            </div>
        </div>
        
        <button class="boton-editar-contrasena" onclick="window.location.href='editarPerfil.php'">
            <i class="fas fa-pencil"></i> Editar 
        </button>
        
        <button class="boton-salir" onclick="window.location.href='logout.php'">
            <i class="fas fa-sign-out-alt"></i> Cerrar Sesión
        </button>

        <button class="boton-volver" onclick="window.location.href='<?php echo $return_url; ?>'">
            <i class="fas fa-arrow-left"></i> Volver
        </button>
    </div>

    <script src="scripts/verPerfil.js"></script>
    
</body>
</html>