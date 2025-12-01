document.addEventListener("DOMContentLoaded", () => {
  const btnBuscar = document.getElementById("btnBuscarProveedor");
  const inputBuscar = document.getElementById("buscarProveedorInput");
  const contenedorTabla = document.getElementById("tablaProveedoresContainer");

  btnBuscar.addEventListener("click", () => {
    const termino = inputBuscar.value.trim();

    fetch("/ErpCusipata/PagWeb/Vista/Inventario/buscarProveedor.php", {
      method: "POST",
      headers: { "Content-Type": "application/x-www-form-urlencoded" },
      body: "termino=" + encodeURIComponent(termino)
    })
    .then(res => res.text())
    .then(data => {
      contenedorTabla.innerHTML = data;
      agregarEventosSeleccion();
    });
  });

  function agregarEventosSeleccion() {
    document.querySelectorAll(".seleccionar-proveedor").forEach(btn => {
      btn.addEventListener("click", () => {
        const id = btn.dataset.id;
        const nombre = btn.dataset.nombre;
        alert(`Proveedor seleccionado: ${nombre} (ID: ${id})`);
        // Aquí luego llenaremos el campo oculto del formulario
      });
    });
  }
});
