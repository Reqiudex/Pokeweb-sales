<?php
session_start();
include 'backend/db.php';

// Verificar rol de cajero
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'cajero') {
    header("Location: login.php");
    exit();
}

// Obtener el ID del vendedor (cajero actual)
$id_vendedor = $_SESSION['id_usuario'];

// Inicializar parámetros
$params = ["i", $id_vendedor]; // Siempre incluye el tipo y el ID del vendedor

// Construir la consulta base para obtener las ventas agrupadas
$query = "SELECT 
            DATE(v.fecha) as fecha_venta,
            v.id_comprador,
            u.nombre as nombre_cliente,
            u.correo as correo_cliente,
            COUNT(DISTINCT v.id_venta) as cantidad_ventas,
            SUM(v.total) as total_ventas,
            COUNT(v.id_producto) as cantidad_productos
          FROM ventas v
          JOIN usuarios u ON v.id_comprador = u.id_usuario
          WHERE v.id_vendedor = ?";

// Aplicar filtros si existen
if (isset($_GET['fecha_inicio']) && !empty($_GET['fecha_inicio'])) {
    $query .= " AND DATE(v.fecha) >= ?";
    $params[0] .= "s";
    $params[] = $_GET['fecha_inicio'];
}

if (isset($_GET['fecha_fin']) && !empty($_GET['fecha_fin'])) {
    $query .= " AND DATE(v.fecha) <= ?";
    $params[0] .= "s";
    $params[] = $_GET['fecha_fin'];
}

$query .= " GROUP BY DATE(v.fecha), v.id_comprador, u.nombre, u.correo ORDER BY fecha_venta DESC";

// Preparar y ejecutar la consulta
$stmt = $conn->prepare($query);

// Vincular parámetros dinámicamente
if (count($params) > 1) { // Cambiado a >1 porque siempre tenemos al menos el ID
    $stmt->bind_param(...$params);
}

$stmt->execute();
$result = $stmt->get_result();
$ventas_agrupadas = $result->fetch_all(MYSQLI_ASSOC);

// Calcular total de ventas
$total_ventas = 0;
foreach ($ventas_agrupadas as $venta) {
    $total_ventas += $venta['total_ventas'];
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas - Cajero</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --success-color: #2ecc71;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f5f5;
            color: #333;
            line-height: 1.6;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        h1,
        h2,
        h3 {
            color: var(--dark-color);
            margin-bottom: 20px;
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        .user-info {
            text-align: right;
        }

        .role-badge {
            display: inline-block;
            padding: 5px 10px;
            background-color: var(--primary-color);
            color: white;
            border-radius: 20px;
            font-size: 14px;
            font-weight: bold;
        }

        .total-display {
            font-size: 20px;
            font-weight: bold;
            text-align: right;
            margin: 20px 0;
            padding: 15px;
            background-color: #f8f9fa;
            border-radius: 5px;
        }

        .back-link {
            display: inline-block;
            padding: 10px 20px;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            margin-top: 20px;
        }

        .back-link:hover {
            background-color: var(--secondary-color);
        }

        .filters {
            display: flex;
            gap: 15px;
            margin-bottom: 20px;
            flex-wrap: wrap;
        }

        .filter-group {
            flex: 1;
            min-width: 200px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }

        .btn {
            padding: 10px 15px;
            background-color: var(--primary-color);
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }

        .btn:hover {
            background-color: var(--secondary-color);
        }

        .btn-reset {
            background-color: var(--accent-color);
        }

        .btn-reset:hover {
            background-color: #c0392b;
        }

        /* Estilo mejorado para el acordeón de ventas */
        .ventas-container {
            margin-top: 20px;
        }

        .venta-item {
            margin-bottom: 15px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            border: 1px solid #ddd;
        }

        .venta-header {
            background-color: white;
            padding: 15px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            cursor: pointer;
            transition: background-color 0.3s;
        }

        .venta-header:hover {
            background-color: #f8f9fa;
        }

        .venta-header.active {
            background-color: #e6f7ff;
            border-bottom: 1px solid #ddd;
        }

        .venta-info {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            align-items: center;
        }

        .venta-info-item {
            display: flex;
            flex-direction: column;
        }

        .venta-info-label {
            font-size: 12px;
            color: #666;
        }

        .venta-info-value {
            font-weight: bold;
            color: var(--dark-color);
        }

        .venta-total {
            font-weight: bold;
            color: var(--success-color);
            font-size: 18px;
        }

        .venta-detalle {
            display: none;
            background-color: #f8f9fa;
            padding: 15px;
            border-top: 1px solid #eee;
        }

        .cliente-info {
            margin-bottom: 15px;
            padding: 10px;
            background-color: #e9ecef;
            border-radius: 5px;
        }

        .cliente-info strong {
            color: var(--dark-color);
        }

        .productos-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        .productos-table th {
            background-color: var(--secondary-color);
            color: white;
            padding: 10px;
            text-align: left;
        }

        .productos-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .productos-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .no-ventas {
            text-align: center;
            padding: 30px;
            color: #666;
            background-color: #f8f9fa;
            border-radius: 8px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .venta-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }

            .venta-total {
                align-self: flex-end;
            }
        }
    </style>
</head>


<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Historial de Ventas - Cajero</title>
    <style>
        /* [Estilos CSS anteriores se mantienen igual] */
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Historial de Ventas</h1>
            <div class="user-info">
                <span class="role-badge">Cajero: <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            </div>
        </div>

        <form method="GET" class="filters">
            <div class="filter-group">
                <label for="fecha_inicio">Fecha inicio:</label>
                <input type="date" id="fecha_inicio" name="fecha_inicio" value="<?= isset($_GET['fecha_inicio']) ? htmlspecialchars($_GET['fecha_inicio']) : '' ?>">
            </div>
            <div class="filter-group">
                <label for="fecha_fin">Fecha fin:</label>
                <input type="date" id="fecha_fin" name="fecha_fin" value="<?= isset($_GET['fecha_fin']) ? htmlspecialchars($_GET['fecha_fin']) : '' ?>">
            </div>
            <div class="filter-group" style="align-self: flex-end;">
                <button type="submit" class="btn">Filtrar</button>
                <a href="historial_ventas.php" class="btn btn-reset">Limpiar</a>
            </div>
        </form>

        <div class="total-display">
            Total de Ventas: Bs. <?= number_format($total_ventas, 2) ?>
        </div>

        <div class="ventas-container">
            <?php if (!empty($ventas_agrupadas)): ?>
                <?php foreach ($ventas_agrupadas as $venta): ?>
                    <div class="venta-item">
                        <div class="venta-header" onclick="toggleDetalle(this)">
                            <div class="venta-info">
                                <div class="venta-info-item">
                                    <span class="venta-info-label">Fecha</span>
                                    <span class="venta-info-value"><?= date('d/m/Y', strtotime($venta['fecha_venta'])) ?></span>
                                </div>
                                <div class="venta-info-item">
                                    <span class="venta-info-label">Cliente</span>
                                    <span class="venta-info-value"><?= htmlspecialchars($venta['nombre_cliente']) ?></span>
                                </div>
                                <div class="venta-info-item">
                                    <span class="venta-info-label">Ventas</span>
                                    <span class="venta-info-value"><?= $venta['cantidad_ventas'] ?></span>
                                </div>
                                <div class="venta-info-item">
                                    <span class="venta-info-label">Productos</span>
                                    <span class="venta-info-value"><?= $venta['cantidad_productos'] ?></span>
                                </div>
                            </div>
                            <div class="venta-total">Bs. <?= number_format($venta['total_ventas'], 2) ?></div>
                        </div>

                        <div class="venta-detalle">
                            <div class="cliente-info">
                                <strong>Cliente:</strong> <?= htmlspecialchars($venta['nombre_cliente']) ?>
                                (ID: <?= $venta['id_comprador'] ?>) -
                                <?= htmlspecialchars($venta['correo_cliente']) ?>
                            </div>

                            <?php
                            // Obtener todos los productos vendidos a este cliente en esta fecha
                            $detalle_query = "SELECT 
                                                v.id_venta,
                                                p.nombre as producto,
                                                v.cantidad,
                                                p.precio_unitario,
                                                v.total,
                                                TIME(v.fecha) as hora_venta
                                             FROM ventas v
                                             JOIN productos p ON v.id_producto = p.id_producto
                                             WHERE v.id_vendedor = ?
                                             AND v.id_comprador = ?
                                             AND DATE(v.fecha) = ?
                                             ORDER BY v.id_venta, v.fecha";
                            $detalle_stmt = $conn->prepare($detalle_query);
                            $detalle_stmt->bind_param("iis", $id_vendedor, $venta['id_comprador'], $venta['fecha_venta']);
                            $detalle_stmt->execute();
                            $detalle_result = $detalle_stmt->get_result();
                            $detalles = $detalle_result->fetch_all(MYSQLI_ASSOC);
                            ?>

                            <table class="productos-table">
                                <thead>
                                    <tr>
                                        <th>ID Venta</th>
                                        <th>Hora</th>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Precio Unitario</th>
                                        <th>Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $current_venta = null;
                                    foreach ($detalles as $detalle):
                                        if ($current_venta !== $detalle['id_venta']) {
                                            $current_venta = $detalle['id_venta'];
                                            echo '<tr class="venta-separador"><td colspan="6">Venta #' . htmlspecialchars($detalle['id_venta']) . '</td></tr>';
                                        }
                                    ?>
                                        <tr>
                                            <td></td>
                                            <td><?= htmlspecialchars($detalle['hora_venta']) ?></td>
                                            <td><?= htmlspecialchars($detalle['producto']) ?></td>
                                            <td><?= $detalle['cantidad'] ?></td>
                                            <td>Bs. <?= number_format($detalle['precio_unitario'], 2) ?></td>
                                            <td>Bs. <?= number_format($detalle['total'], 2) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-ventas">
                    <p>No se encontraron ventas registradas.</p>
                </div>
            <?php endif; ?>
        </div>

        <a href="dashboard.php" class="back-link">← Volver al panel</a>
    </div>

    <script>
        function toggleDetalle(header) {
            const item = header.parentElement;
            const detalle = item.querySelector('.venta-detalle');

            // Alternar la clase active en el header
            header.classList.toggle('active');

            // Alternar la visualización del detalle
            detalle.style.display = detalle.style.display === 'block' ? 'none' : 'block';
        }

        // Cerrar todos los detalles al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.venta-detalle').forEach(detalle => {
                detalle.style.display = 'none';
            });
        });
    </script>
</body>

</html>