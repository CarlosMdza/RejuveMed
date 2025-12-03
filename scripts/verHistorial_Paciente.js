// Efecto de carga futurista
        document.addEventListener('DOMContentLoaded', () => {
            const items = document.querySelectorAll('.elemento-historial');
            items.forEach((item, index) => {
                setTimeout(() => {
                    item.style.opacity = '1';
                    item.style.transform = 'translateY(0)';
                }, index * 100);
            });
            
            // Efecto para el textarea
            const textarea = document.getElementById('detalles');
            if (textarea) {
                textarea.addEventListener('focus', function() {
                    this.style.boxShadow = '0 0 0 3px rgba(26, 55, 181, 0.2)';
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.95)';
                });
                
                textarea.addEventListener('blur', function() {
                    this.style.boxShadow = 'none';
                    this.style.backgroundColor = 'rgba(255, 255, 255, 0.7)';
                });
            }
            
            // Control de edición del historial
            const editButton = document.getElementById('editButton');
            const cancelEdit = document.getElementById('cancelEdit');
            const viewMode = document.getElementById('viewMode');
            const editMode = document.getElementById('editMode');
            
            if (editButton && cancelEdit && viewMode && editMode) {
                editButton.addEventListener('click', function() {
                    viewMode.classList.remove('view-mode');
                    viewMode.classList.add('edit-mode');
                    editMode.classList.remove('edit-mode');
                    editMode.classList.add('view-mode');
                });
                
                cancelEdit.addEventListener('click', function() {
                    editMode.classList.remove('view-mode');
                    editMode.classList.add('edit-mode');
                    viewMode.classList.remove('edit-mode');
                    viewMode.classList.add('view-mode');
                });
            }
        });