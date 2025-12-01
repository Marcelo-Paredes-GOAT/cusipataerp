<?php
session_start();
include("../Includes/header.php");
include("../../Config/BD.php");

// Generar código automático
$query = $conn->query("SELECT MAX(comprobanteEmpresa) AS ultimo FROM movimiento_mp");
$row = $query->fetch_assoc();
$ultimo = $row["ultimo"] ?? 0;
$codigo = "MOVIMP" . str_pad($ultimo + 1, 5, "0", STR_PAD_LEFT);
?>

<link rel="stylesheet" href="../../css/estilos.css">

<main class="main-content">
  <div class="invmp-card">
    <h2 class="invmp-title">Ingreso de Materia Prima</h2>

    <!-- ====================== PASO 1 ====================== -->
    <section class="invmp-step" id="step1">
      <h3 class="invmp-subtitle">Paso 1: Datos del Proveedor</h3>
      <form id="formIngresoMP">
        <div class="invmp-grid-header">
          <div>
            <label>Código Movimiento:</label>
            <input type="text" id="comprobante" name="comprobante" value="<?= $codigo ?>" readonly>
          </div>
          <div>
            <label>Fecha:</label>
            <input type="date" id="fecha" name="fecha" readonly>
          </div>
        </div>

        <div class="invmp-header-group">
          <label>Proveedor:</label>
          <input type="text" id="proveedor" name="proveedor" placeholder="Nombre del proveedor" readonly required>
          <button type="button" class="btn-primary" onclick="window.location.href='buscarProveedor.php'">Buscar</button>
          <button type="button" class="btn-success">Agregar Proveedor</button>
        </div>

        <table class="invmp-table hidden" id="tablaProveedores">
          <thead>
            <tr>
              <th>ID</th>
              <th>Nombre</th>
              <th>Seleccionar</th>
            </tr>
          </thead>
          <tbody></tbody>
        </table>

        <div class="invmp-actions-bottom">
          <button type="button" id="next1" class="btn-primary">Siguiente</button>
        </div>
      </form>
    </section>

    <!-- ====================== PASO 2 ====================== -->
    <section class="invmp-step hidden" id="step2">
      <h3 class="invmp-subtitle">Paso 2: Productos</h3>

      <div class="invmp-header-group">
        <label>Producto:</label>
        <input type="text" id="producto" placeholder="Nombre del producto">

        <label>Cantidad:</label>
        <input type="number" id="cantidad" placeholder="Cantidad" min="1">
        <button type="button" id="agregarProducto" class="btn-primary">Agregar</button>
      </div>

      <table class="invmp-table" id="tablaProductos">
        <thead>
          <tr>
            <th>Producto</th>
            <th>Cantidad</th>
            <th>Acción</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>

      <div class="invmp-actions-bottom">
        <button type="button" id="prev2" class="btn-secondary">Anterior</button>
        <button type="button" id="next2" class="btn-primary">Siguiente</button>
      </div>
    </section>

    <!-- ====================== PASO 3 ====================== -->
    <section class="invmp-step hidden" id="step3">
      <h3 class="invmp-subtitle">Paso 3: Resumen</h3>

      <table class="invmp-table" id="tablaResumen">
        <thead>
          <tr>
            <th>Producto</th>
            <th>Cantidad</th>
          </tr>
        </thead>
        <tbody></tbody>
      </table>

      <div class="invmp-actions-bottom">
        <button type="button" id="prev3" class="btn-secondary">Anterior</button>
        <button type="submit" id="btnGuardar" class="btn-success">Guardar Ingreso</button>
      </div>
    </section>

  </div>
</main>

<script>
document.addEventListener("DOMContentLoaded", () => {
  // Fecha automática (actual)
  const hoy = new Date().toISOString().split('T')[0];
  document.getElementById('fecha').value = hoy;

  // Recuperar proveedor desde localStorage si viene de buscarProveedor.php
  const prov = localStorage.getItem('proveedorSeleccionado');
  if (prov) {
    const { nombre } = JSON.parse(prov);
    document.getElementById('proveedor').value = nombre;
    localStorage.removeItem('proveedorSeleccionado');
  }

  // Wizard simple (sin necesidad de JS externo aún)
  const steps = document.querySelectorAll('.invmp-step');
  let actual = 0;

  function mostrarPaso(i) {
    steps.forEach((s, idx) => s.classList.toggle('hidden', idx !== i));
  }

  document.getElementById('next1').onclick = () => mostrarPaso(1);
  document.getElementById('prev2').onclick = () => mostrarPaso(0);
  document.getElementById('next2').onclick = () => mostrarPaso(2);
  document.getElementById('prev3').onclick = () => mostrarPaso(1);

  mostrarPaso(actual);
});
</script>

<?php include("../Includes/footer.php"); ?>
