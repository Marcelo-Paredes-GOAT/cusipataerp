<?php
session_start();
require_once(__DIR__ . "/../Modelo/MateriaPrimaModelo.php");
header('Content-Type: application/json');

if (!isset($_SESSION['usuario'])) {
    echo json_encode(["status" => false, "msg" => "Sesión expirada"]);
    exit;
}

// --- CASOS GET (Carga de datos) ---
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (isset($_GET['accion'])) {
        // Caso Ingreso (Ya existente)
        if ($_GET['accion'] === 'init') {
            echo json_encode(MateriaPrimaModelo::obtenerDatosInit());
            exit;
        }
        // NUEVO: Caso Salida
        if ($_GET['accion'] === 'initSalida') {
            echo json_encode(MateriaPrimaModelo::obtenerDatosInitSalida());
            exit;
        }
    }
}

// --- CASOS POST (Guardar datos) ---
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Identificar si es Ingreso o Salida mediante un campo hidden
    $tipo_accion = $_POST['tipo_accion'] ?? 'ingreso'; // Por defecto ingreso

    if ($tipo_accion === 'salida') {
        // --- LÓGICA DE SALIDA ---
        $datos = [
            'comprobante' => $_POST['comprobante'],
            'fecha' => $_POST['fecha'],
            'usuario' => $_SESSION['usuario'],
            'id_producto' => $_POST['id_producto'],
            'cantidad' => $_POST['cantidad'],
            'destino' => $_POST['destino'] // En lugar de proveedor
        ];
        echo json_encode(MateriaPrimaModelo::registrarSalida($datos));
        exit;

    } else {
        // --- LÓGICA DE INGRESO (Existente) ---
        $datos = [
            'comprobante' => $_POST['comprobante'],
            'fecha' => $_POST['fecha'],
            'usuario' => $_SESSION['usuario'],
            'id_producto' => $_POST['id_producto'],
            'cantidad' => $_POST['cantidad'],
            'nombre_proveedor' => $_POST['nombre_proveedor']
        ];
        echo json_encode(MateriaPrimaModelo::registrarIngreso($datos));
        exit;
    }
}
?>