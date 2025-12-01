<?php
require_once(__DIR__ . '/../Config/BD.php');

class MateriaPrimaModelo {

    // Obtener datos iniciales (Código autogenerado y listas)
    public static function obtenerDatosInit() {
        $conn = Conexion::conectar();
        
        // --- CORRECCIÓN AQUÍ ---
        // Antes ordenábamos por ID_MOVIMIENTO, ahora ordenamos por ComprobanteEmpresa
        // para obtener el último código alfanumérico (ej: MOVIMP0005)
        $sqlCodigo = "SELECT ComprobanteEmpresa FROM movimiento_mp 
                      WHERE ComprobanteEmpresa LIKE 'MOVIMP%' 
                      ORDER BY ComprobanteEmpresa DESC LIMIT 1"; 
        
        $res = $conn->query($sqlCodigo);
        
        $ultimoCodigo = "MOVIMP0000"; // Valor base si es la primera vez
        
        if ($res && $fila = $res->fetch_assoc()) {
            $ultimoCodigo = $fila['ComprobanteEmpresa'];
        }

        // Extraer número y sumar 1
        // Si el código es MOVIMP0001, substr(..., 6) saca el "0001"
        $numero = (int)substr($ultimoCodigo, 6); 
        $nuevoNumero = $numero + 1;
        $nuevoCodigo = "MOVIMP" . str_pad($nuevoNumero, 4, "0", STR_PAD_LEFT);

        // 2. Obtener listas
        $resProductos = $conn->query("SELECT ID_MATERIAPRIMA, NOMBRE, STOCK FROM materiaprima");
        $resProveedores = $conn->query("SELECT ID_PROVEEDOR, RAZONSOCIAL, RUC FROM proveedor");

        $productos = [];
        if ($resProductos) {
            $productos = $resProductos->fetch_all(MYSQLI_ASSOC);
        }

        $proveedores = [];
        if ($resProveedores) {
            $proveedores = $resProveedores->fetch_all(MYSQLI_ASSOC);
        }

        return [
            'nuevo_codigo' => $nuevoCodigo,
            'fecha_hoy' => date('Y-m-d'),
            'productos' => $productos,
            'proveedores' => $proveedores
        ];
    }

    // Registrar el ingreso
    public static function registrarIngreso($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction();

        try {
            // 1. Obtener datos del producto para saber el nombre y stock actual
            $stmtStock = $conn->prepare("SELECT STOCK, NOMBRE FROM materiaprima WHERE ID_MATERIAPRIMA = ?");
            $stmtStock->bind_param("s", $datos['id_producto']);
            $stmtStock->execute();
            $resStock = $stmtStock->get_result();
            $productoData = $resStock->fetch_assoc();
            
            if (!$productoData) {
                throw new Exception("Producto no encontrado.");
            }

            $nombreProducto = $productoData['NOMBRE'];
            $nuevoStock = (int)$productoData['STOCK'] + (int)$datos['cantidad'];

            // 2. Insertar movimiento en historial
            // OJO: Asegúrate que los nombres de columnas coincidan con tu BD
            $sqlMov = "INSERT INTO movimiento_mp 
                       (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Ingreso', ?)";
            
            $stmtMov = $conn->prepare($sqlMov);
            $stmtMov->bind_param("ssssisi", 
                $datos['comprobante'], 
                $datos['fecha'], 
                $datos['usuario'], 
                $nombreProducto, 
                $datos['cantidad'], 
                $datos['nombre_proveedor'], 
                $nuevoStock
            );
            
            if (!$stmtMov->execute()) {
                throw new Exception("Error al guardar historial: " . $stmtMov->error);
            }

            // 3. Actualizar Stock en la tabla maestra
            $sqlUpdate = $conn->prepare("UPDATE materiaprima SET STOCK = ? WHERE ID_MATERIAPRIMA = ?");
            $sqlUpdate->bind_param("is", $nuevoStock, $datos['id_producto']);
            
            if (!$sqlUpdate->execute()) {
                throw new Exception("Error al actualizar stock maestro.");
            }

            $conn->commit();
            return ["status" => true, "msg" => "Ingreso registrado correctamente. Nuevo stock: " . $nuevoStock];

        } catch (Exception $e) {
            $conn->rollback();
            return ["status" => false, "msg" => "Error: " . $e->getMessage()];
        }
    }

    // --- LÓGICA PARA SALIDAS (MOVSMP) ---

    public static function obtenerDatosInitSalida() {
        $conn = Conexion::conectar();
        
        // 1. Generar código MOVSMP (Salida)
        $sqlCodigo = "SELECT ComprobanteEmpresa FROM movimiento_mp 
                      WHERE ComprobanteEmpresa LIKE 'MOVSMP%' 
                      ORDER BY ComprobanteEmpresa DESC LIMIT 1"; 
        
        $res = $conn->query($sqlCodigo);
        $ultimoCodigo = "MOVSMP0000";
        if ($res && $fila = $res->fetch_assoc()) {
            $ultimoCodigo = $fila['ComprobanteEmpresa'];
        }

        $numero = (int)substr($ultimoCodigo, 6); 
        $nuevoNumero = $numero + 1;
        $nuevoCodigo = "MOVSMP" . str_pad($nuevoNumero, 4, "0", STR_PAD_LEFT);

        // 2. Obtener productos (Solo los que tienen stock > 0)
        $resProductos = $conn->query("SELECT ID_MATERIAPRIMA, NOMBRE, STOCK FROM materiaprima WHERE STOCK > 0");

        $productos = [];
        if ($resProductos) {
            $productos = $resProductos->fetch_all(MYSQLI_ASSOC);
        }

        return [
            'nuevo_codigo' => $nuevoCodigo,
            'fecha_hoy' => date('Y-m-d'),
            'productos' => $productos
        ];
    }

    public static function registrarSalida($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction();

        try {
            // 1. Verificar Stock Actual
            $stmtStock = $conn->prepare("SELECT STOCK, NOMBRE FROM materiaprima WHERE ID_MATERIAPRIMA = ? FOR UPDATE");
            $stmtStock->bind_param("s", $datos['id_producto']);
            $stmtStock->execute();
            $resStock = $stmtStock->get_result();
            $productoData = $resStock->fetch_assoc();
            
            if (!$productoData) throw new Exception("Producto no encontrado.");

            $stockActual = (int)$productoData['STOCK'];
            $cantidadSalida = (int)$datos['cantidad'];
            $nombreProducto = $productoData['NOMBRE'];

            // VALIDACIÓN CRÍTICA
            if ($stockActual < $cantidadSalida) {
                throw new Exception("Stock insuficiente. Tienes $stockActual y quieres sacar $cantidadSalida.");
            }

            $nuevoStock = $stockActual - $cantidadSalida;

            // 2. Insertar movimiento (Tipo: Salida)
            // Nota: En 'Proveedor' guardamos el 'Destino' (ej: Producción) para tener trazabilidad
            $sqlMov = "INSERT INTO movimiento_mp 
                       (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Salida', ?)";
            
            $stmtMov = $conn->prepare($sqlMov);
            $stmtMov->bind_param("ssssisi", 
                $datos['comprobante'], 
                $datos['fecha'], 
                $datos['usuario'], 
                $nombreProducto, 
                $cantidadSalida, 
                $datos['destino'], // Aquí va el destino/área
                $nuevoStock
            );
            
            if (!$stmtMov->execute()) throw new Exception("Error al guardar historial: " . $stmtMov->error);

            // 3. Actualizar Stock (Restar)
            $sqlUpdate = $conn->prepare("UPDATE materiaprima SET STOCK = ? WHERE ID_MATERIAPRIMA = ?");
            $sqlUpdate->bind_param("is", $nuevoStock, $datos['id_producto']);
            $sqlUpdate->execute();

            $conn->commit();
            return ["status" => true, "msg" => "Salida registrada. Nuevo stock: " . $nuevoStock];

        } catch (Exception $e) {
            $conn->rollback();
            return ["status" => false, "msg" => "Error: " . $e->getMessage()];
        }
    }
}
?>  