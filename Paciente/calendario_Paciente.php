<?php
session_start();
include("../connection.php");

// Fetch data from the Citas table
$query = "SELECT c.IDcita, c.fecha, c.fechaFin, c.estado, c.IDpaciente, p.nombre as paciente 
          FROM Citas c
          JOIN Pacientes p ON c.IDpaciente = p.IDpaciente
          WHERE c.estado = 'Pendiente'";
$result = mysqli_query($con, $query);

$events = [];
while ($row = mysqli_fetch_assoc($result)) {
    $startTime = date('H:i', strtotime($row['fecha']));
    $endTime = date('H:i', strtotime($row['fechaFin']));
    $events[] = [
        'id' => $row['IDcita'],
        'title' => $startTime . ' - ' . $endTime ,
        'start' => $row['fecha'],
        'url' => 'verCitasPacientes_Doctora.php?paciente_id=' . $row['IDpaciente']
    ];
}

// Convert events to JSON format
$events_json = json_encode($events);
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendario de Citas</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
   <link rel="stylesheet" href="../css/General/calendario.css">
</head>
<body>
    <div class="container">
        <h1 class="page-title">Calendario de Citas</h1>
        
        <!-- Navigation Buttons -->
        <div class="nav-buttons">
            <button class="nav-button" onclick="window.location.href='pacienteAgendarCita.php'">
                <i class="fas fa-book"></i> Agendar Cita
            </button>
            
        </div>

        <!-- Calendar -->
        <div id="calendar"></div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>
    <script src="../scripts/calendario.js"></script>
</body>
</html>