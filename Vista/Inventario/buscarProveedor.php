<?php
include("../Includes/header.php");
?>

<link rel="stylesheet" href="../../css/estilos.css">

<main class="main-content">
  <div class="invmp-card">
    <h2 class="invmp-title">Buscar Proveedor</h2>

    <div class="invmp-header-group">
      <input type="text" id="termino" placeholder="Buscar por nombre o ID">
      <button type="button" id="btnBuscar" class="btn-primary">Buscar</button>
    </div>

    <table class="invmp-table" id="tablaProveedores">
      <thead>
        <tr>
          <th>ID Proveedor</th>
          <th>Nombre</th>
          <th>RUC</th>
          <th>Dirección</th>
          <th>Seleccionar</th>
        </tr>
      </thead>
      <tbody>
        <!-- Resultados -->
      </tbody>
    </table>

    <div class="invmp-actions-bottom">
      <button type="button" class="btn-secondary" onclick="window.history.back()">Volver</button>
    </div>
  </div>
</main>

<script>
document.getElementById('btnBuscar').addEventListener('click', () => {
  const termino = document.getElementById('termino').value.trim();

  fetch(`../../Controlador/proveedorControlador.php?accion=buscar&termino=${termino}`)
    .then(res => res.json())
    .then(data => {
      const tbody = document.querySelector("#tablaProveedores tbody");
      tbody.innerHTML = "";

      if (data.length === 0) {
        tbody.innerHTML = "<tr><td colspan='5'>No se encontraron resultados</td></tr>";
        return;
      }

      data.forEach(p => {
        const fila = `
          <tr>
            <td>${p.ID_PROVEEDOR}</td>
            <td>${p.NOMBRE}</td>
            <td>${p.RUC ?? '-'}</td>
            <td>${p.DIRECCION ?? '-'}</td>
            <td><button class='btn-success' onclick="seleccionarProveedor('${p.ID_PROVEEDOR}', '${p.NOMBRE}')">Seleccionar</button></td>
          </tr>
        `;
        tbody.innerHTML += fila;
      });
    });
});

function seleccionarProveedor(id, nombre) {
  // Guarda el proveedor seleccionado en localStorage para usarlo en ingresoMP
  localStorage.setItem('proveedorSeleccionado', JSON.stringify({ id, nombre }));
  window.location.href = "ingresoMP.php";
}
</script>

<?php include("../Includes/footer.php"); ?>
