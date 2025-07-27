<?php
session_start();
include 'backend/db.php';

// Verificar rol de cajero
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'cajero') {
    header("Location: login.php");
    exit();
}

// Inicializar carrito si no existe
if (!isset($_SESSION['carrito'])) {
    $_SESSION['carrito'] = [];
}

// Obtener lista de clientes (id_rol = 3 para clientes)
$clientes = $conn->query("SELECT id_usuario, nombre FROM usuarios WHERE id_rol = 3")->fetch_all(MYSQLI_ASSOC);

// Agregar producto al carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['agregar'])) {
    if (isset($_POST['producto_id']) && isset($_POST['cantidad'])) {
        $producto_id = intval($_POST['producto_id']);
        $cantidad = intval($_POST['cantidad']);

        // Validar cantidad
        if ($cantidad <= 0) {
            $_SESSION['error'] = "La cantidad debe ser mayor a cero";
            header("Location: ventas.php");
            exit();
        }

        $producto_result = $conn->query("SELECT id_producto, nombre, precio_unitario, stock FROM productos WHERE id_producto = $producto_id");
        $producto = $producto_result->fetch_assoc();

        if ($producto && $producto['stock'] >= $cantidad) {
            // Buscar si ya existe en el carrito
            $encontrado = false;
            if (isset($_SESSION['carrito'])) {
                foreach ($_SESSION['carrito'] as &$item) {
                    if (is_array($item) && isset($item['id_producto']) && $item['id_producto'] == $producto_id) {
                        $item['cantidad'] += $cantidad;
                        $item['total'] = $item['precio'] * $item['cantidad'];
                        $encontrado = true;
                        break;
                    }
                }
            }

            if (!$encontrado) {
                $_SESSION['carrito'][] = [
                    'id_producto' => $producto_id,
                    'nombre' => $producto['nombre'],
                    'cantidad' => $cantidad,
                    'precio' => $producto['precio_unitario'],
                    'total' => $producto['precio_unitario'] * $cantidad
                ];
            }

            // Actualizar stock
            $conn->query("UPDATE productos SET stock = stock - $cantidad WHERE id_producto = $producto_id");
            $_SESSION['mensaje'] = "Producto agregado al carrito";
        } else {
            $_SESSION['error'] = "No hay suficiente stock disponible";
        }
    }
    header("Location: ventas.php");
    exit();
}

// Eliminar producto del carrito
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['eliminar'])) {
    $index = intval($_POST['eliminar']);

    if (isset($_SESSION['carrito'][$index]) && is_array($_SESSION['carrito'][$index])) {
        // Restaurar stock
        $producto_id = $_SESSION['carrito'][$index]['id_producto'];
        $cantidad = $_SESSION['carrito'][$index]['cantidad'];
        $conn->query("UPDATE productos SET stock = stock + $cantidad WHERE id_producto = $producto_id");

        // Eliminar del carrito
        unset($_SESSION['carrito'][$index]);
        $_SESSION['carrito'] = array_values($_SESSION['carrito']);
        $_SESSION['mensaje'] = "Producto eliminado del carrito";
    }
    header("Location: ventas.php");
    exit();
}

// Finalizar venta
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vender'])) {
    if (!empty($_SESSION['carrito']) && isset($_POST['id_cliente'])) {
        $id_cliente = intval($_POST['id_cliente']);
        $total_venta = 0;
        $productos_vendidos = [];

        foreach ($_SESSION['carrito'] as $item) {
            if (!is_array($item) || !isset($item['id_producto'])) {
                continue; // Saltar elementos no válidos
            }

            $total_venta += $item['total'];
            $productos_vendidos[] = $item['nombre'] . " (x" . $item['cantidad'] . ")";

            // Registrar venta con cliente, cajero y fecha
            $stmt = $conn->prepare("INSERT INTO ventas (id_producto, cantidad, total, id_vendedor, id_comprador, fecha) 
                                   VALUES (?, ?, ?, ?, ?, NOW())");
            $stmt->bind_param(
                "iidii",
                $item['id_producto'],
                $item['cantidad'],
                $item['total'],
                $_SESSION['id_usuario'],
                $id_cliente
            );
            $stmt->execute();
        }

        // Mensaje de confirmación
        $_SESSION['confirmacion'] = [
            'total' => $total_venta,
            'productos' => implode(", ", $productos_vendidos),
            'cliente' => obtenerNombreCliente($conn, $id_cliente),
            'cajero' => $_SESSION['nombre']
        ];

        unset($_SESSION['carrito']);
        header("Location: ventas.php");
        exit();
    } else {
        $_SESSION['error'] = "Debe seleccionar un cliente para finalizar la venta";
        header("Location: ventas.php");
        exit();
    }
}

function obtenerNombreCliente($conn, $id)
{
    $result = $conn->query("SELECT nombre FROM usuarios WHERE id_usuario = $id");
    $cliente = $result->fetch_assoc();
    return $cliente ? $cliente['nombre'] : 'Cliente no encontrado';
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sistema de Ventas - Cajero</title>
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

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 30px;
            padding-bottom: 15px;
            border-bottom: 1px solid #eee;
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

        .form-group {
            margin-bottom: 15px;
        }

        label {
            display: block;
            margin-bottom: 5px;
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

        .btn-danger {
            background-color: var(--accent-color);
        }

        .btn-success {
            background-color: var(--success-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--primary-color);
            color: white;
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

        .message {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 5px;
        }

        .success {
            background-color: #d4edda;
            color: #155724;
        }

        .error {
            background-color: #f8d7da;
            color: #721c24;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.5);
            justify-content: center;
            align-items: center;
            z-index: 1000;
        }

        .modal-content {
            background-color: white;
            padding: 30px;
            border-radius: 10px;
            max-width: 500px;
            width: 100%;
        }

        .modal-buttons {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }

        .product-info p {
            margin: 10px 0;
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Sistema de Ventas</h1>
            <div class="user-info">
                <span class="role-badge">Cajero: <?= htmlspecialchars($_SESSION['nombre']) ?></span>
            </div>
        </div>

        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="message success"><?= htmlspecialchars($_SESSION['mensaje']) ?></div>
            <?php unset($_SESSION['mensaje']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="message error"><?= htmlspecialchars($_SESSION['error']) ?></div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <h2>Agregar Productos</h2>
        <form method="POST">
            <div class="form-group">
                <label for="producto_id">Seleccionar producto:</label>
                <select name="producto_id" id="producto_id" required>
                    <option value="">-- Selecciona un producto --</option>
                    <?php
                    $productos = $conn->query("SELECT id_producto, nombre, precio_unitario, stock FROM productos WHERE stock > 0");
                    while ($producto = $productos->fetch_assoc()): ?>
                        <option value="<?= htmlspecialchars($producto['id_producto']) ?>">
                            <?= htmlspecialchars($producto['id_producto']) ?> - <?= htmlspecialchars($producto['nombre']) ?> (Bs. <?= number_format($producto['precio_unitario'], 2) ?>)
                        </option>
                    <?php endwhile; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="cantidad">Cantidad:</label>
                <input type="number" name="cantidad" id="cantidad" min="1" value="1" required>
            </div>

            <button type="submit" name="agregar" class="btn">Agregar al carrito</button>
        </form>

        <h2>Carrito de Compras</h2>
        <?php if (!empty($_SESSION['carrito'])): ?>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Producto</th>
                        <th>Cantidad</th>
                        <th>Precio Unitario</th>
                        <th>Total</th>
                        <th>Acción</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $total_carrito = 0;
                    foreach ($_SESSION['carrito'] as $key => $item):
                        // Verificar que el item sea un array válido
                        if (!is_array($item) || !isset($item['id_producto'], $item['nombre'], $item['cantidad'], $item['precio'], $item['total'])) {
                            continue;
                        }
                        $total_carrito += $item['total'];
                    ?>
                        <tr>
                            <td><?= htmlspecialchars($item['id_producto']) ?></td>
                            <td><?= htmlspecialchars($item['nombre']) ?></td>
                            <td><?= htmlspecialchars($item['cantidad']) ?></td>
                            <td>Bs. <?= number_format($item['precio'], 2) ?></td>
                            <td>Bs. <?= number_format($item['total'], 2) ?></td>
                            <td>
                                <form method="POST">
                                    <input type="hidden" name="eliminar" value="<?= $key ?>">
                                    <button type="submit" class="btn btn-danger">Eliminar</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div class="total-display">
                Total del Carrito: Bs. <?= number_format($total_carrito, 2) ?>
            </div>

            <div class="client-select">
                <h3>Seleccionar Cliente</h3>
                <form method="POST">
                    <div class="form-group">
                        <label for="id_cliente">Cliente:</label>
                        <select name="id_cliente" id="id_cliente" required>
                            <option value="">-- Seleccione un cliente --</option>
                            <?php foreach ($clientes as $cliente): ?>
                                <option value="<?= htmlspecialchars($cliente['id_usuario']) ?>">
                                    <?= htmlspecialchars($cliente['nombre']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" name="vender" class="btn btn-success">Finalizar Venta</button>
                </form>
            </div>
        <?php else: ?>
            <p>El carrito está vacío.</p>
        <?php endif; ?>

        <a href="dashboard.php" class="back-link">← Volver al panel</a>

        <?php if (isset($_SESSION['confirmacion'])): ?>
            <div class="modal" id="confirmacionModal" style="display: flex;">
                <div class="modal-content">
                    <h2>¡Venta realizada con éxito!</h2>
                    <p>Gracias por su compra.</p>
                    <div class="product-info">
                        <p><strong>Cajero:</strong> <?= htmlspecialchars($_SESSION['confirmacion']['cajero']) ?></p>
                        <p><strong>Cliente:</strong> <?= htmlspecialchars($_SESSION['confirmacion']['cliente']) ?></p>
                        <p><strong>Productos vendidos:</strong> <?= htmlspecialchars($_SESSION['confirmacion']['productos']) ?></p>
                        <p><strong>Total:</strong> Bs. <?= number_format($_SESSION['confirmacion']['total'], 2) ?></p>
                    </div>
                    <div class="modal-buttons">
                        <button onclick="cerrarModal()" class="btn btn-success">Aceptar</button>
                    </div>
                </div>
            </div>
            <?php unset($_SESSION['confirmacion']); ?>
        <?php endif; ?>
    </div>

    <script>
        // Mostrar modal de confirmación
        function cerrarModal() {
            document.getElementById('confirmacionModal').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('confirmacionModal');
            if (event.target == modal) {
                cerrarModal();
            }
        }
    </script>
</body>

</html>