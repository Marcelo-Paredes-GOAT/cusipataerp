<?php
session_start();
if (!isset($_SESSION['usuario'])) {
    header("Location: Login.php");
    exit();
}

require_once(__DIR__ . '/../../Config/BD.php');
$conn = Conexion::conectar(); // Corrección de conexión

$resultados = [];
$busqueda = "";
$mensaje = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $busqueda = trim($_POST['codigo_usuario']);
    
    // Buscar por ID o por Nombre
    $sql = "SELECT * FROM usuario WHERE ID_USUARIO LIKE ? OR NOMBRE LIKE ?";
    $stmt = $conn->prepare($sql);
    $term = "%" . $busqueda . "%";
    $stmt->bind_param("ss", $term, $term);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($res->num_rows > 0) {
        $resultados = $res->fetch_all(MYSQLI_ASSOC);
    } else {
        $mensaje = "No se encontraron usuarios con: <strong>" . htmlspecialchars($busqueda) . "</strong>";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Buscar Usuario</title>
  <link rel="stylesheet" href="../../css/estilos.css">
  <style>
      /* Estilos específicos para esta vista */
      .search-card { max-width: 800px; margin: 2rem auto; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
      .search-box { display: flex; gap: 10px; margin-bottom: 2rem; justify-content: center; }
      .search-box input { padding: 12px; width: 60%; border: 2px solid #ddd; border-radius: 8px; font-size: 1rem; }
      .search-box input:focus { border-color: var(--blue); outline: none; }
      
      /* Tabla de Resultados */
      .result-table { width: 100%; border-collapse: collapse; margin-top: 10px; }
      .result-table th { background: #f4f4f4; color: #333; padding: 12px; text-align: left; border-bottom: 2px solid #ddd; }
      .result-table td { padding: 12px; border-bottom: 1px solid #eee; color: #555; }
      .result-table tr:hover { background: #f9f9f9; }
      
      .tag { padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; font-weight: bold; }
      .tag-admin { background: #e0f2fe; color: #0284c7; }
      .tag-user { background: #f3f4f6; color: #4b5563; }
      
      .no-results { text-align: center; padding: 20px; color: #888; font-size: 1.1rem; }
  </style>
</head>
<body>

  <?php include_once(__DIR__ . '/../Includes/header.php'); ?>

  <main class="main-content">
    <div class="search-card">
      <h1 style="text-align:center; color:var(--dark); margin-bottom:1rem;">Directorio de Usuarios</h1>
      
      <form method="POST" class="search-box">
          <input type="text" name="codigo_usuario" placeholder="Buscar por ID (U001) o Nombre..." value="<?= htmlspecialchars($busqueda) ?>" required>
          <button type="submit" class="btn btn-primary">🔍 Buscar</button>
      </form>

      <?php if (!empty($resultados)): ?>
        <table class="result-table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre Completo</th>
                    <th>Cargo</th>
                    <th>Área</th>
                    <th>Correo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($resultados as $user): ?>
                <tr>
                    <td><b><?= $user['ID_USUARIO'] ?></b></td>
                    <td><?= $user['NOMBRE'] . " " . $user['APELLIDOS'] ?></td>
                    <td>
                        <?php 
                            $class = ($user['CARGO'] == 'Administrador' || $user['CARGO'] == 'Gerente') ? 'tag-admin' : 'tag-user';
                        ?>
                        <span class="tag <?= $class ?>"><?= $user['CARGO'] ?></span>
                    </td>
                    <td><?= $user['AREA'] ?></td>
                    <td><?= $user['correo'] ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
      <?php elseif ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
         <div class="no-results">
            <?= $mensaje ?>
         </div>
      <?php else: ?>
         <p style="text-align:center; color:#999;">Ingrese un nombre o ID para comenzar la búsqueda.</p>
      <?php endif; ?>

    </div>
  </main>

  <?php include_once(__DIR__ . '/../Includes/footer.php'); ?>

</body>
</html>