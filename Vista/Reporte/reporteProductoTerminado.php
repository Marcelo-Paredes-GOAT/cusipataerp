<?php
session_start();

// 1. Verificación de Seguridad
if (!isset($_SESSION['usuario'])) {
    header("Location: ../Archivo/login.php"); 
    exit();
}

// 2. Incluir la conexión a la Base de Datos
include_once '../../Config/BD.php';

// --- Lógica del Reporte ---
$fecha_ini = $_POST['fecha_ini'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$datos_reporte = [];

// 👉 Si el usuario presionó "Almacén Producto Terminado"
if (isset($_POST['mostrar_todo'])) {

    // Consulta a 'movimiento_pt'
    $sql = "SELECT 
                ComprobanteEmpresa, 
                Producto, 
                Cantidad
            FROM 
                movimiento_pt
            WHERE 
                TipoMovimiento = 'Entrada'
            ORDER BY Fecha ASC";

    $resultado = $conn->query($sql);

    while ($fila = $resultado->fetch_assoc()) {
        $datos_reporte[] = [
            'nro_comprobante' => $fila['ComprobanteEmpresa'],
            'nombre_producto' => $fila['Producto'],
            'cantidad' => $fila['Cantidad']
        ];
    }
}

// 👉 Si el usuario seleccionó fechas
elseif ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($fecha_ini) && !empty($fecha_fin)) {

    $sql = "SELECT 
                ComprobanteEmpresa, 
                Producto, 
                Cantidad
            FROM 
                movimiento_pt
            WHERE 
                Fecha BETWEEN ? AND ?
                AND TipoMovimiento = 'Entrada'
            ORDER BY Fecha ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $fecha_ini, $fecha_fin);
    $stmt->execute();
    $resultado = $stmt->get_result();

    while ($fila = $resultado->fetch_assoc()) {
        $datos_reporte[] = [
            'nro_comprobante' => $fila['ComprobanteEmpresa'],
            'nombre_producto' => $fila['Producto'],
            'cantidad' => $fila['Cantidad']
        ];
    }

    $stmt->close();
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale-1.0">
    <title>Reporte de Producto Terminado - Cusipata ERP</title>
    <link rel="stylesheet" href="../../css/estilos.css">
</head>

<body>

    <?php include_once '../Includes/header.php'; ?>

    <main class="main-content">

        <div class="report-wrapper">
        
            <h1 class="report-title">Reporte de Almacén de Producto Terminado</h1>
            
            <form action="reporteProductoTerminado.php" method="POST" class="report-form-filters">
                
                <div class="filter-group">
                    <label for="fecha_ini">Seleccione Fecha Inicial</label>
                    <input type="date" id="fecha_ini" name="fecha_ini" value="<?= htmlspecialchars($fecha_ini) ?>">
                </div>
                
                <div class="filter-group">
                    <label for="fecha_fin">Seleccione Fecha Final</label>
                    <input type="date" id="fecha_fin" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin) ?>">
                </div>
                
                <div class="filter-group-buttons">
                    <button type="submit" name="mostrar_todo" value="1" class="btn btn-static">
                        Almacén Producto Terminado
                    </button>

                    <button type="submit" class="btn btn-primary">Reportar</button>
                </div>
            </form>

            <div class="report-table-container">
                <table class="report-table">
                    <thead>
                        <tr>
                            <th>Numero Comprobante</th>
                            <th>Producto</th>
                            <th>Cantidad</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (empty($datos_reporte)) {
                            if ($_SERVER["REQUEST_METHOD"] == "POST") {
                                echo "<tr><td colspan='3'>No se encontraron registros.</td></tr>";
                            } else {
                                echo "<tr><td colspan='3'>Seleccione un rango de fechas o haga clic en “Almacén Producto Terminado”.</td></tr>";
                            }
                        } else {
                            foreach ($datos_reporte as $fila) {
                                echo "<tr>";
                                echo "<td>" . htmlspecialchars($fila['nro_comprobante']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['nombre_producto']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['cantidad']) . "</td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>

        </div> 
    </main>

    <?php
    // Cerramos la conexión ANTES de incluir el footer
    $conn->close();
    
    // Footer
    include_once '../Includes/footer.php';
    ?>
</body>
</html>
