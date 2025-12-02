// Importar funciones comunes (si usas módulos ES6)
// Si no usas módulos, asegúrate de que citasUtils.js se cargue primero.

document.addEventListener("DOMContentLoaded", function () {
    // 1. Obtener la referencia al formulario PRIMERO
    const form = document.getElementById("citaForm");

    // **COMPROBACIÓN CRÍTICA:**
    // Si el formulario no existe (porque no hay paciente seleccionado en PHP), salimos del script.
    if (!form) {
        return; 
    }
    
    // Si el formulario existe, cargamos el resto de las referencias DOM.
    const tratamientoSelect = document.getElementById("IDtratamiento");
    const duracionDisplay = document.getElementById("duracion-display"); // El display en el personal
    const duracionInput = document.getElementById("duracion"); // El input hidden/final
    const horaSelect = document.getElementById("hora");
    const horaFinInput = document.getElementById("horaFin");
    const fechaInput = document.getElementById("fecha");
    
    const ENDPOINT = 'verCitasPacientes_Personal.php'; // PHP que maneja la lógica del servidor

    // NOTA: Estas funciones (fetchHorariosOcupados, updateTimePicker, updateHoraFin, showCustomError)
    // deben estar definidas en un archivo externo (ej. verCitas.js) y cargadas antes de este script.

    // 1. Actualiza la duración fija del tratamiento y recarga horarios
    async function updateDuracion() {
        const selectedOption = tratamientoSelect.options[tratamientoSelect.selectedIndex];
        const duracion = selectedOption.getAttribute("data-duracion");

        if (duracion) {
            duracionDisplay.textContent = `${duracion} hora${duracion > 1 ? 's' : ''}`;
            duracionInput.value = duracion;
            
            // Recargar horarios si hay fecha
            if (fechaInput.value) {
                // Se asume que fetchAndUpdateTimePicker es global
                await fetchAndUpdateTimePicker(fechaInput.value, horaSelect.value); 
            } else {
                updateHoraFinPersonal(); // Solo actualiza el fin con los nuevos datos
            }
        } else {
            duracionDisplay.textContent = "Seleccione un tratamiento";
            duracionInput.value = "";
            horaFinInput.value = "";
        }
    }
    
    // 2. Función para actualizar la hora de fin (usa la función global)
    function updateHoraFinPersonal() {
        const duracion = duracionInput.value;
        // Se asume que updateHoraFin es global
        updateHoraFin(horaSelect, fechaInput, duracion, horaFinInput); 
    }

    // 3. Cargar horarios y actualizar el selector (usa funciones globales)
    async function fetchAndUpdateTimePicker(fecha, selectedValue = null) {
        try {
            horaSelect.disabled = true;
            horaSelect.innerHTML = '<option value="">Cargando horarios...</option>';
            const duracion = duracionInput.value;
            
            // Se asume que fetchHorariosOcupados es global
            const occupiedHours = await fetchHorariosOcupados(fecha, ENDPOINT);
            
            // Se asume que updateTimePicker es global
            updateTimePicker(horaSelect, fechaInput, occupiedHours, duracion, selectedValue);
            
        } catch (error) {
            console.error('Error en fetchAndUpdateTimePicker:', error);
            horaSelect.innerHTML = '<option value="">Error al cargar horarios</option>';
            // Se asume que showCustomError es global
            showCustomError('Error al cargar horarios disponibles.'); 
        } finally {
            horaSelect.disabled = false;
        }
    }

    // --- Event Listeners ---
    
    tratamientoSelect.addEventListener("change", updateDuracion);
    horaSelect.addEventListener("change", updateHoraFinPersonal);
    
    fechaInput.addEventListener("change", function() {
        const fecha = this.value;
        // Solo procede si hay fecha y duración seleccionadas
        if (!fecha || !duracionInput.value) {
            updateHoraFinPersonal(); // Actualiza el fin, aunque no recargue horarios
            return;
        }
        fetchAndUpdateTimePicker(fecha, horaSelect.value);
    });

    // Validación del formulario (usa la función global de error si aplica Swal)
    form.addEventListener("submit", function(e) {
        const fecha = fechaInput.value;
        const hora = horaSelect.value;
        const tratamiento = tratamientoSelect.value;
        const duracion = duracionInput.value;
        const horaFin = horaFinInput.value;
        
        // 1. Validar campos requeridos
        if (!fecha || !hora || !tratamiento || !duracion) {
            e.preventDefault();
            // Se asume que showCustomError es global
            showCustomError('Por favor complete todos los campos requeridos.');
            return;
        }
        
        // 2. Validar si la hora seleccionada está ocupada (usando el atributo del <option>)
        const horaOption = horaSelect.options[horaSelect.selectedIndex];
        if (horaOption.disabled) {
            e.preventDefault();
            showCustomError(horaOption.title || 'La hora seleccionada no está disponible. Por favor elija otra.');
            return;
        }
        
        // 3. Validar que no se pase de las 18:00 horas
        if (horaFin.includes("(Fuera de horario)")) {
            e.preventDefault();
            showCustomError('El tratamiento debe terminar a las 18:00 como máximo. Por favor, elija una hora más temprana.');
            return;
        }
        
        // 4. Validar hora dentro del rango permitido (10:00 a 17:00 para inicio)
        if (hora < "10:00" || hora > "17:00") {
             e.preventDefault();
             showCustomError('La hora de inicio debe estar entre las 10:00 AM y las 5:00 PM.');
             return;
        }
        
        // Si todas las validaciones pasan, el formulario se envía al PHP
    });

    // Inicializar duración si hay valores al cargar la página
    if (tratamientoSelect.value) {
        updateDuracion();
    }
});