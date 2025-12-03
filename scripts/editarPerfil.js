// ---------- MOSTRAR / OCULTAR CONTRASEÑA ----------
let isPasswordVisible = false;

function togglePassword() {
    const input = document.getElementById('password');
    const eyeIcon = document.querySelector('.boton-alternar-contrasena i');

    if (isPasswordVisible) {
        input.type = "password";
        eyeIcon.classList.remove("fa-eye-slash");
        eyeIcon.classList.add("fa-eye");
        isPasswordVisible = false;
    } else {
        input.type = "text";
        eyeIcon.classList.remove("fa-eye");
        eyeIcon.classList.add("fa-eye-slash");
        isPasswordVisible = true;
    }
}


// ---------- VALIDACIÓN DE CONTRASEÑA ----------
const passwordInput = document.getElementById('password');

passwordInput.addEventListener('input', function () {
    const pattern = /^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{8,}$/;

    if (!pattern.test(passwordInput.value)) {
        passwordInput.setCustomValidity(
            "La contraseña debe de contener por lo menos 8 caracteres, 1 número y 1 letra"
        );
    } else {
        passwordInput.setCustomValidity("");
    }
});


// ---------- VALIDACIÓN DE TELÉFONO ----------
const phoneInput = document.getElementById('telefono');

phoneInput.addEventListener('input', function () {
    const pattern = /^\d{10}$/;

    if (!pattern.test(phoneInput.value)) {
        phoneInput.setCustomValidity("El teléfono debe contener exactamente 10 dígitos");
    } else {
        phoneInput.setCustomValidity("");
    }
});
