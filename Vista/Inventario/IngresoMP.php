<?php
session_start();
include("../includes/header.php");
include("../../Config/BD.php");
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cusipata - Ingreso Materia Prima</title>
  <link rel="stylesheet" href="../../css/estilos.css" />
</head>

<body class="index">
  <main class="main-content">
    <div class="invmp-card">
      <h1 class="invmp-title">Ingreso de Materia Prima</h1>

      <!-- PASO 1 -->
      <section class="invmp-step active" id="step-1">
        <div class="invmp-header-group">
          <div class="invmp-comprobante-container">
            <label for="comprobante">Comprobante Empresa:</label><br />
            <input type="text" id="comprobante" placeholder="Ej. C-4589" />
          </div>

          <div class="invmp-fecha-container">
            <label for="fecha">Fecha:</label><br />
            <input
              type="date"
              id="fecha"
              value="<?php echo date('Y-m-d'); ?>"
              readonly
              style="background: #f3f3f3; cursor: not-allowed;"
            />
          </div>
        </div>

        <div class="invmp-section">
          <h2 class="invmp-subtitle">Datos del Proveedor</h2>

          <div class="invmp-search">
            <label for="codigo_proveedor">Código del Proveedor:</label>
            <input type="text" id="codigo_proveedor" />
            <button type="button" class="btn btn-secondary" id="btnBuscarProveedor">Buscar</button>
            <button class="btn btn-secondary">Lista de Proveedores</button>
          </div>

          <div class="invmp-grid-header">
            <span>Código</span><span>Nombre de Empresa</span>
          </div>

          <table class="invmp-table" id="tablaProveedor">
            <tbody></tbody>
          </table>
        </div>

        <div class="invmp-actions-bottom">
          <button class="btn btn-registrar" id="next-1">Siguiente ➜</button>
        </div>
      </section>

      <!-- PASO 2 -->
      <section class="invmp-step" id="step-2">
        <h2 class="invmp-subtitle">Seleccionar Materia Prima</h2>

        <div class="invmp-search">
          <label for="producto_nombre">Nombre del Producto:</label>
          <input type="text" id="producto_nombre" />
          <button class="btn btn-secondary">Buscar</button>
        </div>

        <div class="invmp-grid-header">
          <span>Código</span><span>Producto</span><span>Presentación</span><span>Cantidad</span>
        </div>
        <div class="invmp-placeholder"></div>

        <div class="invmp-section">
          <h3 class="invmp-subtitle">Cantidad a Agregar</h3>
          <div class="invmp-input-inline-right">
            <label for="cantidad_agregar">Cantidad:</label>
            <input type="number" id="cantidad_agregar" />
            <button class="btn btn-secondary">Agregar</button>
          </div>
        </div>

        <div class="invmp-actions-bottom">
          <button class="btn btn-cancelar-link" id="back-2">⬅ Anterior</button>
          <button class="btn btn-registrar" id="next-2">Siguiente ➜</button>
        </div>
      </section>

      <!-- PASO 3 -->
      <section class="invmp-step" id="step-3">
        <h2 class="invmp-subtitle">Resumen de Productos Agregados</h2>
        <div class="invmp-grid-header">
          <span>Código</span><span>Producto</span><span>Cantidad</span>
        </div>

        <div class="invmp-placeholder" style="height:120px;"></div>
        <button class="btn btn-secondary btn-remove">Quitar Producto</button>

        <div class="invmp-actions-bottom">
          <button class="btn btn-cancelar-link" id="back-3">⬅ Anterior</button>
          <button class="btn btn-registrar">Registrar</button>
        </div>
      </section>
    </div>
  </main>

  <script src="../../js/IngresoMP.js"></script>
</body>
</html>
