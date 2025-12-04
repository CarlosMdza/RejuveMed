<?php
session_start();

include("../connection.php");

//asegurar que el usuario inició sesión
if (!isset($_SESSION['user_id']) || $_SESSION['user_type'] !== 'Personal') {
    die("Acceso denegado. Por favor, inicie sesión como personal.");
}

$IDpersonal = $_SESSION['user_id'];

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
                fetch(`pacienteAgendarCita_Personal.php?get_occupied_hours=1&fecha=\${fecha}`)
                    .then(response => response.json())
                    .then(occupiedHours => updateTimePicker(occupiedHours));
            }
        } })";
    }
    echo ";});
    </script>";
    
    return false; //evita que se ejecute código adicional
}

//obtener tratamientos disponibles con duración
$query = "SELECT IDtratamiento, nombre, duracion FROM Tratamientos";
$result = mysqli_query($con, $query);
if (!$result) {
    die("Error al cargar tratamientos: " . mysqli_error($con));
}

$tratamientos_data = [];
while ($row = mysqli_fetch_assoc($result)) {
    $tratamientos_data[] = $row;
}

//obtener pacientes para el autocomplete
$pacientes_query = "SELECT IDpaciente, nombre FROM Pacientes";
$pacientes_result = mysqli_query($con, $pacientes_query);
if (!$pacientes_result) {
    die("Error al cargar pacientes: " . mysqli_error($con));
}

$pacientes = [];
while ($row = mysqli_fetch_assoc($pacientes_result)) {
    $pacientes[] = [
        'id' => $row['IDpaciente'],
        'nombre_completo' => $row['nombre']
    ];
}

//obtener horarios ocupados si se solicita via AJAX
if (isset($_GET['get_occupied_hours'])) {
    $fecha = $_GET['fecha'];
    $occupiedHours = [];
    
    $query = "SELECT TIME(fecha) as hora, TIME(fechaFin) as horaFin 
          FROM Citas 
          WHERE DATE(fecha) = '$fecha' AND estado != 'Cancelada'";
    
    $result = mysqli_query($con, $query);
    if (!$result) {
        die(json_encode(['error' => mysqli_error($con)]));
    }
    
    while ($row = mysqli_fetch_assoc($result)) {
        $occupiedHours[] = [
            'start' => $row['hora'],
            'end' => $row['horaFin']
        ];
    }
    
    header('Content-Type: application/json');
    echo json_encode($occupiedHours);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] == "POST") {
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $IDtratamiento = $_POST['IDtratamiento'] ?? '';
    $IDpaciente = $_POST['IDpaciente'] ?? '';
    
    //guardar temporalmente los datos del formulario
    echo "<script>
        localStorage.setItem('tempFecha', '" . addslashes($fecha) . "');
        localStorage.setItem('tempHora', '" . addslashes($hora) . "');
        localStorage.setItem('tempTratamiento', '" . addslashes($IDtratamiento) . "');
    </script>";

    if (!empty($fecha) && !empty($hora) && !empty($IDtratamiento) && !empty($IDpaciente)) {
        //obtener la duración del tratamiento seleccionado
        $query = "SELECT duracion FROM Tratamientos WHERE IDtratamiento = '$IDtratamiento'";
        $duracion_result = mysqli_query($con, $query);
        if (!$duracion_result || mysqli_num_rows($duracion_result) == 0) {
            showSweetAlert('error', 'Error', 'Tratamiento no válido o no encontrado.', null, true);
            exit;
        }
        
        $row = mysqli_fetch_assoc($duracion_result);
        $duracion = $row['duracion'];

        //combinar fecha y hora
        $horaCompleta = $hora . ':00';
        $datetime = $fecha . ' ' . $horaCompleta;
        
        //validar rango de hora
        $horaMin = '10:00:00';
        $horaMax = '18:00:00';
        
        if ($horaCompleta < $horaMin || $horaCompleta > $horaMax) {
            showSweetAlert('error', 'Error', 'La hora debe estar entre las 10:00 AM y 6:00 PM.', null, true);
            exit;
        }
        
        try {
            $now = new DateTime('now');
            $now->setTime(0, 0, 0); //considerar el día completo
            
            $datetimeLocal = new DateTime($datetime);
            
            //verificar anticipación mínima de 1 día completo
            $diferencia = $now->diff($datetimeLocal);
            if ($diferencia->days < 1 || $datetimeLocal <= $now) {
                $minAvailableDate = clone $now;
                $minAvailableDate->modify('+1 day');
                showSweetAlert('error', 'Error', 'Debes agendar con al menos 1 día completo de anticipación. La primera fecha disponible es ' . $minAvailableDate->format('d/m/Y'), null, true);
                exit;
            }
            
            //calcular fecha de fin
            $datetimeFinLocal = clone $datetimeLocal;
            $datetimeFinLocal->modify("+$duracion hours");
            
            //validar que no pase de las 18:00 horas (permitir exactamente 18:00)
            $horaFin = $datetimeFinLocal->format('H:i:s');
            if ($horaFin > $horaMax) {
                showSweetAlert('error', 'Error', 'El tratamiento no puede terminar después de las 18:00. Por favor, elija una hora más temprana o un tratamiento más corto.', null, true);
                exit;
            }
            
            //validar citas después de 17:00 (incluyendo las 17:00 exactas)
            $hora17 = new DateTime($fecha . ' 17:00:00');
            if ($datetimeLocal >= $hora17 && $duracion > 1) {
                showSweetAlert('error', 'Error', 'Solo se permiten citas de 1 hora después de las 17:00.', null, true);
                exit;
            }
            
            //formatear para consulta SQL
            $fechaBD = $datetimeLocal->format('Y-m-d H:i:s');
            $fechaFinBD = $datetimeFinLocal->format('Y-m-d H:i:s');

            //revisdar por citas sobrepuestas
            $query = "SELECT * FROM Citas WHERE 
                (fecha < '$fechaFinBD' AND fechaFin > '$fechaBD') AND estado != 'Cancelada'";
            $result = mysqli_query($con, $query);

            if (!$result) {
                showSweetAlert('error', 'Error', 'Error al verificar disponibilidad: ' . mysqli_error($con), null, true);
                exit;
            }

            if (mysqli_num_rows($result) > 0) {
                showSweetAlert('warning', 'Horario ocupado', 'Ya existe una cita en ese horario. Por favor, elija otro.', null, true);
            } else {
                //inserción de cita en la tabla
                $query = "INSERT INTO Citas (IDpaciente, IDtratamiento, fecha, fechaFin) 
                          VALUES ('$IDpaciente', '$IDtratamiento', '$fechaBD', '$fechaFinBD')";
                $result = mysqli_query($con, $query);

                if ($result) {
                    //limpiar datos temporales
                    echo "<script>
                        localStorage.removeItem('tempFecha');
                        localStorage.removeItem('tempHora');
                        localStorage.removeItem('tempTratamiento');
                    </script>";
                    showSweetAlert('success', '¡Éxito!', 'Cita agendada correctamente', 'verCitasPacientes_Personal.php');
                } else {
                    showSweetAlert('error', 'Error', 'Error al agendar la cita: ' . mysqli_error($con), null, true);
                }
            }
        } catch (Exception $e) {
            showSweetAlert('error', 'Error', 'Formato de fecha/hora inválido: ' . $e->getMessage(), null, true);
        }
    } else {
        showSweetAlert('error', 'Error', 'Por favor, complete todos los campos requeridos.', null, true);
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
    <link rel="stylesheet" href="https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css">
    <link rel="stylesheet" href="../css/General/agendarCita.css">
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
</head>
<body class="tema-personal">
    <div class="contenedor-cita">
        <div class="encabezado-cita">
            <h2><i class="fas fa-calendar-plus"></i> Agendar Nueva Cita</h2>
        </div>
        
        <form method="POST" class="formulario-cita" onsubmit="return validateForm()">
            <div class="grupo-formulario">
                <label for="paciente"><i class="fas fa-user"></i> Paciente*</label>
                <input type="text" id="paciente" name="paciente" placeholder="Buscar paciente..." autocomplete="off">
                <input type="hidden" id="IDpaciente" name="IDpaciente">
            </div>
            
            <div class="fila-formulario">
                <div class="grupo-formulario">
                    <label for="fecha"><i class="far fa-calendar-alt"></i> Fecha*</label>
                    <input type="date" id="fecha" name="fecha" required min="<?php 
                        $minDate = new DateTime('now');
                        $minDate->modify('+1 day'); //+1 día completo
                        echo $minDate->format('Y-m-d'); 
                    ?>">
                </div>
                
                <div class="grupo-formulario">
                    <label for="hora"><i class="far fa-clock"></i> Hora*</label>
                    <select id="hora" name="hora" required>
                        <option value="">Seleccione una hora</option>
                        <?php 
                        //generar opciones de hora de 10:00 a 17:00 (última hora disponible para tratamientos de 1 hora)
                        for ($h = 10; $h <= 17; $h++) {
                            echo "<option value='".str_pad($h, 2, '0', STR_PAD_LEFT).":00'>".str_pad($h, 2, '0', STR_PAD_LEFT).":00</option>";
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
                            echo "<option value='" . htmlspecialchars($row['IDtratamiento']) . "' 
                                  data-duracion='" . htmlspecialchars($row['duracion']) . "'>" . 
                                  htmlspecialchars($row['nombre']) . " (Duración: " . htmlspecialchars($row['duracion']) . " hora" . ($row['duracion'] > 1 ? 's' : '') . ")</option>";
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
            
            <div class="grupo-botones">
                <a href="CtalogoRecepcionista.php" class="boton boton-secundario">
                    <i class="fas fa-arrow-left"></i> Regresar
                </a>
                <button type="submit" class="boton boton-primario">
                    <i class="fas fa-calendar-check"></i> Agendar Cita
                </button>
            </div>
        </form>
    </div>

    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.min.js"></script>
    <script>
    const pacientesData = <?php echo json_encode($pacientes); ?>;
    </script>
    <script src="../scripts/AgendarCita.js"></script>

</body>
</html>