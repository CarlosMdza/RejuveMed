/**
 * formValidation.js - Lógica de validación unificada para formularios de registro.
 */

// --- Lógica de Validación Genérica ---

/**
 * Aplica la validación de formato de contraseña.
 * Mínimo 8 caracteres, al menos 1 letra y 1 número.
 * @param {HTMLInputElement} passwordInput
 * @param {HTMLInputElement} confirmPasswordInput (Opcional, si existe)
 */
function setupPasswordValidation(passwordInput, confirmPasswordInput = null) {
    // Regex: ^        (inicio de la cadena)
    // (?=.*[A-Za-z]) (debe contener al menos una letra)
    // (?=.*\d)       (debe contener al menos un dígito)
    // [A-Za-z\d]{8,} (longitud mínima de 8 caracteres, solo alfanuméricos)
    // $              (fin de la cadena)
    const pattern = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/;
    
    passwordInput.addEventListener('input', function () {
        if (!pattern.test(this.value)) {
            this.setCustomValidity('Mínimo 8 caracteres, debe contener al menos 1 letra y 1 número');
        } else {
            this.setCustomValidity('');
        }
        // Si hay confirmación, revalidarla inmediatamente
        if (confirmPasswordInput) {
            confirmPasswordInput.dispatchEvent(new Event('input'));
        }
    });
}

/**
 * Aplica la validación de coincidencia de contraseñas.
 * @param {HTMLInputElement} passwordInput
 * @param {HTMLInputElement} confirmPasswordInput
 */
function setupConfirmPasswordValidation(passwordInput, confirmPasswordInput) {
    confirmPasswordInput.addEventListener('input', function () {
        if (this.value !== passwordInput.value) {
            this.setCustomValidity('Las contraseñas no coinciden');
        } else {
            this.setCustomValidity('');
        }
    });
}

/**
 * Aplica la validación de formato de teléfono (exactamente 10 dígitos).
 * @param {HTMLInputElement} phoneInput
 */
function setupPhoneValidation(phoneInput) {
    const pattern = /^\d{10}$/; // Exactamente 10 dígitos
    
    phoneInput.addEventListener('input', function () {
        if (!pattern.test(this.value)) {
            this.setCustomValidity('El teléfono debe contener exactamente 10 dígitos');
        } else {
            this.setCustomValidity('');
        }
    });
}

// --- Lógica Específica del Paciente ---

/**
 * Aplica la validación de edad mínima (18 años).
 * @param {HTMLInputElement} edadInput
 */
function setupAgeValidation(edadInput) {
    edadInput.addEventListener('input', function () {
        // Asegurarse de que el valor sea un número
        const edad = parseInt(this.value, 10); 
        
        if (edadInput.value === '' || isNaN(edad) || edad < 18) {
            this.setCustomValidity('Edad mínima requerida: 18 años');
        } else {
            this.setCustomValidity('');
        }
    });
    // Forzar validación al cargar si el campo ya tiene valor (útil para errores de servidor)
    edadInput.dispatchEvent(new Event('input')); 
}


// --- Inicialización para CADA FORMULARIO ---

/**
 * Función de inicialización principal.
 */
function initializeFormValidation() {
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    const telefonoInput = document.getElementById('telefono');
    const edadInput = document.getElementById('edad'); // Este puede no existir en el DOM

    // 1. Validaciones Comunes (Siempre deben existir)
    if (passwordInput && confirmPasswordInput && telefonoInput) {
        setupPasswordValidation(passwordInput, confirmPasswordInput);
        setupConfirmPasswordValidation(passwordInput, confirmPasswordInput);
        setupPhoneValidation(telefonoInput);
    }

    // 2. Validaciones Específicas del Paciente
    // Solo se ejecutan si el campo 'edad' existe en el formulario actual
    if (edadInput) {
        setupAgeValidation(edadInput);
    }
}

document.addEventListener("DOMContentLoaded", initializeFormValidation);