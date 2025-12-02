// Importar funciones comunes (si usas módulos ES6)
// Si no usas módulos, asegúrate de que citasUtils.js se cargue primero.
// import * as CitasUtils from './citasUtils.js'; 
// Usaremos el estilo sin módulos para simplicidad de inclusión en PHP.

document.addEventListener('DOMContentLoaded', function() {
    // Referencias a elementos comunes y del modal
    const modal = document.getElementById('editarCitaModal');
    const closeBtns = document.querySelectorAll('.close-modal, .close-modal-btn');
    const editButtons = document.querySelectorAll('.editar-cita-btn');
    
    const form = document.getElementById('editarCitaForm');
    const fechaInput = document.getElementById('modalFecha');
    const horaSelect = document.getElementById('modalHora');
    const duracionInput = document.getElementById('modalDuracion'); // Hidden input
    const duracionDisplay = document.getElementById('modalDuracionDisplay');
    const fechaFinInput = document.getElementById('modalFechaFin');
    
    const ENDPOINT = 'verCitas_Paciente.php'; // PHP que maneja la lógica del servidor

    // Función específica para cargar horas disponibles del modal
    async function loadAvailableHours(fecha, horaSeleccionada = null) {
        try {
            horaSelect.disabled = true;
            horaSelect.innerHTML = '<option value="">Cargando horarios...</option>';
            
            const duracion = duracionInput.value;
            const occupiedHours = await fetchHorariosOcupados(fecha, ENDPOINT);
            
            // Usar la función global para llenar el selector
            updateTimePicker(horaSelect, fechaInput, occupiedHours, duracion, horaSeleccionada);
            
            horaSelect.disabled = false;
        } catch (error) {
            console.error('Error en loadAvailableHours:', error);
            horaSelect.innerHTML = '<option value="">Error al cargar horarios</option>';
            showCustomError('No se pudieron cargar los horarios. Intente de nuevo.');
        }
    }
    
    // Función de actualización de hora de fin (usa la función global)
    function updateHoraFinModal() {
        const duracion = duracionInput.value;
        updateHoraFin(horaSelect, fechaInput, duracion, fechaFinInput);
    }

    // --- Event Listeners ---
    
    // 1. Abrir modal
    editButtons.forEach(btn => {
        btn.addEventListener('click', function() {
            const citaId = this.getAttribute('data-id');
            const fecha = this.getAttribute('data-fecha');
            const hora = this.getAttribute('data-hora');
            const duracion = this.getAttribute('data-duracion');
            
            document.getElementById('modalCitaId').value = citaId;
            fechaInput.value = fecha;
            duracionInput.value = duracion;
            duracionDisplay.textContent = duracion + ' hora' + (duracion > 1 ? 's' : '');
            
            loadAvailableHours(fecha, hora);
            modal.style.display = 'block';
        });
    });
    
    // 2. Cerrar modal (simplificado)
    closeBtns.forEach(btn => btn.addEventListener('click', () => modal.style.display = 'none'));
    window.addEventListener('click', (event) => {
        if (event.target == modal) modal.style.display = 'none';
    });
    
    // 3. Cambios de inputs
    fechaInput.addEventListener('change', function() {
        const fecha = this.value;
        if (!fecha) return;
        loadAvailableHours(fecha);
    });
    
    horaSelect.addEventListener('change', updateHoraFinModal);
    
    // 4. Validación del formulario
    form.addEventListener('submit', function(e) {
        e.preventDefault();
        
        if (!validateAppointmentForm(fechaInput, horaSelect, duracionInput.value, fechaFinInput)) {
            return;
        }
        
        this.submit();
    });

    // Función de validación específica del paciente (Antigüedad y Requeridos)
    function validateAppointmentForm(fechaInput, horaSelect, duracion, fechaFinInput) {
        // ... (Tu lógica de validación de campos requeridos y past/disabled time)
        
        // Validar que no sea en el pasado
        const ahora = new Date();
        const fechaCita = new Date(`${fechaInput.value}T${horaSelect.value}:00`);
        if (fechaCita <= ahora) {
            showCustomError('No puedes reagendar una cita para una fecha/hora pasada');
            return false;
        }
        
        // Validar anticipación mínima de 1 día completo
        const hoy = new Date();
        hoy.setHours(0, 0, 0, 0);
        const fechaCitaDia = new Date(fechaInput.value);
        const diferenciaDias = Math.floor((fechaCitaDia - hoy) / (1000 * 60 * 60 * 24));
        
        if (diferenciaDias < 1) {
            const minAvailableDate = new Date(hoy);
            minAvailableDate.setDate(hoy.getDate() + 1);
            showCustomError(`Debes reagendar con al menos 1 día completo de anticipación. La primera fecha disponible es ${minAvailableDate.toLocaleDateString()}`);
            return false;
        }
        
        // Validar campos requeridos
        if (!horaSelect.value || !duracion) {
            showCustomError('Por favor complete todos los campos requeridos.');
            return false;
        }
        
        // Validar si la hora seleccionada está ocupada
        if (horaSelect.options[horaSelect.selectedIndex].disabled) {
            showCustomError(horaSelect.options[horaSelect.selectedIndex].title || 'La hora seleccionada no está disponible. Por favor elija otra.');
            return false;
        }
        
        // Validar que no se pase de las 18:00 horas (revisando el valor del input de fin)
        if (fechaFinInput.value.includes("(Fuera de horario)")) {
            showCustomError('El tratamiento debe terminar a las 18:00 como máximo. Por favor, elija una hora más temprana.');
            return false;
        }
        
        return true;
    }
});