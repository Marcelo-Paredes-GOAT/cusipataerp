<?php
// Asegurarnos de que no haya error si session no ha iniciado
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Obtenemos el cargo (si no existe, lo dejamos vacío)
$cargo = $_SESSION['cargo'] ?? '';

// FUNCIONES DE AYUDA PARA PERMISOS
// Admin: Todo
// Almacenero: Solo Inventario completo
// Vendedor: Solo Salida PT y Ventas
// Contador: Solo Reportes

$esAdmin = ($cargo === 'Gerente' || $cargo === 'Administrador' || $cargo === 'Supervisor');
$esAlmacenero = ($cargo === 'Almacenero' || $cargo === 'Logistica');
$esVendedor = ($cargo === 'Vendedor' || $cargo === 'Cajero');
$esContador = ($cargo === 'Contador' || $cargo === 'Secretaria' || $cargo === 'Recursos Humanos');
?>

<header>
  <h1>Cusipata ERP</h1>

  <nav>
    <ul class="menu">

      <li><a href="/ErpCusipata/PagWeb/index.php">Inicio</a></li>

      <?php if ($esAdmin || $esAlmacenero || $esVendedor): ?>
      <li class="dropdown">
        <a href="#">Inventario ▾</a>
        <ul class="submenu">

          <?php if ($esAdmin || $esAlmacenero): ?>
          <li class="dropdown-sub">
            <a href="#">Materia Prima ▸</a>
            <ul class="submenu-level2 submenu-materiaprima">
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/ingresoMP.php">Ingreso Materia Prima</a></li>
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/SalidaMP.php">Salida Materia Prima</a></li>
            </ul>
          </li>
          <?php endif; ?>

          <li class="dropdown-sub">
            <a href="#">Producto Terminado ▸</a>
            <ul class="submenu-level2 submenu-producto">
              <?php if ($esAdmin || $esAlmacenero): ?>
                <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/IngresoPT.php">Ingreso Prod. Terminado</a></li>
              <?php endif; ?>
              
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/SalidaPT.php">Salida Prod. Terminado</a></li>
            </ul>
          </li>

          <?php if ($esAdmin || $esAlmacenero): ?>
          <li class="dropdown-sub">
            <a href="#">Embalaje ▸</a>
            <ul class="submenu-level2 submenu-embalaje">
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/IngresoEmbalaje.php">Ingreso Embalaje</a></li>
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/SalidaEmbalaje.php">Salida Embalaje</a></li>
            </ul>
          </li>
          <?php endif; ?>

        </ul>
      </li>
      <?php endif; ?>


      <?php if ($esAdmin || $esContador): ?>
      <li class="dropdown">
        <a href="#">Reportes ▾</a>
        <ul class="submenu submenu-reportes">
          <li><a href="/ErpCusipata/PagWeb/Vista/Reporte/ReporteMateriaPrima.php">Reporte Materia Prima</a></li>
          <li><a href="/ErpCusipata/PagWeb/Vista/Reporte/ReporteProductoTerminado.php">Reporte Prod. Terminado</a></li>
          <li><a href="/ErpCusipata/PagWeb/Vista/Reporte/ReporteEmbalaje.php">Reporte Embalaje</a></li>
        </ul>
      </li>
      <?php endif; ?>
 
      
      <?php if ($esAdmin): ?>
      <li class="dropdown">
        <a href="#">Usuarios ▾</a>
        <ul class="submenu submenu-usuarios">
          <li><a href="/ErpCusipata/PagWeb/Vista/Archivo/ingresarUsuario.php">Agregar Usuario</a></li>
          <li><a href="/ErpCusipata/PagWeb/Vista/Archivo/buscarUsuario.php">Buscar Usuario</a></li>
        </ul>
      </li>
      <?php endif; ?>

      <li>
        <a href="/ErpCusipata/PagWeb/Vista/Archivo/Login.php?logout=true" style="color: #ffcccc;">
          Cerrar Sesión (<?= htmlspecialchars($cargo) ?>)
        </a>
      </li>

    </ul>
  </nav>
</header>