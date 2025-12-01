// scripts.js - validaciones y demo sencillo
document.addEventListener('DOMContentLoaded', function () {
  const form = document.getElementById('loginForm');
  const email = document.getElementById('email');
  const password = document.getElementById('password');
  const emailError = document.getElementById('emailError');
  const passError = document.getElementById('passError');
  const demoBtn = document.getElementById('demoBtn');

  function validateEmail(value) {
    // validación simple
    return /\S+@\S+\.\S+/.test(value);
  }
// Simulación de inicio de sesión
if (ok) {
  const usuario = email.value.split('@')[0]; // nombre antes del @
  localStorage.setItem("usuarioActivo", usuario);
  window.location.href = "principal.html";
}

  form.addEventListener('submit', function (e) {
    e.preventDefault();
    let ok = true;
    emailError.textContent = '';
    passError.textContent = '';

    if (!validateEmail(email.value.trim())) {
      emailError.textContent = 'Introduce un correo válido';
      ok = false;
    }
    if (password.value.trim().length < 6) {
      passError.textContent = 'La contraseña debe tener al menos 6 caracteres';
      ok = false;
    }

    if (!ok) return;

    // Simulación de login: en un entregable académico puedes redirigir a otra página local
    // Por ejemplo a dashboard.html (que luego generaremos)
    window.location.href = 'dashboard.html';
  });

  demoBtn.addEventListener('click', function () {
    // Rellenar datos de demo
    email.value = 'demo@empresa.com';
    password.value = 'demopass';
    // opcional: auto enviar
    form.requestSubmit();
  });
});