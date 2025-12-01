<?php
session_start();
require_once(__DIR__ . '/../../Config/BD.php'); // conexión correcta a BD

// 🔹 Cerrar sesión si viene ?logout
if (isset($_GET['logout'])) {
    session_unset();
    session_destroy();
    header("Location: Login.php");
    exit();
}

// 🔹 Si ya hay sesión, redirige al index.php dentro de PagWeb
if (isset($_SESSION['usuario'])) {
    header("Location: ../../index.php");
    exit();
}
if (isset($_GET['logout'])) {
  session_unset();
  session_destroy();
  header("Location: login.php");
  exit();
}


$error = "";

// 🔹 Validar formulario
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if ($email === "" || $password === "") {
        $error = "Por favor, completa ambos campos.";
    } else {
        // Consulta segura
        $sql = "SELECT * FROM usuario WHERE correo = ? AND password = ?";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $email, $password);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();

            $_SESSION['usuario'] = $user['NOMBRE'] . " " . $user['APELLIDOS'];
            $_SESSION['cargo'] = $user['CARGO'];

            header("Location: ../../index.php"); // redirige dentro de PagWeb
            exit();
        } else {
            $error = "Correo o contraseña incorrectos.";
        }

        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8" />
    <title>Login - Cusipata ERP</title>
    <!-- ✅ ruta correcta hacia css/estilos.css -->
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
                    <input id="email" name="email" type="email" required placeholder="tu@cusipata.com">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input id="password" name="password" type="password" required minlength="6">
                </div>

                <button type="submit" class="btn primary">Ingresar</button>
            </form>
        </section>
    </main>
</body>
</html>
