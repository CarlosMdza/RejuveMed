<?php
session_start();

include("../connection.php");

//asegurar que el usuario inició sesión
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Paciente') {
    die("Acceso denegado. Por favor, inicie sesión como paciente.");
}

//función para mostrar alertas mejorada
function showSweetAlert($icon, $title, $text, $redirect = null, $preserveFormData = false) {
    echo "<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            icon: '$icon',
            title: '$title',
            text: '$text',
            confirmButtonColor: '#3085d6'
        })";
    if ($redirect) {
        echo ".then((result) => { if (result.isConfirmed) { window.location.href = '$redirect'; } })";
    } elseif ($preserveFormData) {
        echo ".then((result) => { if (result.isConfirmed) { 
            document.getElementById('fecha').value = localStorage.getItem('tempFecha');
            document.getElementById('hora').value = localStorage.getItem('tempHora');
            document.getElementById('IDtratamiento').value = localStorage.getItem('tempTratamiento');
            updateDuration();
            
            const fecha = localStorage.getItem('tempFecha');
            if (fecha) {
                fetch(`pacienteAgendarCita.php?get_occupied_hours=1&fecha=\${fecha}`)
                    .then(response => response.json())
                    .then(occupiedHours => updateTimePicker(occupiedHours));
            }
        } })";
    }
    echo ";});
    </script>";
}

$IDpaciente = $_SESSION['user_id'];

//obtener tratamientos disponibles
$query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos";
$result = mysqli_query($con, $query);
$tratamientos_data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $tratamientos_data[] = $row;
}

//obtener horarios ocupados si se solicita via AJAX
if (isset($_GET['get_occupied_hours'])) {
    $fecha = $_GET['fecha'];
    $occupiedHours = [];
    
    $query = "SELECT TIME(fecha) as hora, TIME(fechaFin) as horaFin FROM Citas 
         WHERE DATE(fecha) = '$fecha' AND estado != 'Cancelada'";
    $result = mysqli_query($con, $query);
    
    while ($row = mysqli_fetch_assoc($result)) {
        $occupiedHours[] = [
            'start' => $row['hora'],
            'end' => $row['horaFin']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($occupiedHours);
    exit();
}

//procesar el formulario de cita
if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $fecha = $_POST['fecha'];
    $hora = $_POST['hora'];
    $IDtratamiento = $_POST['IDtratamiento'];
    
    //guardar temporalmente los datos del formulario
    echo "<script>
        localStorage.setItem('tempFecha', '" . addslashes($fecha) . "');
        localStorage.setItem('tempHora', '" . addslashes($hora) . "');
        localStorage.setItem('tempTratamiento', '" . addslashes($IDtratamiento) . "');
    </script>";
    
    //obtener la duración del tratamiento seleccionado
    $query = "SELECT duracion FROM Tratamientos WHERE IDtratamiento = '$IDtratamiento'";
    $result = mysqli_query($con, $query);
    $row = mysqli_fetch_assoc($result);
    $duracion = $row['duracion'];

    $horaCompleta = $hora . ':00'; 
    $horaMin = '10:00:00';
    $horaMax = '18:00:00';

    //validar hora dentro del horario laboral
    if ($horaCompleta < $horaMin || $horaCompleta > $horaMax) {
        showSweetAlert('error', 'Error', 'La hora debe estar entre las 10:00 AM y 6:00 PM.', null, true);
        exit();
    }

    if (!empty($fecha) && !empty($hora) && !empty($IDtratamiento)) {
        $datetime = $fecha . ' ' . $horaCompleta;
        $datetimeObj = new DateTime($datetime);
        $datetimeFinObj = clone $datetimeObj;
        $datetimeFinObj->modify("+$duracion hours");
        $fechaFin = $datetimeFinObj->format('Y-m-d H:i:s');

        //validar duración máxima después de las 17:00
        $hora17 = new DateTime($fecha . ' 17:00:00');
        if ($datetimeObj >= $hora17 && $duracion > 1) {
            showSweetAlert('error', 'Error', 'Solo se permiten citas de 1 hora después de las 17:00.', null, true);
            exit();
        }

        //validar que no termine después de las 18:00
        $hora18 = new DateTime($fecha . ' 18:00:00');
        if ($datetimeFinObj > $hora18) {
            showSweetAlert('error', 'Error', 'El tratamiento no puede terminar después de las 18:00. Por favor, elija una hora más temprana.', null, true);
            exit();
        }

        //verificar solapamiento de citas
        $query = "SELECT * FROM Citas WHERE 
         (fecha < '$fechaFin' AND fechaFin > '$datetime') AND estado != 'Cancelada'";
        $result = mysqli_query($con, $query);

        if (mysqli_num_rows($result) > 0) {
            showSweetAlert('warning', 'Horario ocupado', 'Ya existe una cita en ese horario. Por favor, elija otro.', null, true);
        } else {
            $query = "INSERT INTO Citas (IDpaciente, IDtratamiento, fecha, fechaFin) 
                     VALUES ('$IDpaciente', '$IDtratamiento', '$datetime', '$fechaFin')";
            $result = mysqli_query($con, $query);

            if ($result) {
                //limpiar datos temporales
                echo "<script>
                    localStorage.removeItem('tempFecha');
                    localStorage.removeItem('tempHora');
                    localStorage.removeItem('tempTratamiento');
                </script>";
                showSweetAlert('success', '¡Éxito!', 'Cita agendada correctamente', 'verCitas_Paciente.php');
            } else {
                error_log("Error al agendar cita: " . mysqli_error($con));
                showSweetAlert('error', 'Error', 'Ocurrió un error al agendar la cita: ' . mysqli_error($con), null, true);
            }
        }
    } else {
        showSweetAlert('error', 'Error', 'Por favor, complete todos los campos.', null, true);
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Agendar Cita - RejuveMed</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <link rel="stylesheet" href="../css/General/agendarCita.css">
</head>
<body class="tema-paciente">
<div class="contenedor-cita">
        <div class="encabezado-cita">
            <h2><i class="fas fa-calendar-plus"></i> Agendar Nueva Cita</h2>
        </div>
        
        <form method="POST" class="formulario-cita" onsubmit="return validateForm()">
            <div class="fila-formulario">
                <div class="grupo-formulario">
                    <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                    <input type="date" id="fecha" name="fecha" required min="<?php 
                        $minDate = new DateTime('now');
                        $minDate->modify('+1 day');
                        echo $minDate->format('Y-m-d'); 
                    ?>">
                </div>
                
                <div class="grupo-formulario">
                    <label for="hora"><i class="far fa-clock"></i> Hora*</label>
                    <select id="hora" name="hora" required>
                        <option value="">Seleccione una hora</option>
                        <?php 
                        for ($h = 10; $h <= 17; $h++) {
                            echo '<option value="'.str_pad($h, 2, '0', STR_PAD_LEFT).':00">'.str_pad($h, 2, '0', STR_PAD_LEFT).':00</option>';
                        }
                        ?>
                    </select>
                </div>
            </div>
            
            <div class="grupo-formulario">
                <label for="IDtratamiento"><i class="fas fa-pills"></i> Tratamiento*</label>
                <select id="IDtratamiento" name="IDtratamiento" required onchange="updateDuration()">
                    <option value="">Seleccione un tratamiento</option>
                    <?php
                        foreach ($tratamientos_data as $row) {
                            echo '<option value="'.htmlspecialchars($row['IDtratamiento']).'" 
                                  data-duracion="'.htmlspecialchars($row['duracion']).'">'.
                                  htmlspecialchars($row['nombre']).' (Duración: '.htmlspecialchars($row['duracion']).' hora'.($row['duracion'] > 1 ? 's' : '').')</option>';
                        }
                    ?>
                </select>
            </div>
            
            <div class="fila-formulario">
                <div class="grupo-formulario">
                    <label><i class="fas fa-hourglass-half"></i> Duración</label>
                    <div class="duration-display" id="duracion-display">Seleccione un tratamiento</div>
                    <input type="hidden" id="duracion" name="duracion">
                </div>
                
                <div class="grupo-formulario">
                    <label for="fechaFin"><i class="fas fa-stopwatch"></i> Hora de Fin</label>
                    <input type="text" id="fechaFin" name="fechaFin" readonly>
                </div>
            </div>
            
            <div class="botones-grupo">
                <a href="catalogoTratamientos.php" class="boton boton-secundario">
                    <i class="fas fa-arrow-left"></i> Regresar
                </a>
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-calendar-check"></i> Agendar Cita
                </button>
            </div>
        </form>
    </div>

    <script src="../scripts/AgendarCita.js"></script>
</body>
</html>