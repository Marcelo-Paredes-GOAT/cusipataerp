<?php
session_start();
require_once(__DIR__ . '/../../Config/BD.php'); 

// Cerrar sesión
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: Login.php");
    exit();
}

// Si ya hay sesión, ir al inicio
if (isset($_SESSION['usuario'])) {
    header("Location: ../../index.php");
    exit();
}

$error = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email === "" || $password === "") {
        $error = "Por favor, completa ambos campos.";
    } else {
        // Usamos la nueva clase Conexion::conectar() si ya actualizaste BD.php
        // Si no, usamos $conn global. Asumiré que ya usas la clase nueva:
        $conn = Conexion::conectar();
        
        $sql = "SELECT * FROM usuario WHERE correo = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($user = $result->fetch_assoc()) {
            // VERIFICACIÓN DE PASSWORD
            // Nota: Lo ideal es usar password_verify($password, $user['password']) si están encriptadas.
            // Por ahora mantenemos comparación directa según tu código anterior:
            if ($password === $user['password']) {
                
                // --- AQUÍ ESTÁ LA CLAVE DEL CAMBIO ---
                $_SESSION['usuario'] = $user['NOMBRE'];
                $_SESSION['id_usuario'] = $user['ID_USUARIO'];
                $_SESSION['cargo'] = $user['CARGO']; // <--- GUARDAMOS EL ROL
                // -------------------------------------

                header("Location: ../../index.php");
                exit();
            } else {
                $error = "Contraseña incorrecta.";
            }
        } else {
            $error = "El usuario no existe.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title>Login - Cusipata ERP</title>
    <link rel="stylesheet" href="../../css/estilos.css" />
</head>
<body class="login">
    <main class="split-container">
        <section class="left-side">
            <div class="left-content">
                <h1>Bienvenido a Cusipata</h1>
                <p>Sistema ERP para control de inventario y ventas.</p>
            </div>
        </section>

        <section class="right-side">
            <form method="POST" class="login-card">
                <h2>Iniciar Sesión</h2>

                <?php if (!empty($error)) echo "<p class='error'>$error</p>"; ?>

                <div class="form-group">
                    <label for="email">Correo electrónico</label>
                    <input id="email" name="email" type="email" required placeholder="usuario@cusipata.com">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" required>
                </div>

                <button type="submit" class="btn btn-primary">Ingresar</button>
            </form>
        </section>
    </main>
</body>
</html>