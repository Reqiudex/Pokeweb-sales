<?php
session_start();

if (!isset($_SESSION['compra_realizada'])) {
    header("Location: productos.php");
    exit();
}

$compra = $_SESSION['compra_realizada'];
unset($_SESSION['compra_realizada']);
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>¡Compra Exitosa! - PokéTienda</title>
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
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        header {
            background-color: var(--primary);
            color: var(--light);
            padding: 1rem 2rem;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.2);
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

        .container {
            max-width: 800px;
            margin: 2rem auto;
            padding: 0 1rem;
            flex-grow: 1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }

        .confirmation-card {
            background-color: var(--light);
            border-radius: 15px;
            padding: 2.5rem;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            text-align: center;
            position: relative;
            overflow: hidden;
        }

        .confirmation-icon {
            font-size: 5rem;
            color: var(--success);
            margin-bottom: 1.5rem;
            animation: bounce 1s ease infinite;
        }

        @keyframes bounce {

            0%,
            100% {
                transform: translateY(0);
            }

            50% {
                transform: translateY(-15px);
            }
        }

        h1 {
            color: var(--primary);
            margin-bottom: 1rem;
            font-size: 2.2rem;
        }

        .confirmation-text {
            font-size: 1.1rem;
            margin-bottom: 2rem;
            color: #555;
        }

        .user-info {
            background-color: rgba(229, 57, 53, 0.1);
            padding: 1.2rem;
            border-radius: 10px;
            margin-bottom: 2rem;
            text-align: left;
        }

        .info-item {
            margin-bottom: 0.5rem;
            display: flex;
        }

        .info-label {
            font-weight: bold;
            min-width: 120px;
            color: var(--primary);
        }

        .products-table {
            width: 100%;
            border-collapse: collapse;
            margin: 1.5rem 0;
        }

        .products-table th {
            background-color: var(--primary);
            color: white;
            padding: 0.8rem;
            text-align: left;
        }

        .products-table td {
            padding: 0.8rem;
            border-bottom: 1px solid #eee;
        }

        .products-table tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        .total-amount {
            font-size: 1.5rem;
            font-weight: bold;
            margin: 1.5rem 0;
            color: var(--primary);
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 1.8rem;
            background-color: var(--primary);
            color: white;
            border: none;
            border-radius: 50px;
            font-size: 1rem;
            font-weight: bold;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            margin-top: 1rem;
        }

        .btn:hover {
            background-color: var(--primary-dark);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(229, 57, 53, 0.3);
        }

        .btn i {
            margin-right: 8px;
        }

        footer {
            background-color: var(--dark);
            color: var(--light);
            text-align: center;
            padding: 1.5rem;
            margin-top: auto;
        }

        .pokeball-decoration {
            position: absolute;
            width: 150px;
            height: 150px;
            background-image: url('https://raw.githubusercontent.com/PokeAPI/sprites/master/sprites/items/poke-ball.png');
            background-size: contain;
            background-repeat: no-repeat;
            opacity: 0.1;
            z-index: 0;
        }

        .pokeball-1 {
            top: -50px;
            right: -50px;
            transform: rotate(15deg);
        }

        .pokeball-2 {
            bottom: -50px;
            left: -50px;
            transform: rotate(-15deg);
        }

        .content-wrapper {
            position: relative;
            z-index: 1;
        }

        @media (max-width: 600px) {
            .confirmation-card {
                padding: 1.5rem;
            }

            .products-table {
                font-size: 0.9rem;
            }

            .info-item {
                flex-direction: column;
            }

            .info-label {
                margin-bottom: 0.3rem;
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
    </header>

    <div class="container">
        <div class="confirmation-card">
            <div class="pokeball-decoration pokeball-1"></div>
            <div class="pokeball-decoration pokeball-2"></div>

            <div class="content-wrapper">
                <div class="confirmation-icon">
                    <i class="fas fa-check-circle"></i>
                </div>

                <h1>¡Compra realizada con éxito!</h1>
                <p class="confirmation-text">Gracias por tu compra en PokéTienda. Tu pedido ha sido procesado correctamente.</p>

                <div class="user-info">
                    <div class="info-item">
                        <span class="info-label">Cliente:</span>
                        <span><?= htmlspecialchars($compra['usuario']['nombre']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Correo:</span>
                        <span><?= htmlspecialchars($compra['usuario']['correo']) ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Fecha:</span>
                        <span><?= $compra['fecha'] ?></span>
                    </div>
                </div>

                <h2>Detalles de la compra</h2>
                <table class="products-table">
                    <thead>
                        <tr>
                            <th>Producto</th>
                            <th>Cantidad</th>
                            <th>Precio Unitario</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($compra['productos'] as $producto): ?>
                            <tr>
                                <td><?= htmlspecialchars($producto['nombre']) ?></td>
                                <td><?= $producto['cantidad'] ?></td>
                                <td><?= number_format($producto['precio_unitario'], 2) ?> Bs</td>
                                <td><?= number_format($producto['subtotal'], 2) ?> Bs</td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>

                <div class="total-amount">
                    Total de la compra: <?= number_format($compra['total'], 2) ?> Bs
                </div>

                <p style="margin-bottom: 1rem;">Te hemos enviado un correo con los detalles de tu compra.</p>

                <a href="productos.php" class="btn">
                    <i class="fas fa-arrow-left"></i> Volver a la tienda
                </a>
            </div>
        </div>
    </div>

    <footer>
        <div class="footer-content">
            <p>© <?= date('Y') ?> PokéTienda - Todos los derechos reservados</p>
            <p>¡Atrapa todos nuestros productos Pokémon!</p>
        </div>
    </footer>
</body>

</html>