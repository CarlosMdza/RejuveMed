document.addEventListener("DOMContentLoaded", () => {
    restoreFormData();
    setupEventListeners();
});

// Constantes para los ID de los elementos
const IDs = {
    FECHA: 'fecha',
    HORA: 'hora',
    TRATAMIENTO: 'IDtratamiento',
    DURACION: 'duracion',
    DURACION_DISPLAY: 'duracion-display',
    FECHA_FIN: 'fechaFin',
    PACIENTE: 'IDpaciente'
};

// Constantes para las claves de localStorage
const LS_KEYS = {
    FECHA: 'tempFecha',
    HORA: 'tempHora',
    TRATAMIENTO: 'tempTratamiento'
};

// --- Funciones de Persistencia (localStorage) ---

/**
 * Guarda los datos actuales del formulario en localStorage.
 */
function saveFormData() {
    localStorage.setItem(LS_KEYS.FECHA, document.getElementById(IDs.FECHA).value);
    localStorage.setItem(LS_KEYS.HORA, document.getElementById(IDs.HORA).value);
    localStorage.setItem(LS_KEYS.TRATAMIENTO, document.getElementById(IDs.TRATAMIENTO).value);
}

/**
 * Restaura los datos del formulario desde localStorage.
 */
function restoreFormData() {
    const fecha = localStorage.getItem(LS_KEYS.FECHA);
    const hora = localStorage.getItem(LS_KEYS.HORA);
    const tratamiento = localStorage.getItem(LS_KEYS.TRATAMIENTO);

    if (fecha && hora && tratamiento) {
        document.getElementById(IDs.FECHA).value = fecha;
        document.getElementById(IDs.HORA).value = hora;
        document.getElementById(IDs.TRATAMIENTO).value = tratamiento;
        // Llama a las actualizaciones necesarias después de restaurar los valores
        updateDuration(); 
        fetchOccupiedHours(fecha);
    }
}

// --- Configuración de Eventos ---

function setupEventListeners() {
    document.getElementById(IDs.TRATAMIENTO).addEventListener("change", function() {
        updateDuration();
        saveFormData(); // Guardar después de cambiar el tratamiento
    });
    
    document.getElementById(IDs.HORA).addEventListener("change", function() {
        updateHoraFin();
        saveFormData(); // Guardar después de cambiar la hora
    });
    
    document.getElementById(IDs.FECHA).addEventListener("change", function() {
        const fecha = this.value;
        if (fecha) fetchOccupiedHours(fecha);
        saveFormData(); // Guardar después de cambiar la fecha
    });
}

// --- Funciones de Lógica de Citas ---

/**
 * Obtiene las horas ocupadas para una fecha dada desde el servidor.
 * @param {string} fecha - Fecha en formato 'YYYY-MM-DD'.
 */
function fetchOccupiedHours(fecha) {
    const url = `${window.ajaxUrl || 'pacienteAgendarCita.php'}?get_occupied_hours=1&fecha=${fecha}`;
    fetch(url)
        .then(res => res.json())
        .then(occupiedHours => updateTimePicker(occupiedHours))
        .catch(err => console.error("Error cargando horarios ocupados:", err));
}

/**
 * Actualiza la duración del tratamiento y desencadena otras actualizaciones.
 */
function updateDuration() {
    const select = document.getElementById(IDs.TRATAMIENTO);
    // Usa 0 como valor predeterminado si el dataset no existe
    const duracion = parseInt(select.options[select.selectedIndex].dataset.duracion || 0, 10);
    
    document.getElementById(IDs.DURACION_DISPLAY).textContent = duracion 
        ? `${duracion} hora${duracion > 1 ? 's' : ''}` 
        : "Seleccione un tratamiento";
        
    document.getElementById(IDs.DURACION).value = duracion;
    
    updateHoraFin();
    const fecha = document.getElementById(IDs.FECHA).value;
    // Solo actualiza el selector si hay una fecha seleccionada
    if (fecha) fetchOccupiedHours(fecha); 
}

/**
 * Calcula y actualiza la hora de finalización de la cita.
 */
function updateHoraFin() {
    const duracion = parseInt(document.getElementById(IDs.DURACION).value, 10);
    const fecha = document.getElementById(IDs.FECHA).value;
    const hora = document.getElementById(IDs.HORA).value;
    const fechaFinInput = document.getElementById(IDs.FECHA_FIN);

    if (!duracion || !fecha || !hora) {
        fechaFinInput.value = "";
        fechaFinInput.style.color = ''; // Limpiar color
        return;
    }

    // Crea un objeto Date con la fecha y hora de inicio
    const fin = new Date(`${fecha}T${hora}:00`); 
    // Añade las horas de duración.
    fin.setHours(fin.getHours() + duracion); 

    const horaFin = fin.getHours().toString().padStart(2, '0');
    const minFin = fin.getMinutes().toString().padStart(2, '0');
    
    // El límite es las 18:00
    const horaLimite = 18;
    const minLimite = 0;

    // Verificar si la hora de fin excede las 18:00
    if (fin.getHours() > horaLimite || (fin.getHours() === horaLimite && fin.getMinutes() > minLimite)) {
        fechaFinInput.value = `${horaFin}:${minFin} (Fuera de horario)`;
        fechaFinInput.style.color = 'red';
    } else {
        fechaFinInput.value = `${horaFin}:${minFin}`;
        fechaFinInput.style.color = '';
    }
}

/**
 * Actualiza las opciones del selector de hora basándose en horarios ocupados y reglas de negocio.
 * @param {Array<Object>} occupiedHours - Lista de objetos con 'start' y 'end' de citas ocupadas.
 */
function updateTimePicker(occupiedHours) {
    const options = document.getElementById(IDs.HORA).querySelectorAll("option");
    const duracion = parseInt(document.getElementById(IDs.DURACION).value, 10);
    const fecha = document.getElementById(IDs.FECHA).value;
    
    // 1. Resetear todas las opciones
    options.forEach(opt => {
        if (opt.value !== '') {
            opt.disabled = false; 
            opt.style.color = ''; 
            opt.title = ''; 
            opt.classList.remove('disabled-option');
        }
    });

    // 2. Deshabilitar horarios ocupados
    occupiedHours.forEach(r => {
        const start = r.start.slice(0, 5); // Ej: "10:00"
        const end = r.end.slice(0, 5);   // Ej: "11:00"
        
        options.forEach(opt => {
            // Deshabilita si la hora de inicio de la opción está dentro de una cita ocupada
            if (opt.value >= start && opt.value < end) {
                opt.disabled = true; 
                opt.style.color = '#999'; 
                opt.title = 'Horario ocupado'; 
                opt.classList.add('disabled-option');
            }
        });
    });

    // 3. Aplicar reglas de negocio (Horario de cierre, duración máxima)
    if (fecha && duracion) {
        options.forEach(opt => {
            if (opt.value !== '' && !opt.disabled) { // Solo si la opción no está ya deshabilitada
                const inicio = new Date(`${fecha}T${opt.value}:00`);
                const fin = new Date(inicio); 
                fin.setHours(fin.getHours() + duracion);
                
                // Define el horario de cierre (18:00) y el límite de las 17:00
                const cierre = new Date(`${fecha}T18:00:00`);
                const limite17 = new Date(`${fecha}T17:00:00`);
                
                // Regla 1: Excede horario de cierre (18:00)
                if (fin > cierre) {
                    opt.disabled = true; 
                    opt.style.color = '#999'; 
                    opt.title = 'Excede horario de cierre (18:00)';
                } 
                
                // Regla 2: Solo citas de 1h después de las 17:00
                // La hora de inicio (opt.value) debe ser 17:00 o posterior, Y la duración debe ser mayor a 1 hora.
                // Usamos el valor del option para la comparación, simplificando el uso de Date objects.
                if (opt.value >= '17:00' && duracion > 1) { 
                    opt.disabled = true; 
                    opt.style.color = '#999'; 
                    opt.title = 'Solo citas de 1h a partir de las 17:00';
                }
            }
        });
    }
}

// --- Validación del Formulario ---

function validateForm() {
    const paciente = document.getElementById(IDs.PACIENTE).value;
    if (!paciente) {
        Swal.fire({icon: 'error', title: 'Paciente requerido', text: 'Seleccione un paciente'}); 
        return false;
    }

    const fechaInput = document.getElementById(IDs.FECHA).value;
    const horaSelect = document.getElementById(IDs.HORA);
    const duracion = document.getElementById(IDs.DURACION).value;
    const fechaFin = document.getElementById(IDs.FECHA_FIN).value;

    // Validación de anticipación
    const hoy = new Date(); 
    hoy.setHours(0, 0, 0, 0);
    const fechaCita = new Date(fechaInput);

    // Debe ser al menos 1 día de anticipación, es decir, la cita debe ser mañana o después.
    // Si la diferencia es < 1 día (por ej. 0 días), entonces no se cumple.
    const diffDays = (fechaCita - hoy) / (1000 * 60 * 60 * 24);
    if (diffDays < 1) {
        const minDate = new Date(hoy); 
        minDate.setDate(hoy.getDate() + 1);
        Swal.fire({icon: 'error', title: 'Anticipación requerida', text: `Debe agendar con 1 día de anticipación. Primera fecha disponible: ${minDate.toLocaleDateString('es-ES')}`});
        return false;
    }

    // Validación de campos incompletos
    if (!horaSelect.value || !duracion) {
        Swal.fire({icon: 'error', title: 'Campos incompletos', text: 'Complete la hora y el tratamiento'}); 
        return false;
    }
    
    // Validación de horario no disponible
    if (horaSelect.options[horaSelect.selectedIndex].disabled) {
        Swal.fire({icon: 'error', title: 'Horario ocupado', text: 'La hora seleccionada no está disponible o no cumple con las reglas de duración/horario'}); 
        return false;
    }
    
    // Validación de hora de fin fuera de horario
    if (fechaFin.includes("(Fuera de horario)")) {
        Swal.fire({icon: 'error', title: 'Horario no válido', text: 'El tratamiento debe terminar antes o a las 18:00'}); 
        return false;
    }

    // Si todo es válido, eliminar los datos temporales al enviar el formulario
    localStorage.removeItem(LS_KEYS.FECHA);
    localStorage.removeItem(LS_KEYS.HORA);
    localStorage.removeItem(LS_KEYS.TRATAMIENTO);

    return true;
}