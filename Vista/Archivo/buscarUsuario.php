<?php
session_start();
require_once(__DIR__ . '/../../Config/BD.php');

// Si no hay sesión, redirige al login
if (!isset($_SESSION['usuario'])) {
  header("Location: /ErpCusipata/PagWeb/Vista/Archivo/login.php");
  exit();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Cusipata - Buscar Usuario</title>
  <link rel="stylesheet" href="/ErpCusipata/PagWeb/css/estilos.css">
</head>
<body>

  <!-- Header global -->
  <?php include_once(__DIR__ . '/../Includes/header.php'); ?>

  <main class="main-content">
    <div class="user-search-card">
      <h1 class="card-title">Buscar Trabajador</h1>

      <form method="POST" class="search-form">
        <div class="input-group">
          <label for="codigo_usuario">Ingrese ID del Trabajador</label>
          <input type="text" name="codigo_usuario" id="codigo_usuario" placeholder="Ej: T001" required />
        </div>

        <div class="action-buttons-top">
          <button type="submit" class="btn btn-search">🔍 Buscar</button>
        </div>
      </form>

      <div class="table-section">
        <div class="table-header-grid">
          <span>Nombre</span>
          <span>Apellidos</span>
          <span>Cargo</span>
          <span>Área</span>
          <span>Correo</span>
        </div>

        <div class="table-results-area">
          <?php
          if ($_SERVER['REQUEST_METHOD'] === 'POST') {
              $codigo = trim($_POST['codigo_usuario']);

              if (!empty($codigo)) {
                  $sql = "SELECT NOMBRE, APELLIDOS, CARGO, AREA, correo FROM Usuario WHERE ID_USUARIO = ?";
                  $stmt = $conn->prepare($sql);
                  if ($stmt) {
                      $stmt->bind_param("s", $codigo);
                      $stmt->execute();
                      $resultado = $stmt->get_result();

                      if ($resultado->num_rows > 0) {
                          while ($fila = $resultado->fetch_assoc()) {
                              echo "<div class='table-row-grid'>";
                              echo "<span>{$fila['NOMBRE']}</span>";
                              echo "<span>{$fila['APELLIDOS']}</span>";
                              echo "<span>{$fila['CARGO']}</span>";
                              echo "<span>{$fila['AREA']}</span>";
                              echo "<span>" . ($fila['correo'] ?? 'Sin correo') . "</span>";
                              echo "</div>";
                          }
                      } else {
                          echo "<p class='no-results'>⚠ No se encontró ningún trabajador con ese código.</p>";
                      }

                      $stmt->close();
                  } else {
                      echo "<p class='error'>Error en la consulta SQL.</p>";
                  }
              }
          }
          ?>
        </div>
      </div>

      <div class="action-buttons-bottom">
        <a href="/ErpCusipata/PagWeb/index.php" class="btn btn-exit">Salir</a>
      </div>
    </div>
  </main>

  <?php include_once(__DIR__ . '/../Includes/footer.php'); ?>

</body>
</html>
