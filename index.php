<?php
session_start();

// Si no hay sesión, redirige al login
if (!isset($_SESSION['usuario'])) {
  header("Location: Vista/Archivo/Login.php");
  exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Cusipata ERP - Inicio</title>

  <!-- ✅ Enlace correcto al CSS -->
  <link rel="stylesheet" href="css/estilos.css">
</head>

<body class="index">

  <!-- ✅ HEADER GLOBAL -->
  <?php include("Vista/Includes/header.php"); ?>

  <!-- ✅ CONTENIDO PRINCIPAL -->
  <main class="main-content">
    <div class="welcome-container animate-fade">
      <h1 class="welcome-greeting">¡Bienvenido(a)!</h1>
      <h2 class="system-name">Sistema de Gestión Cusipata</h2>
      <p class="user-label">Usuario a cargo:</p>

      <div class="user-name-placeholder">
        <span class="user-name-text">
          <?= htmlspecialchars($_SESSION['usuario']) ?> (<?= htmlspecialchars($_SESSION['cargo']) ?>)
        </span>
      </div>

      <p class="friendly-message">
        Gestiona tu inventario, reportes y ventas de forma rápida y eficiente.
      </p>
    </div>
  </main>

  <!-- ✅ FOOTER GLOBAL -->
  <?php include("Vista/Includes/footer.php"); ?>

</body>
</html>