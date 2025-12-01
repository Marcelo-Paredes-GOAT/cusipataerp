<?php
require_once(__DIR__ . '/../Config/BD.php');

class ProductoTerminadoModelo {

    // 1. OBTENER DATOS INICIALES
    public static function obtenerDatosInit() {
        error_reporting(0); // Evitar que warnings rompan el JSON
        $conn = Conexion::conectar();
        
        // A. Generar Comprobante (PRODxxxx)
        // Buscamos el último comprobante PROD
        $sqlComp = "SELECT ComprobanteEmpresa FROM movimiento_pt 
                    WHERE ComprobanteEmpresa LIKE 'PROD%' 
                    ORDER BY LENGTH(ComprobanteEmpresa) DESC, ComprobanteEmpresa DESC LIMIT 1";
        
        $res = $conn->query($sqlComp);
        $ultimo = "PROD0000";
        
        if ($res && $row = $res->fetch_assoc()) {
            $ultimo = $row['ComprobanteEmpresa'];
        }
        
        $num = (int)substr($ultimo, 4) + 1;
        $nuevoComprobante = 'PROD' . str_pad($num, 4, '0', STR_PAD_LEFT);

        // B. Listas para los Selects
        $resProd = $conn->query("SELECT ID_PRODUCTOTERMINADO, NOMBRE, STOCK FROM productoterminado");
        $resEnvases = $conn->query("SELECT ID_ENVASE, NOMBRE FROM envase");

        return [
            'nuevo_comprobante' => $nuevoComprobante,
            'fecha_hoy' => date('Y-m-d'),
            'productos' => $resProd ? $resProd->fetch_all(MYSQLI_ASSOC) : [],
            'envases' => $resEnvases ? $resEnvases->fetch_all(MYSQLI_ASSOC) : []
        ];
    }

    // 2. REGISTRAR INGRESO (WIZARD)
    public static function registrarIngreso($datos) {
        $conn = Conexion::conectar();
        $conn->begin_transaction();

        try {
            $comp = $datos['comprobante'];
            $id_prod = $datos['id_producto'];
            $cant = (int)$datos['cantidad'];
            $user = $datos['usuario'];
            $fecha = date('Y-m-d');
            
            // Datos opcionales
            $venc = !empty($datos['vencimiento']) ? $datos['vencimiento'] : null;
            $estado = !empty($datos['estado']) ? $datos['estado'] : 'Disponible';

            // A. Verificar Producto y obtener datos actuales
            $stmt = $conn->prepare("SELECT NOMBRE, STOCK FROM productoterminado WHERE ID_PRODUCTOTERMINADO = ?");
            $stmt->bind_param("s", $id_prod);
            $stmt->execute();
            $res = $stmt->get_result();
            $info = $res->fetch_assoc();

            if (!$info) throw new Exception("Producto no encontrado (ID: $id_prod)");

            // B. Calcular Nuevo Saldo
            $nuevoSaldoPT = $info['STOCK'] + $cant;

            // C. Insertar MOVIMIENTO
            $sqlMovPT = "INSERT INTO movimiento_pt (ComprobanteEmpresa, Fecha, UsuarioRegistrando, Producto, Cantidad, TipoMovimiento, Saldo) 
                         VALUES (?, ?, ?, ?, ?, 'Ingreso', ?)";
            $stmt1 = $conn->prepare($sqlMovPT);
            if (!$stmt1) throw new Exception("Error SQL Movimiento: " . $conn->error);
            
            $stmt1->bind_param("ssssii", $comp, $fecha, $user, $info['NOMBRE'], $cant, $nuevoSaldoPT);
            if (!$stmt1->execute()) throw new Exception("Error al guardar movimiento: " . $stmt1->error);

            // D. Actualizar Stock Maestro
            // Nota: Si tus columnas son diferentes, ajusta aquí. Asumo: STOCK, FECHAVENCIMIENTO, ESTADO
            $stmtUpd = $conn->prepare("UPDATE productoterminado SET STOCK = ?, FECHAVENCIMIENTO = ?, ESTADO = ? WHERE ID_PRODUCTOTERMINADO = ?");
            if (!$stmtUpd) throw new Exception("Error SQL Update: " . $conn->error);

            $stmtUpd->bind_param("isss", $nuevoSaldoPT, $venc, $estado, $id_prod);
            if (!$stmtUpd->execute()) throw new Exception("Error al actualizar stock.");

            $conn->commit();
            return ["status" => true, "msg" => "Ingreso registrado correctamente. Stock actual: $nuevoSaldoPT"];

        } catch (Throwable $e) {
            $conn->rollback();
            return ["status" => false, "msg" => "Error: " . $e->getMessage()];
        }
    }

    // 3. CREAR NUEVO PRODUCTO (MODAL) - AQUÍ ESTABA EL ERROR
    public static function crearProducto($datos) {
        // Desactivar errores visuales
        error_reporting(0);
        ini_set('display_errors', 0);
        
        $conn = Conexion::conectar();

        try {
            // A. Generar ID Automático (PT001...)
            // Usamos lógica robusta de longitud para evitar error PT9 vs PT10
            $resID = $conn->query("SELECT ID_PRODUCTOTERMINADO FROM productoterminado ORDER BY LENGTH(ID_PRODUCTOTERMINADO) DESC, ID_PRODUCTOTERMINADO DESC LIMIT 1");
            
            $lastID = "PT000";
            if ($resID && $row = $resID->fetch_assoc()) {
                $lastID = $row['ID_PRODUCTOTERMINADO'];
            }
            
            // Extraer números
            $num = (int)preg_replace('/[^0-9]/', '', $lastID) + 1;
            $newID = "PT" . str_pad($num, 3, '0', STR_PAD_LEFT);

            // B. Insertar
            // Verifica que 'PRECIOUNITARIO' exista en tu tabla. Si se llama 'PRECIO', cámbialo aquí.
            $sql = "INSERT INTO productoterminado (ID_PRODUCTOTERMINADO, NOMBRE, STOCK, PRECIOUNITARIO, ID_ENVASE, ESTADO) 
                    VALUES (?, ?, 0, ?, ?, 'Disponible')";
            
            $stmt = $conn->prepare($sql);
            if (!$stmt) {
                // Esto captura si escribiste mal el nombre de una columna
                throw new Exception("Error preparando SQL (Verifica columnas): " . $conn->error);
            }
            
            $precio = (float)$datos['precio'];
            
            // Bind: s=string, s=string, d=double, s=string
            $stmt->bind_param("ssds", $newID, $datos['nombre'], $precio, $datos['id_envase']);
            
            if (!$stmt->execute()) {
                throw new Exception("Error al insertar en BD: " . $stmt->error);
            }

            return [
                "status" => true, 
                "msg" => "Producto creado exitosamente ($newID)", 
                "id" => $newID, 
                "nombre" => $datos['nombre']
            ];

        } catch (Throwable $e) {
            return ["status" => false, "msg" => "Error Servidor: " . $e->getMessage()];
        }
    }
}
?>