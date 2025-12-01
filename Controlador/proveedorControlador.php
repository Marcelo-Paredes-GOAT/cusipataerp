<?php
require_once(__DIR__ . "/../Modelo/proveedorModelo.php");
header('Content-Type: application/json');

// Caso 1: Buscar (GET) - Lo mantenemos por si acaso
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['accion']) && $_GET['accion'] === 'buscar') {
    $termino = $_GET['termino'] ?? "";
    $res = ProveedorModelo::buscarProveedores($termino);
    echo json_encode($res->fetch_all(MYSQLI_ASSOC));
    exit;
}

// Caso 2: Registrar Nuevo (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'registrar') {
    $datos = [
        'razon_social' => $_POST['razon_social'],
        'ruc' => $_POST['ruc'],
        'direccion' => $_POST['direccion'],
        'telefono' => $_POST['telefono'],
        'correo' => $_POST['correo'],
        'tipo' => $_POST['tipo']
    ];

    $respuesta = ProveedorModelo::registrar($datos);
    echo json_encode($respuesta);
    exit;
}
?>