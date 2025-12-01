<?php
session_start();
// Verificar permisos (Solo Admin debería entrar aquí)
if (!isset($_SESSION['usuario'])) {
    header("Location: Login.php");
    exit();
}

require_once(__DIR__ . '/../../Config/BD.php');

// 1. INICIAR CONEXIÓN (La solución al error Fatal Error)
$conn = Conexion::conectar();

// 🔹 Función para generar ID
function generarNuevoID($conn) {
    $sql = "SELECT ID_USUARIO FROM usuario ORDER BY ID_USUARIO DESC LIMIT 1";
    $resultado = $conn->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        $fila = $resultado->fetch_assoc();
        $ultimoID = $fila['ID_USUARIO']; 
        $numero = (int)substr($ultimoID, 1); 
        $nuevoNumero = $numero + 1;
        return "U" . str_pad($nuevoNumero, 3, "0", STR_PAD_LEFT);
    } else {
        return "U001"; 
    }
}

// 🔸 Generar el ID al cargar
$id_generado = generarNuevoID($conn);
$mensaje = "";

// 🔹 Registrar usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $id_generado; // Usamos el generado
    $nombre = $_POST['nombre'] ?? '';
    $apellidos = $_POST['apellido'] ?? '';
    $cargo = $_POST['cargo'] ?? '';
    $area = $_POST['area'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    // Validar campos vacíos
    if (empty($nombre) || empty($apellidos) || empty($correo) || empty($password)) {
        $mensaje = "<p class='error'>Todos los campos son obligatorios.</p>";
    } else {
        // Encriptar contraseña por seguridad
        // $passHash = password_hash($password, PASSWORD_DEFAULT); 
        // Nota: Si usas hash, recuerda cambiar login.php para usar password_verify().
        // Por ahora lo dejaremos texto plano para que no rompa tu login actual, 
        // pero te recomiendo activarlo más adelante.
        $passHash = $password; 

        $sql = "INSERT INTO usuario (ID_USUARIO, NOMBRE, APELLIDOS, CARGO, AREA, correo, password) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        
        if ($stmt) {
            $stmt->bind_param("sssssss", $id_usuario, $nombre, $apellidos, $cargo, $area, $correo, $passHash);
            
            if ($stmt->execute()) {
                // Éxito: Redirigir o mostrar mensaje y limpiar
                echo "<script>
                        alert('✅ Usuario $nombre registrado con éxito (ID: $id_usuario)');
                        window.location.href='ingresarUsuario.php';
                      </script>";
                exit;
            } else {
                $mensaje = "<p class='error'>Error al registrar: " . $stmt->error . "</p>";
            }
            $stmt->close();
        } else {
            $mensaje = "<p class='error'>Error preparando consulta: " . $conn->error . "</p>";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <title>Registrar Usuario</title>
  <link rel="stylesheet" href="../../css/estilos.css">
</head>
<body>

  <?php include_once(__DIR__ . '/../Includes/header.php'); ?>

  <main class="main-content">
    <div class="user-form-card">
      <h1 class="card-title">Registrar Nuevo Usuario</h1>
      
      <?= $mensaje ?>

      <form method="POST" class="form-layout">
        
        <div class="form-group">
            <label>ID Usuario (Automático)</label>
            <input type="text" value="<?= $id_generado ?>" readonly style="background:#f0f0f0; color:#555; font-weight:bold;">
        </div>

        <div class="form-row"> <div class="form-group">
                <label for="nombre">Nombres</label>
                <input type="text" id="nombre" name="nombre" placeholder="Ej: Juan Carlos" required />
            </div>
            <div class="form-group">
                <label for="apellido">Apellidos</label>
                <input type="text" id="apellido" name="apellido" placeholder="Ej: Pérez Lopez" required />
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label for="cargo">Cargo / Rol</label>
                <select id="cargo" name="cargo" required>
                    <option value="">Seleccione Cargo</option>
                    <option value="Administrador">Administrador</option>
                    <option value="Almacenero">Almacenero</option>
                    <option value="Vendedor">Vendedor</option>
                    <option value="Contador">Contador</option>
                    <option value="Secretaria">Secretaria</option>
                </select>
            </div>

            <div class="form-group">
                <label for="area">Área</label>
                <select id="area" name="area" required>
                    <option value="">Seleccione Área</option>
                    <option value="Gerencia">Gerencia</option>
                    <option value="Logística">Logística / Almacén</option>
                    <option value="Ventas">Ventas</option>
                    <option value="Administración">Administración</option>
                </select>
            </div>
        </div>

        <div class="form-group">
            <label for="correo">Correo Electrónico</label>
            <input type="email" id="correo" name="correo" placeholder="usuario@empresa.com" required />
        </div>

        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" placeholder="******" required />
        </div>

        <div class="form-buttons" style="margin-top:20px;">
            <button type="submit" class="btn btn-primary">Guardar Usuario</button>
            <a href="../../index.php" class="btn btn-secondary">Cancelar</a>
        </div>
      </form>
    </div>
  </main>
  
  <style>
      /* Pequeños ajustes CSS en línea para mejorar layout */
      .form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
      .user-form-card { max-width: 600px; margin: 2rem auto; padding: 2rem; background: white; border-radius: 12px; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
      .card-title { text-align: center; color: var(--blue); margin-bottom: 1.5rem; }
      .error { color: red; background: #ffe6e6; padding: 10px; border-radius: 5px; text-align: center; }
  </style>

  <?php include_once(__DIR__ . '/../Includes/footer.php'); ?>
</body>
</html>