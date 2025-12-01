<?php
session_start();
require_once(__DIR__ . "/../Modelo/ProductoTerminadoModelo.php");
header('Content-Type: application/json');

// Validar sesión
if (!isset($_SESSION['usuario'])) {
    echo json_encode(["status" => false, "msg" => "Sesión expirada"]);
    exit;
}

// 1. PETICIONES GET (Cargar datos iniciales)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'init') {
    $datos = ProductoTerminadoModelo::obtenerDatosInit();
    echo json_encode($datos);
    exit;
}

// 2. PETICIONES POST (Guardar datos)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Recibir JSON (fetch envía JSON string)
    $input = file_get_contents("php://input");
    $datosRecibidos = json_decode($input, true);

    if (!$datosRecibidos) {
        echo json_encode(["status" => false, "msg" => "No se recibieron datos JSON válidos"]);
        exit;
    }

    // Acción: Crear Producto Nuevo (Desde el Modal)
    if (isset($datosRecibidos['accion']) && $datosRecibidos['accion'] === 'crear_producto') {
        echo json_encode(ProductoTerminadoModelo::crearProducto($datosRecibidos));
        exit;
    }

    // Acción: Registrar Ingreso (Wizard)
    // Agregamos el usuario de sesión a los datos
    $datosRecibidos['usuario'] = $_SESSION['usuario'];
    echo json_encode(ProductoTerminadoModelo::registrarIngreso($datosRecibidos));
    exit;
}
?>