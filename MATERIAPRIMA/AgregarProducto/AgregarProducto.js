// script.js
document.querySelector('.product-form').addEventListener('submit', (e) => {
  e.preventDefault();

  const producto = {
    codigo: document.getElementById('codigo').value,
    nombre: document.getElementById('nombre').value,
    cantidad: document.getElementById('cantidad').value,
    presentacion: document.getElementById('presentacion').value,
    proveedor: document.getElementById('proveedor').value
  };

  console.log("Producto registrado:", producto);
  alert("Producto registrado correctamente.");
  e.target.reset();
});
