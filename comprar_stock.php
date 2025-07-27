<?php
session_start();

// Habilitar mostrar errores (para desarrollo)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// 1. Verificar si el usuario está logueado
if (!isset($_SESSION['id_usuario'])) {
    $_SESSION['error'] = "Debes iniciar sesión primero";
    header("Location: index.php");
    exit();
}

// 2. Incluir conexión a la base de datos
require 'backend/db.php';

// Verificar conexión
if (!isset($conn) || $conn->connect_error) {
    die("Error de conexión a la base de datos: " . $conn->connect_error);
}

// 3. Verificar rol de administrador
$sql_rol = "SELECT id_rol FROM usuarios WHERE id_usuario = ?";
$stmt = $conn->prepare($sql_rol);
$stmt->bind_param("i", $_SESSION['id_usuario']);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 0) {
    $_SESSION['error'] = "Usuario no encontrado";
    header("Location: index.php");
    exit();
}

$usuario = $result->fetch_assoc();
if ($usuario['id_rol'] != 1) { // 1 = admin
    $_SESSION['error'] = "Acceso denegado: Solo para administradores";
    header("Location: index.php");
    exit();
}

// Procesar compra de stock
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $id_producto = $_POST['id_producto'];
    $cantidad = intval($_POST['cantidad']);
    $proveedor = htmlspecialchars($_POST['proveedor']);
    $costo_unitario = floatval($_POST['costo_unitario']);

    // Validaciones
    if ($cantidad <= 0 || $costo_unitario <= 0) {
        $_SESSION['error'] = "Cantidad y costo deben ser mayores a cero";
    } else {
        try {
            $conn->begin_transaction();

            // 1. Actualizar stock del producto
            $sql_update = "UPDATE productos 
                          SET stock = stock + ?, 
                              fecha_actualizacion = NOW() 
                          WHERE id_producto = ?";
            $stmt_update = $conn->prepare($sql_update);
            $stmt_update->bind_param("ii", $cantidad, $id_producto);
            $stmt_update->execute();

            // 2. Registrar la compra en el historial
            $sql_insert = "INSERT INTO compras_stock 
                          (id_producto, cantidad, proveedor, costo_unitario) 
                          VALUES (?, ?, ?, ?)";
            $stmt_insert = $conn->prepare($sql_insert);
            $stmt_insert->bind_param("iisd", $id_producto, $cantidad, $proveedor, $costo_unitario);
            $stmt_insert->execute();

            $conn->commit();
            $_SESSION['exito'] = "Compra registrada y stock actualizado correctamente";
        } catch (Exception $e) {
            $conn->rollback();
            $_SESSION['error'] = "Error al procesar la compra: " . $e->getMessage();
        }

        header("Location: comprar_stock.php");
        exit();
    }
}

// Obtener lista de productos
$productos = [];
$sql_productos = "SELECT id_producto, nombre, stock FROM productos ORDER BY nombre";
$result = $conn->query($sql_productos);
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $productos[] = $row;
    }
}

// Obtener historial de compras (versión simplificada sin JOIN con usuarios)
$historial = [];
$sql_historial = "SELECT cs.*, p.nombre as producto_nombre 
                 FROM compras_stock cs
                 JOIN productos p ON cs.id_producto = p.id_producto
                 ORDER BY cs.fecha_compra DESC
                 LIMIT 20";
$result_historial = $conn->query($sql_historial);
if ($result_historial->num_rows > 0) {
    while ($row = $result_historial->fetch_assoc()) {
        $historial[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Comprar Stock - Administrador</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .card {
            border-radius: 15px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
        }

        .table-responsive {
            max-height: 500px;
            overflow-y: auto;
        }

        .form-section {
            background-color: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
        }

        .navbar {
            margin-bottom: 20px;
        }
    </style>
</head>

<body>
    <!-- Barra de navegación simplificada -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark">
        <div class="container">
            <a class="navbar-brand" href="dashboard.php">Sistema de Inventario</a>
            <div class="collapse navbar-collapse">
                <ul class="navbar-nav me-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="dashboard.php"><i class="bi bi-house-door"></i> Inicio</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="comprar_stock.php"><i class="bi bi-cart-plus"></i> Compras</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="admin_productos.php"><i class="bi bi-box-seam"></i> Productos</a>
                    </li>
                </ul>
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" href="logout.php"><i class="bi bi-box-arrow-right"></i> Cerrar sesión</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container py-3">
        <div class="row mb-4">
            <div class="col">
                <h1 class="text-center"><i class="bi bi-cart-plus"></i> Compras de Stock</h1>
                <p class="text-center text-muted">Sistema exclusivo para administradores</p>
            </div>
        </div>

        <?php if (isset($_SESSION['error'])): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $_SESSION['error'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['error']); ?>
        <?php endif; ?>

        <?php if (isset($_SESSION['exito'])): ?>
            <div class="alert alert-success alert-dismissible fade show">
                <?= $_SESSION['exito'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            <?php unset($_SESSION['exito']); ?>
        <?php endif; ?>

        <div class="row mb-4">
            <div class="col-md-6 mb-4">
                <div class="card h-100">
                    <div class="card-header bg-primary text-white">
                        <h5 class="mb-0"><i class="bi bi-plus-circle"></i> Registrar Nueva Compra</h5>
                    </div>
                    <div class="card-body form-section">
                        <form method="POST" action="comprar_stock.php">
                            <div class="mb-3">
                                <label for="id_producto" class="form-label">Producto</label>
                                <select class="form-select" id="id_producto" name="id_producto" required>
                                    <option value="">Seleccionar producto...</option>
                                    <?php foreach ($productos as $producto): ?>
                                        <option value="<?= $producto['id_producto'] ?>">
                                            <?= htmlspecialchars($producto['nombre']) ?> (Stock: <?= $producto['stock'] ?>)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="cantidad" class="form-label">Cantidad</label>
                                <input type="number" class="form-control" id="cantidad" name="cantidad" min="1" required>
                            </div>

                            <div class="mb-3">
                                <label for="proveedor" class="form-label">Proveedor</label>
                                <input type="text" class="form-control" id="proveedor" name="proveedor" required>
                            </div>

                            <div class="mb-3">
                                <label for="costo_unitario" class="form-label">Costo Unitario ($)</label>
                                <input type="number" class="form-control" id="costo_unitario" name="costo_unitario" step="0.01" min="0.01" required>
                            </div>

                            <button type="submit" class="btn btn-primary w-100">
                                <i class="bi bi-save"></i> Registrar Compra
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card h-100">
                    <div class="card-header bg-info text-white">
                        <h5 class="mb-0"><i class="bi bi-clock-history"></i> Historial de Compras (Últimas 20)</h5>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead class="table-light">
                                    <tr>
                                        <th>Producto</th>
                                        <th>Cantidad</th>
                                        <th>Proveedor</th>
                                        <th>Costo Unitario</th>
                                        <th>Total</th>
                                        <th>Fecha</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($historial)): ?>
                                        <?php foreach ($historial as $compra): ?>
                                            <tr>
                                                <td><?= htmlspecialchars($compra['producto_nombre']) ?></td>
                                                <td><?= $compra['cantidad'] ?></td>
                                                <td><?= htmlspecialchars($compra['proveedor']) ?></td>
                                                <td>$<?= number_format($compra['costo_unitario'], 2) ?></td>
                                                <td>$<?= number_format($compra['cantidad'] * $compra['costo_unitario'], 2) ?></td>
                                                <td><?= date('d/m/Y H:i', strtotime($compra['fecha_compra'])) ?></td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="6" class="text-center">No hay registros de compras</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Validación del formulario de compra
        document.querySelector('form').addEventListener('submit', function(e) {
            const cantidad = document.getElementById('cantidad').value;
            const costo = document.getElementById('costo_unitario').value;

            if (cantidad <= 0 || costo <= 0) {
                e.preventDefault();
                alert('La cantidad y el costo deben ser mayores a cero');
            }
        });
    </script>
</body>

</html>