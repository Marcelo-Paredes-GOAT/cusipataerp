<?php
session_start();
require_once(__DIR__ . "/../Modelo/SalidaPTModelo.php");
header('Content-Type: application/json');

// Validar Sesión
if (!isset($_SESSION['usuario'])) {
    echo json_encode(["status" => false, "msg" => "Sesión expirada"]);
    exit;
}

$usuario = $_SESSION['usuario']; // Usuario registrando

try {
    // 1. Cargar Datos Iniciales (GET)
    if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'init') {
        echo json_encode(SalidaPTModelo::obtenerDatosInit());
        exit;
    }

    // 2. Guardar Venta o Crear Cliente (POST)
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $input = file_get_contents("php://input");
        $datos = json_decode($input, true);
        
        if (!$datos) throw new Exception("Datos inválidos");

        if (isset($datos['accion']) && $datos['accion'] === 'crear_cliente') {
            echo json_encode(SalidaPTModelo::crearNuevoCliente($datos));
        } else {
            $datos['usuario'] = $usuario;
            echo json_encode(SalidaPTModelo::registrarSalidaCompleta($datos));
        }
        exit;
    }

} catch (Exception $e) {
    echo json_encode(["status" => false, "msg" => $e->getMessage()]);
}
?>