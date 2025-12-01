<?php
require_once(__DIR__ . "/../Modelo/proveedorModelo.php");

if (isset($_GET['accion']) && $_GET['accion'] === 'buscar') {
    $termino = $_GET['termino'] ?? "";
    $proveedores = ProveedorModelo::buscarProveedores($termino);

    $resultados = [];
    while ($fila = $proveedores->fetch_assoc()) {
        $resultados[] = $fila;
    }

    header('Content-Type: application/json');
    echo json_encode($resultados);
}
?>

