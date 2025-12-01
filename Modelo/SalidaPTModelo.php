<?php
require_once(__DIR__ . '/../Config/BD.php');

class SalidaPTModelo {

    // --- 1. CARGA DE DATOS INICIALES (WIZARD) ---
    public static function obtenerDatosInit() {
        error_reporting(0);
        $conn = Conexion::conectar();
        
        // A. Generar Comprobante para Kardex (SAxxxx)
        $ultimoSA = "SA0000";
        $res = $conn->query("SELECT ComprobanteEmpresa FROM movimiento_pt WHERE ComprobanteEmpresa LIKE 'SA%' ORDER BY LENGTH(ComprobanteEmpresa) DESC, ComprobanteEmpresa DESC LIMIT 1");
        if ($res && $row = $res->fetch_assoc()) {
            $ultimoSA = $row['ComprobanteEmpresa'];
        }
        $numSA = (int)substr($ultimoSA, 2) + 1;
        $nuevoComprobante = 'SA' . str_pad($numSA, 4, '0', STR_PAD_LEFT);

        // B. Listas para el formulario
        $resProd = $conn->query("SELECT ID_PRODUCTOTERMINADO, NOMBRE, STOCK, PRECIOUNITARIO FROM productoterminado WHERE STOCK > 0 ORDER BY NOMBRE ASC");
        $resCli = $conn->query("SELECT ID_CLIENTE, RAZONSOCIAL, RUC FROM cliente ORDER BY RAZONSOCIAL ASC");

        return [
            'nuevo_comprobante' => $nuevoComprobante,
            'fecha_hoy' => date('Y-m-d'),
            'productos' => $resProd ? $resProd->fetch_all(MYSQLI_ASSOC) : [],
            'clientes' => $resCli ? $resCli->fetch_all(MYSQLI_ASSOC) : []
        ];
    }

    // --- 2. PROCESO DE VENTA (LAS 5 TABLAS) ---
    public static function registrarSalidaCompleta($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction(); // ¡Inicio de la Transacción!

        try {
            // Datos recibidos
            $comprobanteKardex = $datos['comprobante']; // SAxxxx
            $id_cliente = $datos['id_cliente'];
            $id_prod = $datos['id_producto'];
            $cant = (int)$datos['cantidad'];
            $user = $datos['usuario'];
            $fecha = date('Y-m-d');
            $estado_pedido = $datos['estado_pedido'] ?? 'Completado';

            // ---------------------------------------------------------
            // PASO 1: Validar Stock y Obtener Precio (Tabla PRODUCTOTERMINADO)
            // ---------------------------------------------------------
            $stmtProd = $conn->prepare("SELECT NOMBRE, STOCK, PRECIOUNITARIO FROM productoterminado WHERE ID_PRODUCTOTERMINADO = ? FOR UPDATE");
            $stmtProd->bind_param("s", $id_prod);
            $stmtProd->execute();
            $info = $stmtProd->get_result()->fetch_assoc();

            if (!$info) throw new Exception("El producto seleccionado no existe.");
            if ($info['STOCK'] < $cant) throw new Exception("Stock insuficiente. Disponible: " . $info['STOCK']);

            $precioUnitario = (float)$info['PRECIOUNITARIO'];
            $precioTotal = $precioUnitario * $cant;
            $nuevoStock = $info['STOCK'] - $cant;
            $nombreProd = $info['NOMBRE'];

            // ---------------------------------------------------------
            // PASO 2: Crear el Pedido (Tabla PEDIDO)
            // ---------------------------------------------------------
            // Generar ID Pedido (PED001...)
            $resP = $conn->query("SELECT ID_PEDIDO FROM pedido ORDER BY LENGTH(ID_PEDIDO) DESC, ID_PEDIDO DESC LIMIT 1");
            $lastP = "PED000"; 
            if($resP && $r=$resP->fetch_assoc()) $lastP = $r['ID_PEDIDO'];
            $numP = (int)preg_replace('/[^0-9]/', '', $lastP) + 1;
            $nuevoIDPedido = "PED" . str_pad($numP, 3, '0', STR_PAD_LEFT);

            // Insertar: ID_PEDIDO, FECHAPEDIDO, ESTADOPEDIDO, TOTAL
            $sqlPed = "INSERT INTO pedido (ID_PEDIDO, FECHAPEDIDO, ESTADOPEDIDO, TOTAL) VALUES (?, ?, ?, ?)";
            $stmtPed = $conn->prepare($sqlPed);
            $stmtPed->bind_param("sssd", $nuevoIDPedido, $fecha, $estado_pedido, $precioTotal);
            if(!$stmtPed->execute()) throw new Exception("Error al crear el Pedido: " . $stmtPed->error);

            // ---------------------------------------------------------
            // PASO 3: Vincular Cliente (Tabla CLIENTE_PEDIDO)
            // ---------------------------------------------------------
            $sqlCliPed = "INSERT INTO cliente_pedido (ID_PEDIDO, ID_CLIENTE) VALUES (?, ?)";
            $stmtCliPed = $conn->prepare($sqlCliPed);
            $stmtCliPed->bind_param("ss", $nuevoIDPedido, $id_cliente);
            if(!$stmtCliPed->execute()) throw new Exception("Error al vincular Cliente: " . $stmtCliPed->error);

            // ---------------------------------------------------------
            // PASO 4: Detalle de Venta (Tabla DETALLE_PEDIDO)
            // ---------------------------------------------------------
            $sqlDet = "INSERT INTO detalle_pedido (ID_PEDIDO, ID_PRODUCTOTERMINADO, CANTIDAD, PRECIO_UNITARIO, PRECIO_TOTAL) VALUES (?, ?, ?, ?, ?)";
            $stmtDet = $conn->prepare($sqlDet);
            $stmtDet->bind_param("ssidd", $nuevoIDPedido, $id_prod, $cant, $precioUnitario, $precioTotal);
            if(!$stmtDet->execute()) throw new Exception("Error en Detalle del Pedido: " . $stmtDet->error);

            // ---------------------------------------------------------
            // PASO 5: Actualizar Stock y Kardex (PRODUCTOTERMINADO y MOVIMIENTO_PT)
            // ---------------------------------------------------------
            // A. Restar Stock
            $conn->query("UPDATE productoterminado SET STOCK = $nuevoStock WHERE ID_PRODUCTOTERMINADO = '$id_prod'");

            // B. Registrar Movimiento (Salida)
            $sqlMov = "INSERT INTO movimiento_pt (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, TipoMovimiento, Saldo) VALUES (?, ?, ?, ?, ?, 'Salida', ?)";
            $stmtMov = $conn->prepare($sqlMov);
            $stmtMov->bind_param("ssssii", $comprobanteKardex, $fecha, $user, $nombreProd, $cant, $nuevoStock);
            if(!$stmtMov->execute()) throw new Exception("Error al registrar Kardex: " . $stmtMov->error);

            // --- FIN DE OPERACIÓN ---
            $conn->commit();
            return [
                "status" => true, 
                "msg" => "Venta exitosa. Pedido: $nuevoIDPedido | Total: S/. $precioTotal"
            ];

        } catch (Exception $e) {
            $conn->rollback(); // Si falla algo, deshace las 5 tablas
            return ["status" => false, "msg" => "Error Crítico: " . $e->getMessage()];
        }
    }

    // --- 3. CREAR NUEVO CLIENTE (MODAL) ---
    public static function crearNuevoCliente($datos) {
        $conn = Conexion::conectar();
        
        $res = $conn->query("SELECT ID_CLIENTE FROM cliente ORDER BY LENGTH(ID_CLIENTE) DESC, ID_CLIENTE DESC LIMIT 1");
        $last = "C000";
        if($res && $r=$res->fetch_assoc()) $last=$r['ID_CLIENTE'];
        $num = (int)preg_replace('/[^0-9]/', '', $last) + 1;
        $newID = "C" . str_pad($num, 3, '0', STR_PAD_LEFT);
        
        $stmt = $conn->prepare("INSERT INTO cliente (ID_CLIENTE, RAZONSOCIAL, RUC, DIRECCION, TELEFONO, TIPOCLIENTE) VALUES (?, ?, ?, ?, ?, ?)");
        $tipo = "Regular";
        $stmt->bind_param("ssssss", $newID, $datos['razon_social'], $datos['ruc'], $datos['direccion'], $datos['telefono'], $tipo);
        
        if($stmt->execute()) return ["status"=>true, "msg"=>"Cliente registrado ($newID)", "id"=>$newID, "nombre"=>$datos['razon_social']];
        else return ["status"=>false, "msg"=>"Error BD: ".$stmt->error];
    }
}
?>