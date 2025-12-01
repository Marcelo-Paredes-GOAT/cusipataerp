<?php
require_once(__DIR__ . '/../../Config/BD.php');

// 🔹 Función para generar automáticamente el siguiente ID de usuario
function generarNuevoID($conn) {
    $sql = "SELECT ID_USUARIO FROM usuario ORDER BY ID_USUARIO DESC LIMIT 1";
    $resultado = $conn->query($sql);

    if ($resultado && $resultado->num_rows > 0) {
        $fila = $resultado->fetch_assoc();
        $ultimoID = $fila['ID_USUARIO']; // Ejemplo: U005
        $numero = (int)substr($ultimoID, 1); // extrae el número -> 5
        $nuevoNumero = $numero + 1;
        return "U" . str_pad($nuevoNumero, 3, "0", STR_PAD_LEFT); // genera U006
    } else {
        return "U001"; // si no hay registros, empieza desde U001
    }
}

// 🔸 Generar el ID al cargar la página
$id_generado = generarNuevoID($conn);

// 🔹 Registrar usuario al enviar formulario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $id_usuario = $id_generado;
    $nombre = $_POST['nombre'] ?? '';
    $apellidos = $_POST['apellido'] ?? '';
    $cargo = $_POST['cargo'] ?? '';
    $area = $_POST['area'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $password = $_POST['password'] ?? '';

    if (!empty($nombre) && !empty($apellidos) && !empty($cargo) && !empty($area) && !empty($correo) && !empty($password)) {
        $password_hash = $password;
        $sql = "INSERT INTO usuario (ID_USUARIO, NOMBRE, APELLIDOS, correo, password, CARGO, AREA) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $conn->prepare($sql);

        if ($stmt) {
            $stmt->bind_param("sssssss", $id_usuario, $nombre, $apellidos, $correo, $password_hash, $cargo, $area);
            if ($stmt->execute()) {
                echo "<script>alert('✅ Usuario registrado correctamente con ID: $id_usuario'); window.location.href='ingresarUsuario.php';</script>";
            } else {
                echo "<script>alert('❌ Error al registrar usuario: " . $stmt->error . "');</script>";
            }
            $stmt->close();
        } else {
            echo "<script>alert('⚠️ Error en la consulta SQL: " . $conn->error . "');</script>";
        }
    } else {
        echo "<script>alert('⚠️ Todos los campos son obligatorios');</script>";
    }
}
?>


<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Agregar Usuario - Cusipata ERP</title>
  <link rel="stylesheet" href="/ErpCusipata/PagWeb/css/estilos.css">
</head>
<body>

  <?php include_once(__DIR__ . '/../Includes/header.php'); ?>

    <main class="main-content">
    <div class="user-form-card">
        <h1>Agregar Nuevo Usuario</h1>

        <form method="POST" class="user-form">
        <div class="form-group">
            <label for="codUsuario">Código generado automáticamente</label>
            <input type="text" id="codUsuario" name="codUsuario" value="<?php echo $id_generado; ?>" readonly>
        </div>

        <div class="form-group">
            <label for="nombre">Nombre</label>
            <input type="text" id="nombre" name="nombre" placeholder="Nombre del usuario" required />
        </div>

        <div class="form-group">
            <label for="apellido">Apellido</label>
            <input type="text" id="apellido" name="apellido" placeholder="Apellido del usuario" required />
        </div>

        <div class="form-group">
            <label for="cargo">Cargo</label>
            <select id="cargo" name="cargo" required>
            <option value="">Seleccione un cargo</option>
            <option value="Administrador">Administrador</option>
            <option value="Empleado">Empleado</option>
            <option value="Supervisor">Supervisor</option>
            <option value="Gerente">Gerente</option>
            </select>
        </div>

        <div class="form-group">
            <label for="area">Área</label>
            <select id="area" name="area" required>
            <option value="">Seleccione un área</option>
            <option value="Contabilidad">Contabilidad</option>
            <option value="Recursos Humanos">Recursos Humanos</option>
            <option value="Operaciones">Operaciones</option>
            <option value="Marketing">Marketing</option>
            <option value="Logística">Logística</option>
            </select>
        </div>

        <div class="form-group">
            <label for="correo">Correo</label>
            <input type="email" id="correo" name="correo" placeholder="Correo del usuario" required />
        </div>

        <div class="form-group">
            <label for="password">Contraseña</label>
            <input type="password" id="password" name="password" placeholder="Contraseña" required />
        </div>

        <div class="form-buttons">
            <button type="submit" class="btn">Registrar</button>
            <a href="/ErpCusipata/PagWeb/index.php" class="btn-exit">Salir</a>
        </div>
        </form>
    </div>
    </main>
  <?php include_once(__DIR__ . '/../Includes/footer.php'); ?>

</body>
</html>
