<?php
include("../Config/BD.php");
header("Content-Type: application/json; charset=UTF-8");

// Validar parámetro
if (!isset($_GET['codigo']) || empty($_GET['codigo'])) {
    echo json_encode(["success" => false, "message" => "Código no proporcionado."]);
    exit;
}

$codigo = $conn->real_escape_string($_GET['codigo']);

// Buscar proveedor
$sql = "SELECT ID_PROVEEDOR, RAZONSOCIAL FROM proveedor WHERE ID_PROVEEDOR = '$codigo'";
$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    $proveedor = $result->fetch_assoc();
    echo json_encode(["success" => true, "proveedor" => $proveedor]);
} else {
    echo json_encode(["success" => false, "message" => "Proveedor no encontrado."]);
}

$conn->close();
