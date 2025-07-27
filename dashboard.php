<?php
session_start();

// Verificación mejorada de sesión
if (!isset($_SESSION['id_usuario']) || !isset($_SESSION['rol']) || !isset($_SESSION['nombre'])) {
    header("Location: login.php");
    exit();
}

// Incluir conexión a la base de datos
require 'db.php';
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Panel Principal - <?php echo htmlspecialchars($_SESSION['nombre']); ?></title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --cashier-color: #9b59b6;
            --cashier-hover: #8e44ad;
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
        }

        .dashboard-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2rem;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #eee;
        }

        .user-info {
            text-align: right;
        }

        .welcome-message {
            font-size: 1.8rem;
            color: var(--dark-color);
            margin-bottom: 0.5rem;
        }

        .role-badge {
            display: inline-block;
            padding: 0.3rem 0.8rem;
            border-radius: 20px;
            font-size: 0.9rem;
            font-weight: bold;
            text-transform: uppercase;
        }

        .admin-badge {
            background-color: var(--accent-color);
            color: white;
        }

        .cashier-badge {
            background-color: var(--cashier-color);
            color: white;
        }

        .customer-badge {
            background-color: var(--success-color);
            color: white;
        }

        .dashboard-content {
            margin-top: 2rem;
        }

        .section-title {
            font-size: 1.4rem;
            margin-bottom: 1.5rem;
            color: var(--dark-color);
            padding-bottom: 0.5rem;
            border-bottom: 2px solid var(--light-color);
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        .action-card {
            background-color: white;
            border-radius: 8px;
            padding: 1.5rem;
            text-align: center;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border: 1px solid #eee;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 6px 12px rgba(0, 0, 0, 0.15);
        }

        .action-icon {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: var(--primary-color);
        }

        .action-title {
            font-size: 1.2rem;
            margin-bottom: 0.5rem;
            color: var(--dark-color);
        }

        .action-description {
            color: #666;
            margin-bottom: 1.5rem;
            font-size: 0.9rem;
        }

        .btn {
            display: inline-block;
            padding: 0.8rem 1.5rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 1rem;
        }

        .btn:hover {
            background-color: var(--secondary-color);
        }

        .btn-admin {
            background-color: var(--accent-color);
        }

        .btn-admin:hover {
            background-color: #c0392b;
        }

        .btn-cashier {
            background-color: var(--cashier-color);
        }

        .btn-cashier:hover {
            background-color: var(--cashier-hover);
        }

        .logout-link {
            display: inline-block;
            margin-top: 2rem;
            color: var(--accent-color);
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .logout-link:hover {
            color: #c0392b;
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .dashboard-container {
                margin: 1rem;
                padding: 1rem;
            }

            .header {
                flex-direction: column;
                text-align: center;
            }

            .user-info {
                text-align: center;
                margin-top: 1rem;
            }

            .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <div class="dashboard-container">
        <div class="header">
            <h1 class="welcome-message">Bienvenido, <?php echo htmlspecialchars($_SESSION['nombre']); ?>!</h1>
            <div class="user-info">
                <?php
                $badgeClass = '';
                if ($_SESSION['rol'] === 'admin') {
                    $badgeClass = 'admin-badge';
                } elseif ($_SESSION['rol'] === 'cajero') {
                    $badgeClass = 'cashier-badge';
                } else {
                    $badgeClass = 'customer-badge';
                }
                ?>
                <span class="role-badge <?php echo $badgeClass; ?>">
                    <?php echo htmlspecialchars($_SESSION['rol']); ?>
                </span>
            </div>
        </div>

        <div class="dashboard-content">
            <?php if ($_SESSION['rol'] === 'admin' || $_SESSION['rol'] === 'cajero') : ?>
                <!-- Sección de Administración/Cajero -->
                <?php if ($_SESSION['rol'] === 'admin') : ?>
                    <h2 class="section-title">Administración del Sistema</h2>
                    <div class="actions-grid">
                        <div class="action-card">
                            <div class="action-icon">📦</div>
                            <h3 class="action-title">Gestión de Stock</h3>
                            <p class="action-description">Administra el inventario de productos</p>
                            <a href="admin_productos.php" class="btn btn-admin">Acceder</a>
                        </div>

                        <div class="action-card">
                            <div class="action-icon">🔄</div>
                            <h3 class="action-title">Comprar Stock</h3>
                            <p class="action-description">Adquirir nuevo inventario para la tienda</p>
                            <a href="comprar_stock.php" class="btn btn-admin">Acceder</a>
                        </div>

                        <div class="action-card">
                            <div class="action-icon">📊</div>
                            <h3 class="action-title">Reporte de Ventas</h3>
                            <p class="action-description">Visualiza y analiza las ventas realizadas</p>
                            <a href="admin_ventas.php" class="btn btn-admin">Acceder</a>
                        </div>

                        <div class="action-card">
                            <div class="action-icon">👥</div>
                            <h3 class="action-title">Gestión de Usuarios</h3>
                            <p class="action-description">Administra los usuarios del sistema</p>
                            <a href="gestion_usuarios.php" class="btn btn-admin">Acceder</a>
                        </div>

                        <div class="action-card">
                            <div class="action-icon">🆕</div>
                            <h3 class="action-title">Crear Nuevo Rol</h3>
                            <p class="action-description">Añade nuevos roles al sistema</p>
                            <a href="nuevo_rol.php" class="btn btn-admin">Crear Rol</a>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Sección de Cajero -->
                <h2 class="section-title">Operaciones de Venta</h2>
                <div class="actions-grid">
                    <div class="action-card">
                        <div class="action-icon">🛒</div>
                        <h3 class="action-title">Nueva Venta</h3>
                        <p class="action-description">Inicia un nuevo proceso de venta</p>
                        <a href="ventas.php" class="btn <?= $_SESSION['rol'] === 'cajero' ? 'btn-cashier' : '' ?>">Iniciar Venta</a>
                    </div>

                    <div class="action-card">
                        <div class="action-icon">🧾</div>
                        <h3 class="action-title">Historial de Ventas</h3>
                        <p class="action-description">Consulta ventas anteriores</p>
                        <a href="historial_ventas.php" class="btn <?= $_SESSION['rol'] === 'cajero' ? 'btn-cashier' : '' ?>">Ver Historial</a>
                    </div>
                </div>

            <?php endif; ?>

            <!-- Sección de Tienda (para todos) -->
            <h2 class="section-title">Tienda en Línea</h2>
            <div class="actions-grid">
                <div class="action-card">
                    <div class="action-icon">🛍️</div>
                    <h3 class="action-title">Productos</h3>
                    <p class="action-description">Explora nuestro catálogo</p>
                    <a href="productos.php" class="btn">Ver Productos</a>
                </div>

                <div class="action-card">
                    <div class="action-icon">🛒</div>
                    <h3 class="action-title">Carrito de Compras</h3>
                    <p class="action-description">Revisa tus artículos seleccionados</p>
                    <a href="carrito.php" class="btn">Ver Carrito</a>
                </div>

                <div class="action-card">
                    <div class="action-icon">📦</div>
                    <h3 class="action-title">Mis Pedidos</h3>
                    <p class="action-description">Consulta el estado de tus pedidos</p>
                    <a href="procesar_compra.php" class="btn">Ver Pedidos</a>
                </div>
            </div>

            <a href="logout.php" class="logout-link">Cerrar sesión</a>
        </div>
    </div>
</body>

</html>