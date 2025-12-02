    // Mostrar/ocultar overlay de citas
        document.getElementById('verCitasHoyBtn').addEventListener('click', function() {
        document.getElementById('citasOverlay').style.display = 'flex';
        // Ocultar el badge cuando se abre el overlay
        var badge = document.getElementById('citasBadge');
        if(badge) {
            badge.style.display = 'none';
        }
    });

    document.getElementById('closeCitasOverlay').addEventListener('click', function() {
        document.getElementById('citasOverlay').style.display = 'none';
    });

    document.getElementById('citasOverlay').addEventListener('click', function(e) {
        if(e.target === this) {
            this.style.display = 'none';
        }
        });