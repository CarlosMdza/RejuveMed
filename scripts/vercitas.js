/**
 * citasUtils.js - Funciones de utilidad para el manejo de citas.
 */

// --- Variables y Configuración ---
const HORARIO_APERTURA = 10;
const HORARIO_CIERRE = 18;


// --- Lógica de Comunicación con el Servidor ---

/**
 * Obtiene los rangos de horas ocupadas para una fecha específica.
 * @param {string} fecha - Fecha en formato 'YYYY-MM-DD'.
 * @param {string} endpoint - El archivo PHP para consultar (e.g., 'verCitas_Paciente.php').
 * @returns {Promise<Array<{start: string, end: string}>>} - Promesa que resuelve a un array de horas ocupadas.
 */
export function fetchHorariosOcupados(fecha, endpoint) {
    return new Promise((resolve, reject) => {
        fetch(`${endpoint}?get_occupied_hours=1&fecha=${fecha}`)
            .then(response => {
                if (!response.ok) {
                    throw new Error(`Error HTTP: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                if (!Array.isArray(data)) {
                    // El servidor debe devolver un array, incluso si está vacío.
                    throw new Error('Formato de datos de horarios inválido');
                }
                resolve(data);
            })
            .catch(error => {
                console.error('Error en fetchHorariosOcupados:', error);
                reject(error);
            });
    });
}

// --- Lógica de Disponibilidad de Horarios ---

/**
 * Verifica si una hora específica está disponible para una duración dada,
 * considerando horarios ocupados y límites de apertura/cierre.
 * * NOTA: Esta función requiere el valor de la duración del tratamiento.
 * * @param {string} hora - Hora de inicio en formato 'HH:MM'.
 * @param {string} fecha - Fecha en formato 'YYYY-MM-DD'.
 * @param {Array<{start: string, end: string}>} occupiedHours - Array de rangos ocupados.
 * @param {number} duracion - Duración del tratamiento en horas (entero).
 * @returns {{available: boolean, reason?: string}}
 */
export function isHourAvailable(hora, fecha, occupiedHours, duracion) {
    duracion = parseInt(duracion, 10) || 0;
    
    // 1. Verificar si la hora de inicio cae dentro de un rango ocupado
    const horaOcupada = occupiedHours.some(range => {
        return hora >= range.start.substring(0, 5) && hora < range.end.substring(0, 5);
    });
    
    if (horaOcupada) {
        return { available: false, reason: "Horario ocupado" };
    }
    
    if (!fecha || !duracion) return { available: true };
    
    const horaInicio = new Date(`${fecha}T${hora}:00`);
    const horaFin = new Date(horaInicio);
    horaFin.setHours(horaFin.getHours() + duracion);
    
    // 2. Validar horario de cierre (18:00)
    const hora18 = new Date(`${fecha}T${HORARIO_CIERRE}:00:00`);
    if (horaFin > hora18) {
        return { available: false, reason: `Excede horario de cierre (${HORARIO_CIERRE}:00)` };
    }
    
    // 3. Validar citas largas después de las 17:00 (solo si la cita es >= 2 horas)
    const hora17 = new Date(`${fecha}T${HORARIO_CIERRE - 1}:00:00`); // 17:00
    if (horaInicio >= hora17 && duracion > 1) {
        return { available: false, reason: `Solo 1 hora después de las ${HORARIO_CIERRE - 1}:00` };
    }
    
    return { available: true };
}


// --- Lógica de Interfaz y Cálculo ---

/**
 * Calcula y actualiza la hora de fin del tratamiento en un campo de texto.
 * También aplica un estilo de error si excede el límite de las 18:00.
 * * @param {HTMLSelectElement|HTMLInputElement} horaInicioInput - Input/Select de la hora de inicio.
 * @param {HTMLInputElement} fechaInput - Input de la fecha.
 * @param {number} duracion - Duración del tratamiento en horas (entero).
 * @param {HTMLInputElement} horaFinInput - Input donde se muestra la hora de fin.
 */
export function updateHoraFin(horaInicioInput, fechaInput, duracion, horaFinInput) {
    const horaInicio = horaInicioInput.value;
    const fecha = fechaInput.value;
    duracion = parseInt(duracion, 10) || 0;

    if (duracion && horaInicio && fecha) {
        const horaFin = new Date(`${fecha}T${horaInicio}:00`);
        horaFin.setHours(horaFin.getHours() + duracion);

        const horaFinStr = `${horaFin.getHours().toString().padStart(2, '0')}:${horaFin.getMinutes().toString().padStart(2, '0')}`;
        
        // Comprobar si se excede el horario de cierre
        const hora18 = new Date(`${fecha}T${HORARIO_CIERRE}:00:00`);
        if (horaFin > hora18) {
            horaFinInput.value = `${horaFinStr} (Fuera de horario)`;
            horaFinInput.style.color = 'red';
        } else {
            horaFinInput.value = horaFinStr;
            horaFinInput.style.color = '';
        }
    } else {
        horaFinInput.value = "";
        horaFinInput.style.color = '';
    }
}

/**
 * Llena o actualiza un <select> de horas con opciones disponibles/deshabilitadas.
 * * @param {HTMLSelectElement} horaSelect - El elemento <select> a actualizar.
 * @param {HTMLInputElement} fechaInput - El elemento <input> de la fecha.
 * @param {Array<{start: string, end: string}>} occupiedHours - Horas ocupadas.
 * @param {number} duracion - Duración del tratamiento en horas.
 * @param {string} [selectedValue=null] - Valor de hora que debe quedar seleccionado si es válido.
 */
export function updateTimePicker(horaSelect, fechaInput, occupiedHours, duracion, selectedValue = null) {
    horaSelect.innerHTML = '<option value="">Seleccione una hora</option>';
    const fecha = fechaInput.value;

    for (let h = HORARIO_APERTURA; h < HORARIO_CIERRE; h++) {
        const hora = h.toString().padStart(2, '0') + ':00';
        const option = document.createElement('option');
        option.value = hora;
        option.textContent = hora;
        
        const isAvailableCheck = isHourAvailable(hora, fecha, occupiedHours, duracion);
        
        if (!isAvailableCheck.available) {
            option.disabled = true;
            option.classList.add('disabled-option');
            option.title = isAvailableCheck.reason;
        }
        
        if (selectedValue && hora === selectedValue && !option.disabled) {
            option.selected = true;
        }
        
        horaSelect.appendChild(option);
    }
    
    // Asegurar que la hora de inicio seleccionada se actualice
    horaSelect.dispatchEvent(new Event('change'));
}

/**
 * Muestra un mensaje de error en la interfaz (asumiendo que se usa un componente de error en el modal/página).
 * Si no encuentra el elemento, usa alert.
 * * @param {string} message - Mensaje de error a mostrar.
 */
export function showCustomError(message) {
    // Implementación para verCitas_Paciente (uso de modalError)
    const modalErrorDiv = document.getElementById('modalError');
    const modalErrorText = document.getElementById('modalErrorText');

    if (modalErrorDiv && modalErrorText) {
        modalErrorText.textContent = message;
        modalErrorDiv.style.display = 'flex';
        modalErrorDiv.scrollIntoView({ behavior: 'smooth', block: 'center' });
        setTimeout(() => { modalErrorDiv.style.display = 'none'; }, 5000);
        return;
    }
    
    // Implementación para verCitasPacientes_Personal (uso de SweetAlert/Swal)
    if (typeof Swal !== 'undefined' && Swal.fire) {
         Swal.fire({
            icon: 'error',
            title: 'Error de Cita',
            text: message
        });
        return;
    }
    
    // Fallback
    console.error('Error:', message);
    alert(message);
}