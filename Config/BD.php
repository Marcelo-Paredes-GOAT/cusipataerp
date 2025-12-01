<?php
class Conexion {
    private static $conexion = null;

    public static function conectar() {
        if (self::$conexion === null) {
            // Ajusta estos datos si tu contraseña de XAMPP no está vacía
            $host = "localhost";
            $user = "root";
            $pass = ""; 
            $dbname = "molcusco4nf"; // Nombre exacto de tu base de datos

            self::$conexion = new mysqli($host, $user, $pass, $dbname);

            if (self::$conexion->connect_error) {
                die("Error de conexión: " . self::$conexion->connect_error);
            }
            self::$conexion->set_charset("utf8");
        }
        return self::$conexion;
    }
}
?>