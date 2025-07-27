<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
session_start();
include 'backend/db.php';

// Verificar que el usuario es administrador
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

$mensaje = '';
$tipo_mensaje = '';

// Crear venta
if (isset($_POST['crear'])) {
    try {
        $stmt = $conn->prepare("INSERT INTO ventas (id_producto, cantidad, total, fecha, id_comprador, id_vendedor) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("iidsii", $_POST['id_producto'], $_POST['cantidad'], $_POST['total'], $_POST['fecha'], $_POST['id_comprador'], $_POST['id_vendedor']);

        if ($stmt->execute()) {
            $mensaje = "Venta creada exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al crear la venta";
            $tipo_mensaje = "error";
        }
        $stmt->close();
    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
}

// Eliminar venta
if (isset($_GET['eliminar'])) {
    try {
        $id_eliminar = intval($_GET['eliminar']);
        $stmt = $conn->prepare("DELETE FROM ventas WHERE id_venta = ?");
        $stmt->bind_param("i", $id_eliminar);

        if ($stmt->execute()) {
            $mensaje = "Venta eliminada exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al eliminar la venta";
            $tipo_mensaje = "error";
        }
        $stmt->close();
    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
    header("Location: admin_ventas.php");
    exit();
}

// Editar venta
if (isset($_POST['editar'])) {
    try {
        $stmt = $conn->prepare("UPDATE ventas SET id_producto=?, cantidad=?, total=?, fecha=?, id_comprador=?, id_vendedor=? WHERE id_venta=?");
        $stmt->bind_param("iidsiii", $_POST['id_producto'], $_POST['cantidad'], $_POST['total'], $_POST['fecha'], $_POST['id_comprador'], $_POST['id_vendedor'], $_POST['id_venta']);

        if ($stmt->execute()) {
            $mensaje = "Venta actualizada exitosamente";
            $tipo_mensaje = "success";
        } else {
            $mensaje = "Error al actualizar la venta";
            $tipo_mensaje = "error";
        }
        $stmt->close();
    } catch (Exception $e) {
        $mensaje = "Error: " . $e->getMessage();
        $tipo_mensaje = "error";
    }
    header("Location: admin_ventas.php");
    exit();
}

// Cargar datos para selects
$compradores = $conn->query("SELECT id_usuario, nombre FROM usuarios WHERE id_rol = 3");
$vendedores = $conn->query("SELECT id_usuario, nombre FROM usuarios WHERE id_rol = 2");
$productos = $conn->query("SELECT id_producto, nombre FROM productos");

// Obtener ventas agrupadas por fecha y comprador (similar al primer archivo)
$ventas_agrupadas_query = "SELECT 
    DATE(v.fecha) as fecha_venta,
    v.id_comprador,
    u.nombre as nombre_cliente,
    COUNT(DISTINCT v.id_venta) as cantidad_ventas,
    SUM(v.total) as total_ventas,
    COUNT(v.id_producto) as cantidad_productos
FROM ventas v
JOIN usuarios u ON v.id_comprador = u.id_usuario
GROUP BY DATE(v.fecha), v.id_comprador
ORDER BY fecha_venta DESC, total_ventas DESC";

$ventas_agrupadas = $conn->query($ventas_agrupadas_query);

// Calcular estadísticas
$stats_query = "SELECT 
    COUNT(*) as total_ventas,
    SUM(total) as ingresos_totales,
    COUNT(DISTINCT id_comprador) as clientes_unicos,
    COUNT(DISTINCT id_vendedor) as vendedores_activos
FROM ventas";
$stats = $conn->query($stats_query)->fetch_assoc();

function generarOpciones($resultado, $seleccionado = null)
{
    $html = "";
    if ($resultado) {
        $resultado->data_seek(0);
        while ($row = $resultado->fetch_assoc()) {
            $selected = ($row['id_usuario'] ?? $row['id_producto']) == $seleccionado ? "selected" : "";
            $value = $row['id_usuario'] ?? $row['id_producto'];
            $nombre = htmlspecialchars($row['nombre']);
            $html .= "<option value='$value' $selected>$nombre</option>";
        }
    }
    return $html;
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrador de Ventas</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --success-color: #2ecc71;
            --dark-color: #2c3e50;
            --light-color: #ecf0f1;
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

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
        }

        h1,
        h2,
        h3 {
            color: var(--dark-color);
            margin-bottom: 20px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            padding: 20px;
            border-radius: 10px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 5px;
        }

        .stat-label {
            color: #666;
            font-size: 14px;
        }

        .form-section {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-weight: bold;
            margin-bottom: 8px;
            color: var(--dark-color);
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 14px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary-color);
            box-shadow: 0 0 5px rgba(52, 152, 219, 0.3);
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            text-decoration: none;
            display: inline-block;
            transition: background-color 0.3s;
        }

        .btn-primary {
            background-color: var(--primary-color);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--secondary-color);
        }

        .btn-success {
            background-color: var(--success-color);
            color: white;
        }

        .btn-danger {
            background-color: var(--accent-color);
            color: white;
        }

        .btn-small {
            padding: 5px 10px;
            font-size: 12px;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        /* Estilo para ventas agrupadas (similar al primer archivo) */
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

        .detalle-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 10px;
        }

        .detalle-table th {
            background-color: var(--dark-color);
            color: white;
            padding: 10px;
            text-align: left;
        }

        .detalle-table td {
            padding: 10px;
            border-bottom: 1px solid #ddd;
        }

        .detalle-table tr:nth-child(even) {
            background-color: #f2f2f2;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .form-grid {
                grid-template-columns: 1fr;
            }

            .venta-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Administrador de Ventas</h1>
            <div>
                <span style="background: var(--primary-color); color: white; padding: 5px 10px; border-radius: 20px; font-size: 14px;">
                    Admin: <?= htmlspecialchars($_SESSION['nombre']) ?>
                </span>
            </div>
        </div>

        <?php if ($mensaje): ?>
            <div class="alert alert-<?= $tipo_mensaje ?>">
                <?= htmlspecialchars($mensaje) ?>
            </div>
        <?php endif; ?>

        <!-- Estadísticas -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-number"><?= $stats['total_ventas'] ?></div>
                <div class="stat-label">Total Ventas</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">Bs. <?= number_format($stats['ingresos_totales'], 2) ?></div>
                <div class="stat-label">Ingresos Totales</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['clientes_unicos'] ?></div>
                <div class="stat-label">Clientes Únicos</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $stats['vendedores_activos'] ?></div>
                <div class="stat-label">Vendedores Activos</div>
            </div>
        </div>

        <!-- Formulario para agregar venta -->
        <div class="form-section">
            <h3>Agregar Nueva Venta</h3>
            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Producto</label>
                        <select name="id_producto" class="form-control" required>
                            <option value="">Seleccionar Producto</option>
                            <?= generarOpciones($productos) ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Cantidad</label>
                        <input type="number" name="cantidad" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label>Total</label>
                        <input type="number" step="0.01" name="total" class="form-control" min="0" required>
                    </div>
                    <div class="form-group">
                        <label>Fecha y Hora</label>
                        <input type="datetime-local" name="fecha" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Comprador</label>
                        <select name="id_comprador" class="form-control" required>
                            <option value="">Seleccionar Comprador</option>
                            <?= generarOpciones($compradores) ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Vendedor</label>
                        <select name="id_vendedor" class="form-control" required>
                            <option value="">Seleccionar Vendedor</option>
                            <?= generarOpciones($vendedores) ?>
                        </select>
                    </div>
                </div>
                <button type="submit" name="crear" class="btn btn-primary">Agregar Venta</button>
            </form>
        </div>

        <!-- Ventas agrupadas -->
        <h3>Ventas por Cliente y Fecha</h3>
        <div class="ventas-container">
            <?php if ($ventas_agrupadas && $ventas_agrupadas->num_rows > 0): ?>
                <?php while ($venta = $ventas_agrupadas->fetch_assoc()): ?>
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
                            <?php
                            // Obtener detalles de las ventas
                            $detalle_query = "SELECT v.id_venta, p.nombre as producto, v.cantidad, v.total, 
                                                   TIME(v.fecha) as hora, vnd.nombre as vendedor
                                              FROM ventas v
                                              JOIN productos p ON v.id_producto = p.id_producto  
                                              JOIN usuarios vnd ON v.id_vendedor = vnd.id_usuario
                                              WHERE v.id_comprador = ? AND DATE(v.fecha) = ?
                                              ORDER BY v.fecha";
                            $detalle_stmt = $conn->prepare($detalle_query);
                            $detalle_stmt->bind_param("is", $venta['id_comprador'], $venta['fecha_venta']);
                            $detalle_stmt->execute();
                            $detalles = $detalle_stmt->get_result();
                            ?>

                            <table class="detalle-table">
                                <thead>
                                    <tr>
                                        <th>ID Venta</th>
                                        <th>Hora</th>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Total</th>
                                        <th>Vendedor</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php while ($detalle = $detalles->fetch_assoc()): ?>
                                        <tr>
                                            <td><?= $detalle['id_venta'] ?></td>
                                            <td><?= $detalle['hora'] ?></td>
                                            <td><?= htmlspecialchars($detalle['producto']) ?></td>
                                            <td><?= $detalle['cantidad'] ?></td>
                                            <td>Bs. <?= number_format($detalle['total'], 2) ?></td>
                                            <td><?= htmlspecialchars($detalle['vendedor']) ?></td>
                                            <td>
                                                <div class="actions">
                                                    <a href="?editar=<?= $detalle['id_venta'] ?>" class="btn btn-primary btn-small">Editar</a>
                                                    <a href="?eliminar=<?= $detalle['id_venta'] ?>" class="btn btn-danger btn-small"
                                                        onclick="return confirm('¿Eliminar esta venta?')">Eliminar</a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 30px; color: #666; background: #f8f9fa; border-radius: 8px;">
                    No hay ventas registradas
                </div>
            <?php endif; ?>
        </div>

        <a href="dashboard.php" class="btn btn-primary" style="margin-top: 20px;">← Volver al Dashboard</a>
    </div>

    <script>
        function toggleDetalle(header) {
            const item = header.parentElement;
            const detalle = item.querySelector('.venta-detalle');

            header.classList.toggle('active');
            detalle.style.display = detalle.style.display === 'block' ? 'none' : 'block';
        }

        // Auto-establecer fecha actual
        document.addEventListener('DOMContentLoaded', function() {
            const fechaInput = document.querySelector('input[name="fecha"]');
            if (fechaInput && !fechaInput.value) {
                const ahora = new Date();
                ahora.setMinutes(ahora.getMinutes() - ahora.getTimezoneOffset());
                fechaInput.value = ahora.toISOString().slice(0, 16);
            }

            // Cerrar todos los detalles al cargar
            document.querySelectorAll('.venta-detalle').forEach(detalle => {
                detalle.style.display = 'none';
            });
        });
    </script>
</body>

</html>