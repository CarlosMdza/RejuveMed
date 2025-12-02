// Este script asume que '../scripts/citasUtils.js' (con fetchHorariosOcupados, isHourAvailable, updateHoraFin, showCustomError)
// está cargado ANTES en el HTML.

document.addEventListener("DOMContentLoaded", function () {
    const tratamientoSelect = document.getElementById("IDtratamiento");
    const duracionSelect = document.getElementById("duracion");
    const horaInput = document.getElementById("hora");
    const horaFinInput = document.getElementById("horaFin");
    const fechaInput = document.getElementById("fecha"); 
    const citaForm = document.getElementById("citaForm");
    
    // Este es el mismo archivo PHP, que responde a las peticiones AJAX con get_occupied_hours=1
    const ENDPOINT = 'verCitasPacientes_Doctora.php'; 

    /**
     * 1. Llena el campo de duración basado en el tratamiento seleccionado.
     */
    function updateDuracionOptions() {
        const selectedOption = tratamientoSelect.options[tratamientoSelect.selectedIndex];
        // Obtener la duración máxima del tratamiento desde el atributo data-duracion
        const maxDuracion = selectedOption ? selectedOption.getAttribute("data-duracion") : null;

        // Limpiar opciones existentes
        duracionSelect.innerHTML = '<option value="">Seleccione la duración</option>';

        // Rellenar con valores de 1 hasta maxDuracion (sólo si hay un tratamiento válido)
        if (maxDuracion) {
            const max = parseInt(maxDuracion, 10);
            for (let i = 1; i <= max; i++) {
                const option = document.createElement("option");
                option.value = i;
                option.textContent = `${i} hora${i > 1 ? 's' : ''}`;
                duracionSelect.appendChild(option);
            }
        }
        
        // Disparar la actualización de la hora de fin y la disponibilidad
        updateHoraFinPersonal();
        if (fechaInput.value) {
            fetchAndUpdateTimePicker(fechaInput.value);
        }
    }

    /**
     * 2. Calcula y actualiza la hora de fin usando la función global.
     */
    function updateHoraFinPersonal() {
        const selectedDuracion = duracionSelect.value;
        // La función global está definida en citasUtils.js
        if (typeof updateHoraFin === 'function') {
            updateHoraFin(horaInput, fechaInput, selectedDuracion, horaFinInput);
        } else {
            console.error("La función updateHoraFin no está definida. ¿Cargó citasUtils.js?");
        }
        
        // Disparar revalidación de disponibilidad (si la hora/duración actual es válida)
        if (fechaInput.value && duracionSelect.value) {
            fetchAndUpdateTimePicker(fechaInput.value);
        }
    }

    /**
     * 3. Cargar horarios y hacer una validación visual simple (función unificada para la Doctora).
     */
    async function fetchAndUpdateTimePicker(fecha) {
        try {
            horaInput.disabled = true;
            
            const duracion = duracionSelect.value;
            if (!duracion) return; 

            // Función global para obtener las citas ocupadas
            const occupiedHours = await fetchHorariosOcupados(fecha, ENDPOINT);
            
            // Validar la hora actualmente seleccionada
            if (horaInput.value) {
                const isCurrentTimeAvailable = isHourAvailable(horaInput.value, fecha, occupiedHours, duracion);
                
                if (!isCurrentTimeAvailable.available) {
                     // Muestra una advertencia visual o en consola si la hora actual es inválida
                     console.warn("Hora seleccionada inválida:", isCurrentTimeAvailable.reason);
                     // showCustomError(isCurrentTimeAvailable.reason); // Opcional: mostrar alerta
                }
            }
            
        } catch (error) {
            console.error('Error en fetchAndUpdateTimePicker:', error);
            // showCustomError('Error al cargar horarios disponibles.');
        } finally {
            horaInput.disabled = false;
        }
    }

    // --- Event Listeners ---
    
    tratamientoSelect.addEventListener("change", updateDuracionOptions);
    duracionSelect.addEventListener("change", updateHoraFinPersonal);
    horaInput.addEventListener("input", updateHoraFinPersonal);
    fechaInput.addEventListener("change", function() {
        if (fechaInput.value && duracionSelect.value) {
            fetchAndUpdateTimePicker(fechaInput.value);
        }
    });

    // Inicializar al cargar
    if (tratamientoSelect.value) {
        updateDuracionOptions();
    }
    
    // ----------------------------------------------------------------
    // *** LÓGICA DE VALIDACIÓN FINAL AL ENVIAR EL FORMULARIO (SUBMIT) ***
    // ----------------------------------------------------------------
    citaForm.addEventListener("submit", async function(e) {
        e.preventDefault();
        
        const fecha = fechaInput.value;
        const hora = horaInput.value; 
        const tratamiento = tratamientoSelect.value;
        const duracion = duracionSelect.value;
        const horaFinText = horaFinInput.value; // El texto que incluye la validación de rango

        // 1. Validar campos requeridos
        if (!fecha || !hora || !tratamiento || !duracion) {
            showCustomError('Por favor complete todos los campos requeridos (Fecha, Hora, Tratamiento y Duración).');
            return;
        }

        // 2. Validar que la hora de fin calculada no esté fuera del rango (18:00)
        if (horaFinText.includes("(Fuera de horario)")) {
            showCustomError('La duración seleccionada excede el horario laboral (termina después de las 18:00). Por favor, ajuste la hora de inicio o la duración.');
            return;
        }

        // 3. Validar que la fecha no sea en el pasado
        const ahora = new Date();
        // Creamos un objeto Date combinado para comparar, usando la hora de México (o la del servidor/navegador)
        const fechaCita = new Date(`${fecha}T${hora}:00`); 
        if (fechaCita <= ahora) {
            showCustomError('No puedes agendar una cita para una fecha/hora pasada.');
            return;
        }
        
        // 4. Validar disponibilidad real con el servidor (la verificación más importante)
        try {
            const occupiedHours = await fetchHorariosOcupados(fecha, ENDPOINT);
            // Función global de validación
            const isAvailable = isHourAvailable(hora, fecha, occupiedHours, duracion);

            if (!isAvailable.available) {
                // Si falla, muestra la razón específica
                showCustomError(isAvailable.reason || 'La hora seleccionada no está disponible. Por favor elija otra.');
                return;
            }
        } catch (error) {
            console.error('Error al validar disponibilidad en el submit:', error);
            showCustomError('Error de comunicación con el servidor al validar la cita. Intente de nuevo.');
            return;
        }

        // Si todas las validaciones pasan (incluyendo la de la hora de fin calculada
        // y la de la disponibilidad real con AJAX), enviamos el formulario al PHP.
        this.submit();
    });
});