<?php
require_once(__DIR__ . '/../Config/BD.php');

class EnvaseModelo {

    // --- 1. OBTENER DATOS PARA EL WIZARD ---
    public static function obtenerDatosInit() {
        error_reporting(0); // Ocultar warnings visuales
        
        $conn = Conexion::conectar();
        
        // Generar MOVIEM...
        $sqlCodigo = "SELECT ComprobanteEmpresa FROM movimiento_em 
                      WHERE ComprobanteEmpresa LIKE 'MOVIEM%' 
                      ORDER BY LENGTH(ComprobanteEmpresa) DESC, ComprobanteEmpresa DESC LIMIT 1"; 
        
        $res = $conn->query($sqlCodigo);
        
        // Si falla la tabla movimiento_em
        if ($res === false) {
            return ["error" => "Error SQL (Tabla Movimientos): " . $conn->error];
        }

        $ultimoCodigo = "MOVIEM0000";
        if ($fila = $res->fetch_assoc()) {
            $ultimoCodigo = $fila['ComprobanteEmpresa'];
        }

        $numero = (int)substr($ultimoCodigo, 6);
        $nuevoCodigo = "MOVIEM" . str_pad($numero + 1, 4, "0", STR_PAD_LEFT);

        // Listas
        $resEnvases = $conn->query("SELECT ID_ENVASE, NOMBRE, STOCK FROM envase");
        $resProveedores = $conn->query("SELECT ID_PROVEEDOR, RAZONSOCIAL FROM proveedor");

        return [
            'nuevo_codigo' => $nuevoCodigo,
            'fecha_hoy' => date('Y-m-d'),
            'envases' => $resEnvases ? $resEnvases->fetch_all(MYSQLI_ASSOC) : [],
            'proveedores' => $resProveedores ? $resProveedores->fetch_all(MYSQLI_ASSOC) : []
        ];
    }

    // --- 2. REGISTRAR INGRESO ---
    public static function registrarIngreso($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction();

        try {
            $stmtStock = $conn->prepare("SELECT STOCK, NOMBRE FROM envase WHERE ID_ENVASE = ?");
            $stmtStock->bind_param("s", $datos['id_envase']);
            $stmtStock->execute();
            $res = $stmtStock->get_result();
            $envaseData = $res->fetch_assoc();
            
            if (!$envaseData) throw new Exception("Envase no encontrado (ID: {$datos['id_envase']})");

            $nombreEnvase = $envaseData['NOMBRE'];
            $nuevoStock = (int)$envaseData['STOCK'] + (int)$datos['cantidad'];

            $sqlMov = "INSERT INTO movimiento_em 
                       (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Ingreso', ?)";
            
            $stmtMov = $conn->prepare($sqlMov);
            $stmtMov->bind_param("ssssisi", 
                $datos['comprobante'], 
                $datos['fecha'], 
                $datos['usuario'], 
                $nombreEnvase, 
                $datos['cantidad'], 
                $datos['nombre_proveedor'], 
                $nuevoStock
            );
            
            if (!$stmtMov->execute()) throw new Exception("Error insertando movimiento: " . $stmtMov->error);

            $sqlUpdate = $conn->prepare("UPDATE envase SET STOCK = ? WHERE ID_ENVASE = ?");
            $sqlUpdate->bind_param("is", $nuevoStock, $datos['id_envase']);
            $sqlUpdate->execute();

            $conn->commit();
            return ["status" => true, "msg" => "Ingreso registrado. Nuevo stock: " . $nuevoStock];

        } catch (Exception $e) {
            $conn->rollback();
            return ["status" => false, "msg" => "Error: " . $e->getMessage()];
        }
    }

    // --- 3. CREAR NUEVO ENVASE (CORREGIDO Y BLINDADO) ---
    public static function crearEnvase($datos) {
        // Desactivamos errores en pantalla para capturarlos nosotros
        ini_set('display_errors', 0);
        
        $conn = Conexion::conectar();
        
        try {
            // A) Generar ID Inteligente
            // Ordenamos por longitud y valor para que E100 > E99
            $sqlID = "SELECT ID_ENVASE FROM envase ORDER BY LENGTH(ID_ENVASE) DESC, ID_ENVASE DESC LIMIT 1";
            $resID = $conn->query($sqlID);
            
            if ($resID === false) throw new Exception("Error consultando IDs: " . $conn->error);

            $ultimoID = "E000"; 
            if ($row = $resID->fetch_assoc()) {
                $ultimoID = $row['ID_ENVASE'];
            }
            
            // Extraer solo números de forma segura
            $num = (int)preg_replace('/[^0-9]/', '', $ultimoID); 
            $nuevoID = "E" . str_pad($num + 1, 3, "0", STR_PAD_LEFT);

            // B) Insertar
            // ⚠️ IMPORTANTE: Verifica que en tu BD la columna sea 'ID_PROVEEDOR'.
            // Si la llamaste solo 'PROVEEDOR', cambia 'ID_PROVEEDOR' por 'PROVEEDOR' en la línea de abajo.
            $sql = "INSERT INTO envase (ID_ENVASE, NOMBRE, STOCK, ID_PROVEEDOR) VALUES (?, ?, ?, ?)";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) throw new Exception("Error preparando SQL: " . $conn->error);

            $stmt->bind_param("ssis", $nuevoID, $datos['nombre'], $datos['stock'], $datos['id_proveedor']);

            if (!$stmt->execute()) {
                // Si falla (ej: ID duplicado o foreign key), lanzamos el error exacto
                throw new Exception("Error al guardar en BD: " . $stmt->error);
            }

            return [
                "status" => true, 
                "msg" => "Envase creado ($nuevoID)", 
                "id" => $nuevoID, 
                "nombre" => $datos['nombre'],
                "stock" => $datos['stock']
            ];

        } catch (Exception $e) {
            // Devolvemos el error en formato JSON limpio
            return ["status" => false, "msg" => $e->getMessage()];
        }
    }

    // --- 4. OBTENER DATOS PARA SALIDA (WIZARD) ---
    public static function obtenerDatosInitSalida() {
        error_reporting(0);
        $conn = Conexion::conectar();
        
        // A) Generar código MOVSEM (Salida)
        $sqlCodigo = "SELECT ComprobanteEmpresa FROM movimiento_em 
                      WHERE ComprobanteEmpresa LIKE 'MOVSEM%' 
                      ORDER BY LENGTH(ComprobanteEmpresa) DESC, ComprobanteEmpresa DESC LIMIT 1"; 
        
        $res = $conn->query($sqlCodigo);
        
        $ultimoCodigo = "MOVSEM0000";
        if ($res && $fila = $res->fetch_assoc()) {
            $ultimoCodigo = $fila['ComprobanteEmpresa'];
        }

        $numero = (int)substr($ultimoCodigo, 6); 
        $nuevoCodigo = "MOVSEM" . str_pad($numero + 1, 4, "0", STR_PAD_LEFT);

        // B) Obtener Envases (Solo los que tienen stock > 0)
        $resEnvases = $conn->query("SELECT ID_ENVASE, NOMBRE, STOCK FROM envase WHERE STOCK > 0");

        return [
            'nuevo_codigo' => $nuevoCodigo,
            'fecha_hoy' => date('Y-m-d'),
            'envases' => $resEnvases ? $resEnvases->fetch_all(MYSQLI_ASSOC) : []
        ];
    }

    // --- 5. REGISTRAR SALIDA ---
    public static function registrarSalida($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction();

        try {
            // A) Verificar Stock Actual y Bloquear Fila
            $stmtStock = $conn->prepare("SELECT STOCK, NOMBRE FROM envase WHERE ID_ENVASE = ? FOR UPDATE");
            $stmtStock->bind_param("s", $datos['id_envase']);
            $stmtStock->execute();
            $res = $stmtStock->get_result();
            $envaseData = $res->fetch_assoc();
            
            if (!$envaseData) throw new Exception("Envase no encontrado.");

            $nombreEnvase = $envaseData['NOMBRE'];
            $stockActual = (int)$envaseData['STOCK'];
            $cantidadSalida = (int)$datos['cantidad'];

            // VALIDACIÓN: No sacar más de lo que hay
            if ($stockActual < $cantidadSalida) {
                throw new Exception("Stock insuficiente. Disponible: $stockActual");
            }

            $nuevoStock = $stockActual - $cantidadSalida;

            // B) Insertar movimiento (Tipo: Salida)
            // En 'Proveedor' guardamos el 'Destino' para trazabilidad
            $sqlMov = "INSERT INTO movimiento_em 
                       (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, Proveedor, TipoMovimiento, Saldo) 
                       VALUES (?, ?, ?, ?, ?, ?, 'Salida', ?)";
            
            $stmtMov = $conn->prepare($sqlMov);
            $stmtMov->bind_param("ssssisi", 
                $datos['comprobante'], 
                $datos['fecha'], 
                $datos['usuario'], 
                $nombreEnvase, 
                $cantidadSalida, 
                $datos['destino'], // Área de destino
                $nuevoStock
            );
            
            if (!$stmtMov->execute()) throw new Exception("Error guardando historial: " . $stmtMov->error);

            // C) Actualizar Stock (Restar)
            $sqlUpdate = $conn->prepare("UPDATE envase SET STOCK = ? WHERE ID_ENVASE = ?");
            $sqlUpdate->bind_param("is", $nuevoStock, $datos['id_envase']);
            $sqlUpdate->execute();

            $conn->commit();
            return ["status" => true, "msg" => "Salida registrada. Stock restante: " . $nuevoStock];

        } catch (Exception $e) {
            $conn->rollback();
            return ["status" => false, "msg" => "Error: " . $e->getMessage()];
        }
    }
}


?>