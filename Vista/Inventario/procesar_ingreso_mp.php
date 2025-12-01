<?php
// procesar_ingreso_mp.php
// Ubicación esperada: PagWeb/Vista/Inventario/procesar_ingreso_mp.php

// 1) Configuración de errores: NO mostrar errores al navegador (evita HTML en salida JSON)
//    pero sí loggearlos en un archivo para depuración.
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/procesar_ingreso_errors.log');

// 2) Forzar salida JSON y usar output buffering para atrapar cualquier salida accidental.
header('Content-Type: application/json; charset=utf-8');
ob_start();

// 3) Incluir conexión (ajusta nombre exacto si tu archivo es BD.php o similar)
$configPath = __DIR__ . '/../../Config/BD.php';
if (!file_exists($configPath)) {
    // limpiar buffer antes de responder
    ob_end_clean();
    echo json_encode(['ok' => false, 'mensaje' => "Archivo de conexión no encontrado: $configPath"]);
    exit;
}
include_once $configPath; // define $conn

session_start();

// verificar la conexión
if (!isset($conn) || !$conn) {
    ob_end_clean();
    echo json_encode(['ok' => false, 'mensaje' => "Conexión a BD no disponible."]);
    exit;
}

// 4) Si viene ?action=ultimo devolvemos el comprobante sugerido
if (isset($_GET['action']) && $_GET['action'] === 'ultimo') {
    $res = $conn->query("SELECT ComprobanteEmpresa FROM Movimiento_MP WHERE ComprobanteEmpresa LIKE 'MOVIMP%' ORDER BY ComprobanteEmpresa DESC LIMIT 1");
    if ($res && $res->num_rows > 0) {
        $row = $res->fetch_assoc();
        $ultimo = intval(substr($row['ComprobanteEmpresa'], 6)) + 1;
    } else {
        $ultimo = 1;
    }
    $nuevo = "MOVIMP" . str_pad($ultimo, 5, "0", STR_PAD_LEFT);

    // limpiar buffer y devolver JSON
    ob_end_clean();
    echo json_encode(['ok' => true, 'nuevo' => $nuevo]);
    exit;
}

// 5) Leer payload JSON (POST)
$raw = file_get_contents('php://input');
if (empty($raw)) {
    ob_end_clean();
    echo json_encode(['ok' => false, 'mensaje' => 'Cuerpo vacío (no se recibieron datos).']);
    exit;
}
$data = json_decode($raw, true);
if ($data === null) {
    // registrar el raw para depuración y devolver error JSON
    error_log("procesar_ingreso_mp.php - JSON inválido: " . substr($raw,0,400));
    ob_end_clean();
    echo json_encode(['ok' => false, 'mensaje' => 'JSON inválido recibido', 'raw_preview' => substr($raw,0,400)]);
    exit;
}

// 6) Validaciones mínimas
$proveedor = trim($data['proveedor'] ?? '');
$productos = $data['productos'] ?? [];

if ($proveedor === '' || !is_array($productos) || count($productos) === 0) {
    ob_end_clean();
    echo json_encode(['ok' => false, 'mensaje' => 'Faltan proveedor o productos.']);
    exit;
}

$usuario = $_SESSION['usuario'] ?? 'Desconocido';
$fecha = date('Y-m-d');
$tipoMovimiento = 'Ingreso';

// 7) Generar comprobante nuevo (MOVIMP)
$res = $conn->query("SELECT ComprobanteEmpresa FROM Movimiento_MP WHERE ComprobanteEmpresa LIKE 'MOVIMP%' ORDER BY ComprobanteEmpresa DESC LIMIT 1");
if ($res && $res->num_rows > 0) {
    $row = $res->fetch_assoc();
    $ultimo = intval(substr($row['ComprobanteEmpresa'], 6)) + 1;
} else {
    $ultimo = 1;
}
$comprobanteNuevo = "MOVIMP" . str_pad($ultimo, 5, "0", STR_PAD_LEFT);

// 8) Preparar statements (si falla, fallback a query normal)
$insertStmt = $conn->prepare("INSERT INTO Movimiento_MP (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
$updateStmt = $conn->prepare("UPDATE materiaprima SET STOCK = ? WHERE ID_MATERIAPRIMA = ?");

$errores = [];
$procesados = 0;

foreach ($productos as $p) {
    $nombre = trim($p['producto'] ?? $p['nombre'] ?? '');
    $cantidad = floatval($p['cantidad'] ?? 0);

    if ($nombre === '' || $cantidad <= 0) {
        $errores[] = "Producto o cantidad inválidos: '$nombre' / $cantidad";
        continue;
    }

    // Buscar producto en materiaprima
    $safeNombre = $conn->real_escape_string($nombre);
    $resP = $conn->query("SELECT ID_MATERIAPRIMA, STOCK FROM materiaprima WHERE NOMBRE = '$safeNombre' LIMIT 1");

    if ($resP && $resP->num_rows > 0) {
        $rowP = $resP->fetch_assoc();
        $idMP = $rowP['ID_MATERIAPRIMA'];
        $stockActual = floatval($rowP['STOCK']);
        $nuevoSaldo = $stockActual + $cantidad;

        // Insert movimiento
        if ($insertStmt) {
            $insertStmt->bind_param('ssssddss', $comprobanteNuevo, $fecha, $usuario, $nombre, $cantidad, $proveedor, $tipoMovimiento, $nuevoSaldo);
            $insertStmt->execute();
        } else {
            $q = $conn->real_escape_string($nombre);
            $conn->query("INSERT INTO Movimiento_MP (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo)
                          VALUES ('$comprobanteNuevo','$fecha','$usuario','$q',$cantidad,'$proveedor','$tipoMovimiento',$nuevoSaldo)");
        }

        // Update stock
        if ($updateStmt) {
            $updateStmt->bind_param('di', $nuevoSaldo, $idMP);
            $updateStmt->execute();
        } else {
            $conn->query("UPDATE materiaprima SET STOCK = $nuevoSaldo WHERE ID_MATERIAPRIMA = '$idMP'");
        }

        $procesados++;
    } else {
        // Si no existe, insertar nuevo registro en materiaprima (opcional)
        $nuevoSaldo = $cantidad;
        $q = $conn->real_escape_string($nombre);
        $ins = $conn->query("INSERT INTO materiaprima (NOMBRE, STOCK) VALUES ('$q', $nuevoSaldo)");
        if ($ins) {
            if ($insertStmt) {
                $insertStmt->bind_param('ssssddss', $comprobanteNuevo, $fecha, $usuario, $nombre, $cantidad, $proveedor, $tipoMovimiento, $nuevoSaldo);
                $insertStmt->execute();
            } else {
                $conn->query("INSERT INTO Movimiento_MP (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo)
                              VALUES ('$comprobanteNuevo','$fecha','$usuario','$q',$cantidad,'$proveedor','$tipoMovimiento',$nuevoSaldo)");
            }
            $procesados++;
        } else {
            $errores[] = "No se pudo insertar nuevo producto '$nombre'.";
        }
    }
}

// Cerrar statements
if ($insertStmt) $insertStmt->close();
if ($updateStmt) $updateStmt->close();

// Limpiar buffer de salida accidental y opcionalmente registrar lo que había
$buffered = ob_get_clean();
if (!empty(trim($buffered))) {
    // guardarlo en log para depuración (no mandarlo a la salida)
    error_log("Salida inesperada capturada en procesar_ingreso_mp.php:\n" . $buffered);
}

// Responder JSON limpio
echo json_encode([
    'ok' => true,
    'mensaje' => "Procesados: $procesados. Errores: " . count($errores),
    'comprobante' => $comprobanteNuevo,
    'errores' => $errores
]);
exit;
