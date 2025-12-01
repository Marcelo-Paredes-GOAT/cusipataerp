<header>
  <h1>Cusipata ERP</h1>

  <nav>
    <ul class="menu">
      <!-- 🏠 INICIO -->
      <li><a href="/ErpCusipata/PagWeb/index.php">Inicio</a></li>

      <!-- 🧱 INVENTARIO -->
      <li class="dropdown">
        <a href="#">Inventario ▾</a>
        <ul class="submenu">
          <li class="dropdown-sub">
            <a href="#">Materia Prima ▸</a>
            <ul class="submenu-level2 submenu-materiaprima">
              <li><a href="/ErpCusipata1/PagWeb/Vista/Inventario/IngresoMP.php">Ingreso Inventario Materia Prima</a></li>
              <li><a href="/ErpCusipata1/PagWeb/Vista/Inventario/SalidaMP.php">Salida Inventario Materia Prima</a></li>
            </ul>
          </li>

          <li class="dropdown-sub">
            <a href="#">Producto Terminado ▸</a>
            <ul class="submenu-level2 submenu-producto">
              <li><a href="/ErpCusipata1/PagWeb/Vista/Inventario/IngresoPT.php">Ingreso Producto Terminado</a></li>
              <li><a href="/ErpCusipata1/PagWeb/Vista/Inventario/SalidaPT.php">Salida Producto Terminado</a></li>
            </ul>
          </li>

          <li class="dropdown-sub">
            <a href="#">Embalaje ▸</a>
            <ul class="submenu-level2 submenu-embalaje">
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/IngresoEmbalaje.php">Ingreso Embalaje</a></li>
              <li><a href="/ErpCusipata/PagWeb/Vista/Inventario/SalidaEmbalaje.php">Salida Embalaje</a></li>
            </ul>
          </li>
        </ul>
      </li>

      <!-- 📊 REPORTES -->
      <li class="dropdown">
        <a href="#">Reportes ▾</a>
        <ul class="submenu submenu-reportes">
          <li><a href="/ErpCusipata/PagWeb/Vista/Reportes/ReporteMateriaPrima.php">Reporte Materia Prima</a></li>
          <li><a href="/ErpCusipata/PagWeb/Vista/Reportes/ReporteProducto.php">Reporte Producto Terminado</a></li>
          <li><a href="/ErpCusipata/PagWeb/Vista/Reportes/ReporteEmbalaje.php">Reporte Embalaje</a></li>
        </ul>
      </li>

      <!-- 💰 VENTAS -->
      <li><a href="#">Ventas</a></li>

      <!-- 👥 USUARIOS -->
      <li class="dropdown">
        <a href="#">Usuarios ▾</a>
        <ul class="submenu submenu-usuarios">
          <li><a href="/ErpCusipata1/PagWeb/Vista/Archivo/AgregarUsuario.php">Agregar Usuario</a></li>
          <li><a href="/ErpCusipata1/PagWeb/Vista/Archivo/BuscarUsuario.php">Buscar Usuario</a></li>
        </ul>
      </li>

      <!-- 🔒 CERRAR SESIÓN -->
      <a href="/ErpCusipata/PagWeb/Vista/Archivo/Login.php?logout=true" class="logout-btn">Cerrar sesión</a>
    </ul>
  </nav>
</header>
