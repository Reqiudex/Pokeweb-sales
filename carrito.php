<?php
session_start();
require 'backend/db.php';

// Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    header("Location: login.php?redirect=carrito.php");
    exit();
}

// Manejar acciones del carrito (eliminar, actualizar)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['eliminar'])) {
        $id = (int)$_POST['eliminar'];
        if (isset($_SESSION['carrito'][$id])) {
            unset($_SESSION['carrito'][$id]);
            $_SESSION['mensaje'] = "Producto eliminado del carrito";
        }
    } elseif (isset($_POST['actualizar'])) {
        foreach ($_POST['cantidad'] as $id => $cantidad) {
            $id = (int)$id;
            $cantidad = max(1, (int)$cantidad);

            // Verificar stock antes de actualizar
            $stmt = $conn->prepare("SELECT stock FROM productos WHERE id_producto = ?");
            $stmt->bind_param("i", $id);
            $stmt->execute();
            $result = $stmt->get_result();
            $producto = $result->fetch_assoc();

            if ($producto && $cantidad <= $producto['stock']) {
                $_SESSION['carrito'][$id] = $cantidad;
            } else {
                $_SESSION['error'] = "No hay suficiente stock para algunos productos";
            }
        }
        $_SESSION['mensaje'] = "Carrito actualizado";
    }
    header("Location: carrito.php");
    exit();
}

$carrito = $_SESSION['carrito'] ?? [];

if (empty($carrito)) {
    $mensaje = "Tu carrito está vacío. ¡Explora nuestros productos!";
} else {
    // Obtener detalles de productos en carrito
    $ids = array_keys($carrito);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $sql = "SELECT p.*, 
                   (SELECT COUNT(*) FROM productos WHERE tipo = p.tipo) as productos_relacionados 
            FROM productos p 
            WHERE p.id_producto IN ($placeholders)";

    $stmt = $conn->prepare($sql);
    $types = str_repeat('i', count($ids));
    $stmt->bind_param($types, ...$ids);
    $stmt->execute();
    $result = $stmt->get_result();

    $productos = [];
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }

    // Asociar cantidad a cada producto y calcular total
    $total = 0;
    $items_total = 0;
    foreach ($productos as &$p) {
        $p['cantidad'] = $carrito[$p['id_producto']];
        $p['subtotal'] = $p['precio_unitario'] * $p['cantidad'];
        $total += $p['subtotal'];
        $items_total += $p['cantidad'];
    }
    unset($p);
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PokéTienda - Carrito de Compras</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root {
            --primary: #e53935;
            --primary-dark: #c62828;
            --secondary: #f5f5f5;
            --dark: #212121;
            --light: #ffffff;
            --accent: #ffcd00;
            --success: #4caf50;
            --error: #f44336;
            --warning: #ff9800;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--secondary);
            color: var(--dark);
            line-height: 1.6;
        }

        header {
            background-color: var(--primary);
            color: var(--light);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
            position: sticky;
            top: 0;
            z-index: 100;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo {
            font-size: 1.8rem;
            font-weight: bold;
            display: flex;
            align-items: center;
        }

        .logo i {
            margin-right: 10px;
            color: var(--accent);
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
        }

        .nav-links a {
            color: var(--light);
            text-decoration: none;
            font-weight: bold;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: color 0.3s ease;
        }

        .nav-links a:hover {
            color: var(--accent);
        }

        .container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .messages {
            margin-bottom: 1.5rem;
        }

        .message {
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: 5px;
            font-weight: bold;
        }

        .message.success {
            background-color: rgba(76, 175, 80, 0.2);
            color: var(--success);
            border-left: 4px solid var(--success);
        }

        .message.error {
            background-color: rgba(244, 67, 54, 0.2);
            color: var(--error);
            border-left: 4px solid var(--error);
        }

        .cart-container {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 768px) {
            .cart-container {
                grid-template-columns: 1fr;
            }
        }

        .cart-items {
            background-color: var(--light);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .cart-summary {
            background-color: var(--light);
            border-radius: 10px;
            padding: 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            align-self: start;
            position: sticky;
            top: 100px;
        }

        .cart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .cart-title {
            font-size: 1.5rem;
            color: var(--dark);
        }

        .items-count {
            color: var(--primary);
            font-weight: bold;
        }

        .cart-item {
            display: grid;
            grid-template-columns: 100px 1fr auto;
            gap: 1.5rem;
            padding: 1rem 0;
            border-bottom: 1px solid #eee;
            align-items: center;
        }

        .cart-item:last-child {
            border-bottom: none;
        }

        .item-image {
            width: 100px;
            height: 100px;
            object-fit: cover;
            border-radius: 5px;
        }

        .item-details {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }

        .item-name {
            font-size: 1.1rem;
            font-weight: bold;
            color: var(--dark);
        }

        .item-type {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 0.2rem 0.6rem;
            border-radius: 50px;
            font-size: 0.7rem;
        }

        .item-stock {
            font-size: 0.8rem;
            color: #666;
        }

        .in-stock {
            color: var(--success);
        }

        .low-stock {
            color: var(--warning);
        }

        .out-of-stock {
            color: var(--error);
        }

        .item-actions {
            display: flex;
            gap: 0.5rem;
        }

        .quantity-input {
            width: 60px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }

        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .btn-danger {
            background-color: var(--error);
            color: white;
        }

        .btn-danger:hover {
            background-color: #d32f2f;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--primary-dark);
        }

        .btn-outline {
            background-color: transparent;
            border: 1px solid var(--primary);
            color: var(--primary);
        }

        .btn-outline:hover {
            background-color: var(--primary);
            color: white;
        }

        .summary-title {
            font-size: 1.2rem;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .summary-details {
            margin-bottom: 1.5rem;
        }

        .summary-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 0.5rem;
        }

        .summary-total {
            font-weight: bold;
            font-size: 1.2rem;
            border-top: 1px solid #eee;
            padding-top: 1rem;
            margin-top: 1rem;
        }

        .empty-cart {
            text-align: center;
            padding: 3rem 0;
        }

        .empty-cart-icon {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 1rem;
        }

        .empty-cart-title {
            font-size: 1.5rem;
            margin-bottom: 1rem;
            color: var(--dark);
        }

        .related-products {
            margin-top: 3rem;
        }

        .related-title {
            font-size: 1.3rem;
            margin-bottom: 1.5rem;
            color: var(--dark);
        }

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1.5rem;
        }

        .product-card {
            background-color: var(--light);
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease;
        }

        .product-card:hover {
            transform: translateY(-5px);
        }

        .product-image {
            width: 100%;
            height: 120px;
            object-fit: cover;
        }

        .product-content {
            padding: 1rem;
        }

        .product-name {
            font-size: 0.9rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .product-price {
            font-weight: bold;
            color: var(--primary);
        }

        footer {
            background-color: var(--dark);
            color: var(--light);
            text-align: center;
            padding: 2rem;
            margin-top: 3rem;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
        }

        form {
            margin: 0;
        }

        .checkout-btn {
            width: 100%;
            padding: 1rem;
            font-size: 1.1rem;
            margin-top: 1rem;
        }
    </style>
</head>

<body>
    <header>
        <div class="logo">
            <i class="fas fa-pokemon"></i>
            <span>PokéTienda</span>
        </div>
        <div class="nav-links">
            <a href="productos.php"><i class="fas fa-store"></i> Tienda</a>
            <a href="carrito.php"><i class="fas fa-shopping-cart"></i> Carrito</a>
        </div>
    </header>

    <div class="container">
        <div class="messages">
            <?php if (isset($_SESSION['mensaje'])): ?>
                <div class="message success">
                    <?= $_SESSION['mensaje'] ?>
                </div>
                <?php unset($_SESSION['mensaje']); ?>
            <?php endif; ?>

            <?php if (isset($_SESSION['error'])): ?>
                <div class="message error">
                    <?= $_SESSION['error'] ?>
                </div>
                <?php unset($_SESSION['error']); ?>
            <?php endif; ?>
        </div>

        <?php if (isset($mensaje)): ?>
            <div class="empty-cart">
                <div class="empty-cart-icon">
                    <i class="fas fa-shopping-cart"></i>
                </div>
                <h2 class="empty-cart-title">Tu carrito está vacío</h2>
                <p><?= htmlspecialchars($mensaje) ?></p>
                <a href="productos.php" class="btn btn-primary" style="margin-top: 1rem;">
                    <i class="fas fa-arrow-left"></i> Volver a la tienda
                </a>
            </div>
        <?php else: ?>
            <div class="cart-container">
                <div class="cart-items">
                    <div class="cart-header">
                        <h2 class="cart-title">Tu Carrito</h2>
                        <span class="items-count"><?= $items_total ?> <?= $items_total === 1 ? 'artículo' : 'artículos' ?></span>
                    </div>

                    <form method="post" action="carrito.php">
                        <?php foreach ($productos as $producto): ?>
                            <div class="cart-item">
                                <img src="<?= htmlspecialchars($producto['imagen_url']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" class="item-image" loading="lazy" decoding="async">

                                <div class="item-details">
                                    <h3 class="item-name"><?= htmlspecialchars($producto['nombre']) ?></h3>
                                    <span class="item-type"><?= htmlspecialchars($producto['tipo']) ?></span>
                                    <p class="item-stock <?=
                                                            $producto['stock'] == 0 ? 'out-of-stock' : ($producto['stock'] < 5 ? 'low-stock' : 'in-stock')
                                                            ?>">
                                        <?= $producto['stock'] == 0 ? 'Agotado' : "Stock: {$producto['stock']}" ?>
                                    </p>
                                    <div class="item-price"><?= number_format($producto['precio_unitario'], 2) ?> Bs</div>
                                </div>

                                <div class="item-actions">
                                    <input
                                        type="number"
                                        name="cantidad[<?= $producto['id_producto'] ?>]"
                                        value="<?= $producto['cantidad'] ?>"
                                        min="1"
                                        max="<?= $producto['stock'] ?>"
                                        class="quantity-input">
                                    <button
                                        type="submit"
                                        name="eliminar"
                                        value="<?= $producto['id_producto'] ?>"
                                        class="btn btn-danger"
                                        title="Eliminar del carrito">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>

                        <div style="display: flex; justify-content: space-between; margin-top: 1.5rem;">
                            <a href="productos.php" class="btn btn-outline">
                                <i class="fas fa-arrow-left"></i> Seguir comprando
                            </a>
                            <button type="submit" name="actualizar" class="btn btn-primary">
                                <i class="fas fa-sync-alt"></i> Actualizar carrito
                            </button>
                        </div>
                    </form>
                </div>

                <div class="cart-summary">
                    <h3 class="summary-title">Resumen de Compra</h3>

                    <div class="summary-details">
                        <div class="summary-row">
                            <span>Subtotal (<?= $items_total ?> <?= $items_total === 1 ? 'artículo' : 'artículos' ?>)</span>
                            <span><?= number_format($total, 2) ?> Bs</span>
                        </div>
                        <div class="summary-row">
                            <span>Envío</span>
                            <span>Gratis</span>
                        </div>
                    </div>

                    <div class="summary-row summary-total">
                        <span>Total</span>
                        <span><?= number_format($total, 2) ?> Bs</span>
                    </div>

                    <form method="post" action="backend/procesar_compra.php">
                        <button type="submit" name="comprar" class="btn btn-primary checkout-btn">
                            <i class="fas fa-credit-card"></i> Proceder al pago
                        </button>
                    </form>
                </div>
            </div>

            <?php
            // Mostrar productos relacionados si existen
            $tipo_relacionado = $productos[0]['tipo'] ?? '';
            $en_carrito_mismo_tipo = count(array_filter(
                $productos,
                function ($p) use ($tipo_relacionado) {
                    return ($p['tipo'] ?? '') === $tipo_relacionado;
                }
            ));
            $mostrar_relacionados = ($productos[0]['productos_relacionados'] ?? 0) > $en_carrito_mismo_tipo;

            if ($mostrar_relacionados && !empty($tipo_relacionado)):
                $stmt = $conn->prepare("SELECT * FROM productos WHERE tipo = ? AND id_producto NOT IN ($placeholders) LIMIT 4");
                $stmt->bind_param("s" . $types, $tipo_relacionado, ...$ids);
                $stmt->execute();
                $relacionados = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);

                if (!empty($relacionados)):
            ?>
                    <div class="related-products">
                        <h3 class="related-title">Productos relacionados</h3>
                        <div class="products-grid">
                            <?php foreach ($relacionados as $producto): ?>
                                <div class="product-card">
                                    <img src="<?= htmlspecialchars($producto['imagen_url']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" class="product-image" loading="lazy" decoding="async">
                                    <div class="product-content">
                                        <h4 class="product-name"><?= htmlspecialchars($producto['nombre']) ?></h4>
                                        <div class="product-price"><?= number_format($producto['precio_unitario'], 2) ?> Bs</div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
            <?php
                endif;
            endif;
            ?>
        <?php endif; ?>
    </div>

    <footer>
        <div class="footer-content">
            <p>© 2023 PokéTienda - Todos los derechos reservados</p>
            <p>Tienda oficial de cartas Pokémon</p>
        </div>
    </footer>
</body>

</html>