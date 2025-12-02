let isPasswordVisible = false;

function togglePassword() {
    const passwordElement = document.getElementById('password');
    const eyeIcon = passwordElement.querySelector('i');

    // Primer nodo de texto (******** o la contraseña)
    const textNode = passwordElement.childNodes[0];

    if (isPasswordVisible) {
        textNode.textContent = '********';
        eyeIcon.classList.remove('fa-eye-slash');
        eyeIcon.classList.add('fa-eye');
        isPasswordVisible = false;
    } else {
        // Mostrar contraseña real (inyectada desde PHP en atributo data-pass)
        textNode.textContent = passwordElement.dataset.pass;
        eyeIcon.classList.remove('fa-eye');
        eyeIcon.classList.add('fa-eye-slash');
        isPasswordVisible = true;
    }
}
