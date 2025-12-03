// Auto-enfocar el campo de búsqueda al cargar la página
document.addEventListener('DOMContentLoaded', () => {
    const searchInput = document.querySelector('.barra-busqueda input');
    if (searchInput) {
        searchInput.focus();
    }

    // Validación del formulario de nueva cita
    const form = document.querySelector('.informacion-paciente form');
    if (form) {
        form.addEventListener('submit', function (e) {
            if (!this.checkValidity()) {
                e.preventDefault();
                alert('Por favor complete todos los campos requeridos');
            }
        });
    }
});
