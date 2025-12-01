<?php
require_once(__DIR__ . "/../Config/BD.php");

class ProveedorModelo {

    // Buscar proveedores (Ya lo tenías, lo mantengo)
    public static function buscarProveedores($termino = "") {
        $conn = Conexion::conectar();
        $termino = trim($termino);
        if ($termino == "") {
            $sql = "SELECT * FROM proveedor";
            $stmt = $conn->prepare($sql);
        } else {
            $sql = "SELECT * FROM proveedor WHERE RAZONSOCIAL LIKE ? OR RUC LIKE ?";
            $term = "%$termino%";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param("ss", $term, $term);
        }
        $stmt->execute();
        return $stmt->get_result();
    }

    // --- NUEVO: Registrar Proveedor ---
    public static function registrar($datos) {
        $conn = Conexion::conectar();
        
        // 1. Generar ID Automático (Ej: PROV001)
        $sqlID = "SELECT ID_PROVEEDOR FROM proveedor ORDER BY ID_PROVEEDOR DESC LIMIT 1";
        $resID = $conn->query($sqlID);
        $ultimoID = "PROV000";
        if($row = $resID->fetch_assoc()) {
            $ultimoID = $row['ID_PROVEEDOR'];
        }
        $num = (int)substr($ultimoID, 4); 
        $nuevoID = "PROV" . str_pad($num + 1, 3, "0", STR_PAD_LEFT);

        // 2. Insertar
        $sql = "INSERT INTO proveedor (ID_PROVEEDOR, RAZONSOCIAL, RUC, DIRECCION, TELEFONO, CORREO, TIPODEPROVEEDOR) 
                VALUES (?, ?, ?, ?, ?, ?, ?)";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sssssss", 
            $nuevoID,
            $datos['razon_social'],
            $datos['ruc'],
            $datos['direccion'],
            $datos['telefono'],
            $datos['correo'],
            $datos['tipo']
        );

        if($stmt->execute()) {
            return ["status" => true, "msg" => "Proveedor registrado exitosamente", "id" => $nuevoID, "nombre" => $datos['razon_social']];
        } else {
            return ["status" => false, "msg" => "Error al registrar: " . $stmt->error];
        }
    }
}
?>