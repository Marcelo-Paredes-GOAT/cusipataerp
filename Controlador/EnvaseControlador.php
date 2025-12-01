<?php
session_start();
require_once(__DIR__ . "/../Modelo/EnvaseModelo.php");
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(["status" => false, "msg" => "Sesión expirada"]);
    exit;
}

// --- GET: Cargar datos iniciales ---
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion'])) {
    
    // Ingreso
    if ($_GET['accion'] === 'init') {
        echo json_encode(EnvaseModelo::obtenerDatosInit());
        exit;
    }
    // Salida (NUEVO)
    if ($_GET['accion'] === 'initSalida') {
        echo json_encode(EnvaseModelo::obtenerDatosInitSalida());
        exit;
    }
}

// --- POST: Procesar acciones ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    $accion = $_POST['accion'] ?? 'ingreso';

    // 1. Registrar Ingreso
    if ($accion === 'ingreso') {
        $datos = [
            'comprobante' => $_POST['comprobante'],
            'fecha' => $_POST['fecha'],
            'usuario' => $_SESSION['usuario'],
            'id_envase' => $_POST['id_envase'],
            'cantidad' => $_POST['cantidad'],
            'nombre_proveedor' => $_POST['nombre_proveedor']
        ];
        echo json_encode(EnvaseModelo::registrarIngreso($datos));
        exit;
    }

    // 2. Registrar Salida (NUEVO)
    if ($accion === 'salida') {
        $datos = [
            'comprobante' => $_POST['comprobante'],
            'fecha' => $_POST['fecha'],
            'usuario' => $_SESSION['usuario'],
            'id_envase' => $_POST['id_envase'],
            'cantidad' => $_POST['cantidad'],
            'destino' => $_POST['destino'] // Área solicitante
        ];
        echo json_encode(EnvaseModelo::registrarSalida($datos));
        exit;
    }

    // 3. Crear Nuevo Envase
    if ($accion === 'crear_envase') {
        $datos = [
            'nombre' => $_POST['nombre'],
            'stock' => $_POST['stock'] ?? 0,
            'id_proveedor' => $_POST['id_proveedor']
        ];
        echo json_encode(EnvaseModelo::crearEnvase($datos));
        exit;
    }
}
?>