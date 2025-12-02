const edadInput = document.getElementById('edad');
const telefonoInput = document.getElementById('telefono');
const newPasswordInput = document.getElementById('new_password');
const confirmPasswordInput = document.getElementById('confirm_password');

// Edad validation
edadInput.addEventListener('input', function () {
    if (edadInput.value < 1) {
        edadInput.setCustomValidity('Edad mínima 1 año');
    } else {
        edadInput.setCustomValidity('');
    }
});

// Teléfono validation
telefonoInput.addEventListener('input', function () {
    const pattern = /^\d{10}$/;
    if (!pattern.test(telefonoInput.value)) {
        telefonoInput.setCustomValidity('El teléfono debe contener exactamente 10 dígitos');
    } else {
        telefonoInput.setCustomValidity('');
    }
});

// Password validation
newPasswordInput.addEventListener('input', function () {
    const pattern = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/;
    if (!pattern.test(newPasswordInput.value)) {
        newPasswordInput.setCustomValidity('La contraseña debe de contener mínimo 8 caracteres, 1 número y 1 letra');
    } else {
        newPasswordInput.setCustomValidity('');
    }
});

// Confirm password validation
confirmPasswordInput.addEventListener('input', function () {
    if (confirmPasswordInput.value !== newPasswordInput.value) {
        confirmPasswordInput.setCustomValidity('Las contraseñas no coinciden');
    } else {
        confirmPasswordInput.setCustomValidity('');
    }
});
