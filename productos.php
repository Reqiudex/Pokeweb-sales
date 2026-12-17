<?php
session_start();
require 'backend/db.php';

// Manejo de errores
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Agregar producto al carrito
if (isset($_POST['agregar'])) {
    $id = (int)$_POST['id_producto'];
    $cantidad = max(1, (int)$_POST['cantidad']);

    // Verificar stock
    $stmt = $conn->prepare("SELECT stock, nombre FROM productos WHERE id_producto = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $result = $stmt->get_result();
    $producto = $result->fetch_assoc();

    if (!$producto) {
        $_SESSION['error'] = "Producto no encontrado.";
    } elseif ($producto['stock'] < $cantidad) {
        $_SESSION['error'] = "No hay suficiente stock de " . htmlspecialchars($producto['nombre']) . ".";
    } else {
        if (!isset($_SESSION['carrito'])) {
            $_SESSION['carrito'] = [];
        }

        // Verificar cantidad total en carrito
        $cantidad_total = isset($_SESSION['carrito'][$id]) ? $_SESSION['carrito'][$id] + $cantidad : $cantidad;

        if ($cantidad_total > $producto['stock']) {
            $_SESSION['error'] = "No puedes agregar más que el stock disponible de " . htmlspecialchars($producto['nombre']) . ".";
        } else {
            $_SESSION['carrito'][$id] = $cantidad_total;
            $_SESSION['mensaje'] = htmlspecialchars($producto['nombre']) . " agregado al carrito.";
        }
    }
    header("Location: " . $_SERVER['PHP_SELF']);
    exit();
}

// Obtener productos
$result = $conn->query("SELECT * FROM productos ORDER BY nombre ASC");
$productos = [];
while ($row = $result->fetch_assoc()) {
    $productos[] = $row;
}

// Contar items en carrito
$carrito_count = isset($_SESSION['carrito']) ? array_sum($_SESSION['carrito']) : 0;
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PokéTienda - Productos</title>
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

        .cart-btn {
            background-color: var(--light);
            color: var(--primary);
            padding: 0.5rem 1rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: bold;
            display: flex;
            align-items: center;
            transition: all 0.3s ease;
        }

        .cart-btn:hover {
            background-color: var(--accent);
            transform: translateY(-2px);
        }

        .cart-count {
            background-color: var(--primary-dark);
            color: white;
            border-radius: 50%;
            width: 24px;
            height: 24px;
            display: flex;
            justify-content: center;
            align-items: center;
            margin-left: 8px;
            font-size: 0.8rem;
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

        .products-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 2rem;
        }

        .product-card {
            background-color: var(--light);
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            display: flex;
            flex-direction: column;
        }

        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
        }

        .product-image {
            width: 100%;
            height: 200px;
            object-fit: cover;
            border-bottom: 1px solid #eee;
        }

        .product-content {
            padding: 1.5rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
        }

        .product-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--dark);
        }

        .product-type {
            display: inline-block;
            background-color: var(--primary);
            color: white;
            padding: 0.3rem 0.8rem;
            border-radius: 50px;
            font-size: 0.8rem;
            margin-bottom: 1rem;
        }

        .product-desc {
            color: #666;
            margin-bottom: 1rem;
            font-size: 0.9rem;
            flex-grow: 1;
        }

        .product-price {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 1rem;
        }

        .product-stock {
            font-size: 0.9rem;
            margin-bottom: 1rem;
            color: #666;
        }

        .in-stock {
            color: var(--success);
        }

        .low-stock {
            color: orange;
        }

        .out-of-stock {
            color: var(--error);
        }

        .product-form {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .quantity-input {
            width: 70px;
            padding: 0.5rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            text-align: center;
        }

        .add-to-cart {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
            flex-grow: 1;
            transition: background-color 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .add-to-cart:hover {
            background-color: var(--primary-dark);
        }

        .add-to-cart:disabled {
            background-color: #ccc;
            cursor: not-allowed;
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

        @media (max-width: 768px) {
            .products-grid {
                grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
            }

            header {
                padding: 1rem;
                flex-direction: column;
                gap: 1rem;
            }
        }
    </style>
</head>

<body>
    <header>
        <div class="logo">
            <i class="fas fa-pokemon"></i>
            <span>PokéTienda</span>
        </div>
        <a href="carrito.php" class="cart-btn">
            <i class="fas fa-shopping-cart"></i>
            <span>Carrito</span>
            <span class="cart-count"><?= $carrito_count ?></span>
        </a>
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

        <h1>Nuestros Productos</h1>

        <div class="products-grid">
            <?php foreach ($productos as $producto): ?>
                <div class="product-card">
                    <img src="<?= htmlspecialchars($producto['imagen_url']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" class="product-image" loading="lazy" decoding="async">
                    <div class="product-content">
                        <h3 class="product-title"><?= htmlspecialchars($producto['nombre']) ?></h3>
                        <span class="product-type"><?= htmlspecialchars($producto['tipo']) ?></span>
                        <p class="product-desc"><?= htmlspecialchars($producto['descripcion']) ?></p>

                        <div class="product-price"><?= number_format($producto['precio_unitario'], 2) ?> Bs</div>

                        <div class="product-stock <?=
                                                    $producto['stock'] == 0 ? 'out-of-stock' : ($producto['stock'] < 5 ? 'low-stock' : 'in-stock')
                                                    ?>">
                            <?= $producto['stock'] == 0 ? 'Agotado' : "Stock: {$producto['stock']}" ?>
                        </div>

                        <form method="post" class="product-form">
                            <input type="hidden" name="id_producto" value="<?= $producto['id_producto'] ?>">
                            <input
                                type="number"
                                name="cantidad"
                                min="1"
                                max="<?= $producto['stock'] ?>"
                                value="1"
                                class="quantity-input"
                                <?= $producto['stock'] == 0 ? 'disabled' : '' ?>>
                            <button
                                type="submit"
                                name="agregar"
                                class="add-to-cart"
                                <?= $producto['stock'] == 0 ? 'disabled' : '' ?>>
                                <i class="fas fa-cart-plus"></i>
                                <?= $producto['stock'] == 0 ? 'Agotado' : 'Agregar' ?>
                            </button>
                        </form>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <p>© 2023 PokéTienda - Todos los derechos reservados</p>
            <p>Tienda oficial de cartas Pokémon</p>
        </div>
    </footer>
</body>

</html>