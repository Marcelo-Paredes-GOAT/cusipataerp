<?php
session_start();
if (!isset($_SESSION['usuario'])) { header("Location: ../Archivo/login.php"); exit(); }

include_once '../../Config/BD.php';
$conn = Conexion::conectar();

$fecha_ini = $_POST['fecha_ini'] ?? '';
$fecha_fin = $_POST['fecha_fin'] ?? '';
$datos_reporte = [];
$titulo_reporte = "Historial de Movimientos";

// 1. STOCK ACTUAL
if (isset($_POST['mostrar_todo'])) {
    $titulo_reporte = "Stock Actual en Almacén";
    $sql = "SELECT ID_MATERIAPRIMA, NOMBRE, STOCK FROM materiaprima ORDER BY NOMBRE ASC";
    $resultado = $conn->query($sql);
    if ($resultado) {
        while ($fila = $resultado->fetch_assoc()) {
            $datos_reporte[] = [
                'col1' => $fila['ID_MATERIAPRIMA'],
                'col2' => '---',
                'col3' => $fila['NOMBRE'],
                'col4' => $fila['STOCK'],
                'col5' => $fila['STOCK']
            ];
        }
    }
}
// 2. HISTORIAL
elseif ($_SERVER["REQUEST_METHOD"] == "POST" && !empty($fecha_ini) && !empty($fecha_fin)) {
    $titulo_reporte = "Movimientos del $fecha_ini al $fecha_fin";
    $sql = "SELECT ComprobanteEmpresa, Fecha, Producto, Cantidad, Saldo, TipoMovimiento
            FROM movimiento_mp WHERE Fecha BETWEEN ? AND ? ORDER BY Fecha ASC";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $fecha_ini, $fecha_fin);
    $stmt->execute();
    $res = $stmt->get_result();
    while ($fila = $res->fetch_assoc()) {
        $cant = $fila['Cantidad'];
        if ($fila['TipoMovimiento'] === 'Salida') $cant = "-" . $cant;
        $datos_reporte[] = [
            'col1' => $fila['ComprobanteEmpresa'],
            'col2' => $fila['Fecha'],
            'col3' => $fila['Producto'],
            'col4' => $cant,
            'col5' => $fila['Saldo']
        ];
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Reporte Materia Prima</title>
    <link rel="stylesheet" href="../../css/estilos.css">
    <style>
        .report-container { max-width: 950px; margin: 2rem auto; background: white; padding: 2rem; border-radius: 12px; box-shadow: 0 4px 10px rgba(0,0,0,0.1); }
        .filter-section { display: flex; gap: 10px; align-items: flex-end; margin-bottom: 2rem; background: #f9fafb; padding: 1.5rem; border-radius: 8px; }
        .form-group { display: flex; flex-direction: column; }
        table { width: 100%; border-collapse: collapse; margin-top: 1rem; }
        th, td { padding: 12px; border-bottom: 1px solid #eee; text-align: left; }
        th { background-color: #f3f4f6; color: var(--blue); }
        .badge-stock { background: #dbeafe; color: #1e40af; padding: 4px 8px; border-radius: 4px; font-weight: bold; font-size: 0.8rem; }
        .text-red { color: #dc2626; font-weight: bold; }
        .text-green { color: #16a34a; font-weight: bold; }
        
        /* Estilo del Buscador en Tabla */
        .table-search { width: 100%; padding: 10px 15px; margin-bottom: 10px; border: 2px solid #e5e7eb; border-radius: 8px; font-size: 1rem; }
        .table-search:focus { border-color: var(--blue); outline: none; }
    </style>
</head>
<body>
    <?php include_once '../Includes/header.php'; ?>

    <main class="main-content">
        <div class="report-container">
            <h2 style="color:var(--dark); margin-bottom:0.5rem;">Reporte: Materia Prima</h2>
            <p style="color:#666; margin-bottom:1.5rem;"><strong>Viendo:</strong> <?= $titulo_reporte ?></p>

            <form method="POST" class="filter-section">
                <div class="form-group">
                    <label>Desde:</label>
                    <input type="date" name="fecha_ini" value="<?= htmlspecialchars($fecha_ini) ?>" class="input-date">
                </div>
                <div class="form-group">
                    <label>Hasta:</label>
                    <input type="date" name="fecha_fin" value="<?= htmlspecialchars($fecha_fin) ?>" class="input-date">
                </div>
                <button type="submit" class="btn btn-primary">🔍 Filtrar Historial</button>
                <button type="submit" name="mostrar_todo" class="btn btn-secondary">📋 Mostrar Stock Actual</button>
            </form>

            <?php if (!empty($datos_reporte)): ?>
                <input type="text" id="buscador" class="table-search" placeholder="🔎 Escribe para filtrar (Ej: Azúcar, MP001)...">
            <?php endif; ?>

            <div class="table-responsive">
                <table id="tablaReporte">
                    <thead>
                        <tr>
                            <th>Comprobante / ID</th>
                            <th>Fecha</th>
                            <th>Producto</th>
                            <th>Movimiento</th>
                            <th>Saldo (Stock)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        if (empty($datos_reporte)) {
                            echo "<tr><td colspan='5' style='text-align:center; color:#888; padding:20px;'>Sin datos seleccionados.</td></tr>";
                        } else {
                            foreach ($datos_reporte as $fila) {
                                $claseCant = (strpos($fila['col4'], '-') !== false) ? 'text-red' : 'text-green';
                                echo "<tr>";
                                echo "<td><span class='badge-stock'>" . htmlspecialchars($fila['col1']) . "</span></td>";
                                echo "<td>" . htmlspecialchars($fila['col2']) . "</td>";
                                echo "<td>" . htmlspecialchars($fila['col3']) . "</td>";
                                echo "<td class='$claseCant'>" . htmlspecialchars($fila['col4']) . "</td>";
                                echo "<td><strong>" . htmlspecialchars($fila['col5']) . "</strong></td>";
                                echo "</tr>";
                            }
                        }
                        ?>
                    </tbody>
                </table>
            </div>
        </div> 
    </main>

    <?php if (isset($conn) && $conn) { $conn->close(); } include_once '../Includes/footer.php'; ?>

    <script>
    // Script de filtrado rápido
    const input = document.getElementById('buscador');
    if(input){
        input.addEventListener('keyup', function() {
            const filter = this.value.toLowerCase();
            const rows = document.querySelectorAll('#tablaReporte tbody tr');
            
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(filter) ? '' : 'none';
            });
        });
    }
    </script>
</body>
</html>