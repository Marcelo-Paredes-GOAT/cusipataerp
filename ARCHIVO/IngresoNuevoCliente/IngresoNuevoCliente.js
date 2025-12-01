document.querySelector(".register-form").addEventListener("submit", e => {
  e.preventDefault();
  alert("Cliente registrado correctamente ✅");
});

document.querySelector(".cancelar").addEventListener("click", () => {
  if (confirm("¿Deseas cancelar el registro?")) {
    document.querySelector(".register-form").reset();
  }
});