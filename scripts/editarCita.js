// JS unificado para editar/agendar citas

document.addEventListener("DOMContentLoaded", function () {

    const form = document.querySelector("form");
    const tratamientoSelect = document.getElementById("tratamiento");
    const horaInput = document.getElementById("hora");
    const fechaInput = document.getElementById("fecha");
    const duracionInput = document.getElementById("duracion");
    const fechaFinInput = document.getElementById("fechaFin");
    const horaSelect = document.getElementById("hora");

    // --- Inicialización Autocomplete (solo si hay pacientesData) ---
    if (window.pacientesData) {
        const pacienteData = window.pacientesData.map(p => ({
            label: p.nombre_completo,
            value: p.nombre_completo,
            id: p.id
        }));

        $("#paciente").autocomplete({
            source: pacienteData,
            minLength: 2,
            select: function(event, ui) {
                $("#IDpaciente").val(ui.item.id);
                $("#paciente").val(ui.item.label);
                return false;
            },
            focus: function(event, ui) {
                $("#paciente").val(ui.item.label);
                return false;
            }
        }).autocomplete("instance")._renderItem = function(ul, item) {
            return $("<li>").append("<div>" + item.label + "</div>").appendTo(ul);
        };
    }

    // --- Actualizar duración y hora de fin ---
    function updateFields() {
        const selectedOption = tratamientoSelect.options[tratamientoSelect.selectedIndex];
        const duracion = selectedOption?.getAttribute("data-duracion");
        const horaInicio = horaInput.value;
        const fechaInicio = fechaInput.value;

        duracionInput.value = duracion ? `${duracion} hora${duracion > 1 ? 's' : ''}` : "";

        if (duracion && horaInicio && fechaInicio) {
            const fechaFin = new Date(`${fechaInicio}T${horaInicio}`);
            fechaFin.setHours(fechaFin.getHours() + parseInt(duracion, 10));
            fechaFinInput.value = `${fechaFin.getHours().toString().padStart(2,'0')}:${fechaFin.getMinutes().toString().padStart(2,'0')}`;
            // Resaltar si excede horario
            if (fechaFin.getHours() > 18 || (fechaFin.getHours() === 18 && fechaFin.getMinutes() > 0)) {
                fechaFinInput.value += " (Fuera de horario)";
                fechaFinInput.style.color = 'red';
            } else {
                fechaFinInput.style.color = '';
            }
        } else {
            fechaFinInput.value = "";
            fechaFinInput.style.color = '';
        }
    }

    tratamientoSelect.addEventListener("change", updateFields);
    horaInput.addEventListener("input", updateFields);
    fechaInput.addEventListener("input", updateFields);

    // --- Actualizar horarios ocupados (si existe citaId) ---
    function updateTimePicker(occupiedHours) {
        const options = horaSelect.querySelectorAll("option");
        const duracion = parseInt(tratamientoSelect.options[tratamientoSelect.selectedIndex]?.getAttribute("data-duracion") || 0);
        const fecha = fechaInput.value;

        options.forEach(option => {
            if (option.value !== "") {
                option.disabled = false;
                option.style.color = '';
                option.title = '';
            }
        });

        occupiedHours.forEach(range => {
            const start = range.start.substring(0,5);
            const end = range.end.substring(0,5);
            options.forEach(option => {
                if (option.value && option.value >= start && option.value < end) {
                    option.disabled = true;
                    option.style.color = '#999';
                    option.title = "Horario ocupado";
                }
            });
        });

        options.forEach(option => {
            if (option.value && !option.disabled && fecha && duracion) {
                const horaInicio = new Date(`${fecha}T${option.value}:00`);
                const horaFin = new Date(horaInicio);
                horaFin.setHours(horaFin.getHours() + duracion);

                if (horaFin > new Date(`${fecha}T18:00:00`)) {
                    option.disabled = true;
                    option.style.color = '#999';
                    option.title = "Esta cita excedería el horario de cierre (18:00)";
                }

                if (horaInicio >= new Date(`${fecha}T17:00:00`) && duracion > 1) {
                    option.disabled = true;
                    option.style.color = '#999';
                    option.title = "Solo se permiten citas de 1 hora después de las 17:00";
                }
            }
        });
    }

    // --- Cargar horarios ocupados al cambiar fecha ---
    fechaInput.addEventListener("change", function() {
        if (!this.value) return;
        const idParam = window.citaId ? `&id=${window.citaId}` : '';
        fetch(`editar_cita.php?get_occupied_hours=1&fecha=${this.value}${idParam}`)
            .then(r => r.json())
            .then(updateTimePicker);
    });

    // --- Validaciones al enviar ---
    form.addEventListener("submit", function(e) {
        const fecha = fechaInput.value;
        const hora = horaInput.value;
        const fechaCita = new Date(fecha + 'T' + hora);
        const ahora = new Date();

        // Validar fecha futura
        if (fechaCita < ahora) {
            if (!confirm('La fecha y hora de la cita son en el pasado. ¿Desea continuar?')) {
                e.preventDefault();
                return;
            }
        }

        // Validar hora fin
        if (fechaFinInput.value.includes("(Fuera de horario)")) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Horario no válido',
                text: 'El tratamiento debe terminar a las 18:00 como máximo.',
                confirmButtonColor: '#3085d6'
            });
            return;
        }

        // Validar hora ocupada
        if (horaSelect.options[horaSelect.selectedIndex].disabled) {
            e.preventDefault();
            Swal.fire({
                icon: 'error',
                title: 'Horario no disponible',
                text: horaSelect.options[horaSelect.selectedIndex].title || 'La hora seleccionada no está disponible',
                confirmButtonColor: '#3085d6'
            });
        }
    });

    // Inicializar campos al cargar
    updateFields();
    if (fechaInput.value && window.citaId) {
        fechaInput.dispatchEvent(new Event('change'));
    }
});
