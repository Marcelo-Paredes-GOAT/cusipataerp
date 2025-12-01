<?php
require_once(__DIR__ . "/../Config/BD.php");

class ProveedorModelo {
    public static function buscarProveedores($termino = "") {
        global $conn;
        $termino = trim($termino);

        if ($termino == "") {
            $sql = "SELECT * FROM proveedor";
            $stmt = $conn->prepare($sql);
        } else {
            $sql = "SELECT * FROM proveedor WHERE ID_PROVEEDOR LIKE ? OR NOMBRE LIKE ?";
            $stmt = $conn->prepare($sql);
            $like = "%$termino%";
            $stmt->bind_param("ss", $like, $like);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        return $result;
    }
}
?>
