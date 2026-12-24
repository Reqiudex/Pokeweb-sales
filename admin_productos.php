<?php
session_start();
include 'backend/db.php';

/* 🔒 Comprobamos que exista sesión y sea admin */
if (!isset($_SESSION['rol']) || $_SESSION['rol'] !== 'admin') {
    header("Location: dashboard.php");
    exit();
}

/* ────────────  INSERTAR NUEVO PRODUCTO ──────────── */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['accion']) && $_POST['accion'] === 'agregar') {
    // Validación de datos
    $nombre = htmlspecialchars(trim($_POST['nombre']));
    $tipo = htmlspecialchars(trim($_POST['tipo']));
    $descripcion = htmlspecialchars(trim($_POST['descripcion']));
    $precio = floatval($_POST['precio_unitario']);
    $stock = intval($_POST['stock']);
    $imagen = filter_var(trim($_POST['imagen_url']), FILTER_SANITIZE_URL);

    $sql = "INSERT INTO productos (nombre, tipo, descripcion, precio_unitario, stock, imagen_url, fecha_creacion)
            VALUES (?, ?, ?, ?, ?, ?, NOW())";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssdis",
        $nombre,
        $tipo,
        $descripcion,
        $precio,
        $stock,
        $imagen
    );
    $stmt->execute();
    header("Location: admin_productos.php?msg=creado");
    exit();
}

/* ────────────  ELIMINAR PRODUCTO ──────────── */
if (isset($_GET['eliminar'])) {
    $id = intval($_GET['eliminar']);
    // Verificar si el producto existe antes de eliminar
    $check = $conn->query("SELECT id_producto FROM productos WHERE id_producto = $id");
    if ($check->num_rows > 0) {
        $conn->query("DELETE FROM productos WHERE id_producto = $id");
        header("Location: admin_productos.php?msg=borrado");
    } else {
        header("Location: admin_productos.php?msg=no_existe");
    }
    exit();
}

/* ────────────  ACTUALIZAR PRODUCTO ──────────── */
if (isset($_POST['accion']) && $_POST['accion'] === 'editar') {
    $id = intval($_POST['id_producto']);
    $nombre = htmlspecialchars(trim($_POST['nombre']));
    $tipo = htmlspecialchars(trim($_POST['tipo']));
    $descripcion = htmlspecialchars(trim($_POST['descripcion']));
    $precio = floatval($_POST['precio_unitario']);
    $stock = intval($_POST['stock']);
    $imagen = filter_var(trim($_POST['imagen_url']), FILTER_SANITIZE_URL);

    $sql = "UPDATE productos SET 
            nombre = ?, 
            tipo = ?, 
            descripcion = ?, 
            precio_unitario = ?, 
            stock = ?, 
            imagen_url = ?,
            fecha_actualizacion = NOW()
            WHERE id_producto = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param(
        "sssdisi",
        $nombre,
        $tipo,
        $descripcion,
        $precio,
        $stock,
        $imagen,
        $id
    );
    $stmt->execute();
    header("Location: admin_productos.php?msg=editado");
    exit();
}

/* ────────────  BÚSQUEDA Y FILTRADO ──────────── */
$where = "1=1";
if (isset($_GET['busqueda']) && !empty($_GET['busqueda'])) {
    $busqueda = $conn->real_escape_string($_GET['busqueda']);
    $where .= " AND (nombre LIKE '%$busqueda%' OR descripcion LIKE '%$busqueda%' OR tipo LIKE '%$busqueda%')";
}

if (isset($_GET['tipo']) && !empty($_GET['tipo'])) {
    $tipo = $conn->real_escape_string($_GET['tipo']);
    $where .= " AND tipo = '$tipo'";
}

/* ────────────  LISTAR PRODUCTOS CON PAGINACIÓN ──────────── */
$por_pagina = 10;
$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$inicio = ($pagina - 1) * $por_pagina;

// Obtener total de productos
$total_query = $conn->query("SELECT COUNT(*) as total FROM productos WHERE $where");
$total = $total_query->fetch_assoc()['total'];
$paginas = ceil($total / $por_pagina);

// Obtener productos paginados
$productos = $conn->query("SELECT * FROM productos WHERE $where ORDER BY id_producto DESC LIMIT $inicio, $por_pagina");

// Obtener tipos únicos para el filtro
$tipos = $conn->query("SELECT DISTINCT tipo FROM productos ORDER BY tipo");
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin | Gestión Completa de Stock</title>
    <style>
        :root {
            --primary: #3498db;
            --secondary: #2980b9;
            --danger: #e74c3c;
            --success: #2ecc71;
            --warning: #f39c12;
            --dark: #2c3e50;
            --light: #ecf0f1;
            --gray: #95a5a6;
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

        .container {
            max-width: 1200px;
            margin: 20px auto;
            padding: 25px;
            background: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        h1,
        h2,
        h3 {
            color: var(--dark);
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

        .btn {
            display: inline-block;
            padding: 10px 20px;
            border: none;
            border-radius: 6px;
            cursor: pointer;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background-color: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background-color: var(--secondary);
        }

        .btn-success {
            background-color: var(--success);
            color: white;
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        .btn-danger {
            background-color: var(--danger);
            color: white;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-warning {
            background-color: var(--warning);
            color: white;
        }

        .btn-warning:hover {
            background-color: #e67e22;
        }

        .btn-gray {
            background-color: var(--gray);
            color: white;
        }

        .btn-gray:hover {
            background-color: #7f8c8d;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-control {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 16px;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(52, 152, 219, 0.2);
        }

        .form-row {
            display: flex;
            flex-wrap: wrap;
            margin: 0 -10px;
        }

        .form-col {
            flex: 1;
            padding: 0 10px;
            min-width: 250px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            font-size: 15px;
        }

        th,
        td {
            padding: 12px 15px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--primary);
            color: white;
            font-weight: 500;
        }

        tr:nth-child(even) {
            background-color: #f9f9f9;
        }

        tr:hover {
            background-color: #f1f1f1;
        }

        .img-thumbnail {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            border: 1px solid #ddd;
        }

        .badge {
            display: inline-block;
            padding: 3px 8px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: bold;
        }

        .badge-success {
            background-color: var(--success);
            color: white;
        }

        .badge-warning {
            background-color: var(--warning);
            color: white;
        }

        .badge-danger {
            background-color: var(--danger);
            color: white;
        }

        .alert {
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 6px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .pagination {
            display: flex;
            justify-content: center;
            margin-top: 30px;
        }

        .page-item {
            margin: 0 5px;
        }

        .page-link {
            padding: 8px 15px;
            border: 1px solid #ddd;
            border-radius: 4px;
            color: var(--primary);
            text-decoration: none;
        }

        .page-link:hover {
            background-color: #f1f1f1;
        }

        .page-item.active .page-link {
            background-color: var(--primary);
            color: white;
            border-color: var(--primary);
        }

        .search-filter {
            background-color: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 30px;
        }

        .actions {
            display: flex;
            gap: 5px;
        }

        .stock-low {
            color: var(--danger);
            font-weight: bold;
        }

        .stock-medium {
            color: var(--warning);
            font-weight: bold;
        }

        .stock-high {
            color: var(--success);
            font-weight: bold;
        }

        @media (max-width: 768px) {
            .container {
                padding: 15px;
            }

            .form-col {
                flex: 100%;
                margin-bottom: 15px;
            }

            .header {
                flex-direction: column;
                align-items: flex-start;
            }

            table {
                font-size: 14px;
            }

            th,
            td {
                padding: 8px 10px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Gestión Completa de Stock</h1>
            <a href="dashboard.php" class="btn btn-primary">
                ← Volver al Panel
            </a>
        </div>

        <?php if (isset($_GET['msg'])): ?>
            <div class="alert <?= $_GET['msg'] === 'no_existe' ? 'alert-danger' : 'alert-success' ?>">
                <?php
                switch ($_GET['msg']) {
                    case 'creado':
                        echo 'Producto agregado correctamente.';
                        break;
                    case 'editado':
                        echo 'Producto actualizado correctamente.';
                        break;
                    case 'borrado':
                        echo 'Producto eliminado correctamente.';
                        break;
                    case 'no_existe':
                        echo 'Error: El producto no existe.';
                        break;
                }
                ?>
            </div>
        <?php endif; ?>

        <!-- Sección de Búsqueda y Filtros -->
        <div class="search-filter">
            <form method="GET" action="admin_productos.php">
                <div class="form-row">
                    <div class="form-col">
                        <input type="text" name="busqueda" class="form-control"
                            placeholder="Buscar productos..." value="<?= isset($_GET['busqueda']) ? htmlspecialchars($_GET['busqueda']) : '' ?>">
                    </div>
                    <div class="form-col">
                        <select name="tipo" class="form-control">
                            <option value="">Todos los tipos</option>
                            <?php while ($tipo = $tipos->fetch_assoc()): ?>
                                <option value="<?= $tipo['tipo'] ?>" <?= isset($_GET['tipo']) && $_GET['tipo'] == $tipo['tipo'] ? 'selected' : '' ?>>
                                    <?= $tipo['tipo'] ?>
                                </option>
                            <?php endwhile; ?>
                        </select>
                    </div>
                    <div class="form-col">
                        <button type="submit" class="btn btn-primary" style="width: 100%;">Buscar</button>
                    </div>
                    <div class="form-col">
                        <a href="admin_productos.php" class="btn btn-gray" style="width: 100%; display: block; text-align: center;">
                            Limpiar filtros
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Formulario para agregar/editar productos -->
        <h2><?= isset($_GET['editar']) ? 'Editar Producto' : 'Agregar Nuevo Producto' ?></h2>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="accion" value="<?= isset($_GET['editar']) ? 'editar' : 'agregar' ?>">

            <?php if (isset($_GET['editar'])): ?>
                <?php
                $id_editar = intval($_GET['editar']);
                $producto_editar = $conn->query("SELECT * FROM productos WHERE id_producto = $id_editar")->fetch_assoc();
                ?>
                <input type="hidden" name="id_producto" value="<?= $producto_editar['id_producto'] ?>">
            <?php endif; ?>

            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="nombre">Nombre del Producto</label>
                        <input type="text" id="nombre" name="nombre" class="form-control" required
                            value="<?= isset($producto_editar) ? htmlspecialchars($producto_editar['nombre']) : '' ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="tipo">Tipo/Categoría</label>
                        <input type="text" id="tipo" name="tipo" class="form-control" required
                            value="<?= isset($producto_editar) ? htmlspecialchars($producto_editar['tipo']) : '' ?>">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion" class="form-control" rows="3" required><?= isset($producto_editar) ? htmlspecialchars($producto_editar['descripcion']) : '' ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-col">
                    <div class="form-group">
                        <label for="precio_unitario">Precio Unitario</label>
                        <input type="number" id="precio_unitario" name="precio_unitario" class="form-control" step="0.01" min="0" required
                            value="<?= isset($producto_editar) ? $producto_editar['precio_unitario'] : '' ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="stock">Stock Disponible</label>
                        <input type="number" id="stock" name="stock" class="form-control" min="0" required
                            value="<?= isset($producto_editar) ? $producto_editar['stock'] : '' ?>">
                    </div>
                </div>
                <div class="form-col">
                    <div class="form-group">
                        <label for="imagen_url">URL de la Imagen</label>
                        <input type="text" id="imagen_url" name="imagen_url" class="form-control" required
                            value="<?= isset($producto_editar) ? htmlspecialchars($producto_editar['imagen_url']) : '' ?>">
                    </div>
                </div>
            </div>

            <div class="form-group">
                <button type="submit" class="btn btn-success">
                    <?= isset($_GET['editar']) ? 'Actualizar Producto' : 'Agregar Producto' ?>
                </button>

                <?php if (isset($_GET['editar'])): ?>
                    <a href="admin_productos.php" class="btn btn-danger">Cancelar</a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Listado de productos -->
        <h2>Inventario de Productos (<?= $total ?>)</h2>

        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Producto</th>
                    <th>Tipo</th>
                    <th>Precio</th>
                    <th>Stock</th>
                    <th>Imagen</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($producto = $productos->fetch_assoc()): ?>
                    <tr>
                        <td><?= $producto['id_producto'] ?></td>
                        <td>
                            <strong><?= htmlspecialchars($producto['nombre']) ?></strong><br>
                            <small><?= htmlspecialchars($producto['descripcion']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($producto['tipo']) ?></td>
                        <td>$<?= number_format($producto['precio_unitario'], 2) ?></td>
                        <td class="<?= $producto['stock'] < 5 ? 'stock-low' : ($producto['stock'] < 15 ? 'stock-medium' : 'stock-high') ?>">
                            <?= $producto['stock'] ?>
                        </td>
                        <td>
                            <img src="<?= htmlspecialchars($producto['imagen_url']) ?>" alt="<?= htmlspecialchars($producto['nombre']) ?>" class="img-thumbnail" loading="lazy" decoding="async">
                        </td>
                        <td>
                            <div class="actions">
                                <a href="?editar=<?= $producto['id_producto'] ?>" class="btn btn-warning">Editar</a>
                                <a href="?eliminar=<?= $producto['id_producto'] ?>" class="btn btn-danger"
                                    onclick="return confirm('¿Estás seguro de eliminar este producto?')">Eliminar</a>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>

        <!-- Paginación -->
        <?php if ($paginas > 1): ?>
            <div class="pagination">
                <?php if ($pagina > 1): ?>
                    <a href="?pagina=<?= $pagina - 1 ?><?= isset($_GET['busqueda']) ? '&busqueda=' . urlencode($_GET['busqueda']) : '' ?><?= isset($_GET['tipo']) ? '&tipo=' . urlencode($_GET['tipo']) : '' ?>" class="page-item page-link">Anterior</a>
                <?php endif; ?>

                <?php for ($i = 1; $i <= $paginas; $i++): ?>
                    <a href="?pagina=<?= $i ?><?= isset($_GET['busqueda']) ? '&busqueda=' . urlencode($_GET['busqueda']) : '' ?><?= isset($_GET['tipo']) ? '&tipo=' . urlencode($_GET['tipo']) : '' ?>"
                        class="page-item page-link <?= $i == $pagina ? 'active' : '' ?>"><?= $i ?></a>
                <?php endfor; ?>

                <?php if ($pagina < $paginas): ?>
                    <a href="?pagina=<?= $pagina + 1 ?><?= isset($_GET['busqueda']) ? '&busqueda=' . urlencode($_GET['busqueda']) : '' ?><?= isset($_GET['tipo']) ? '&tipo=' . urlencode($_GET['tipo']) : '' ?>" class="page-item page-link">Siguiente</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <!-- Exportar datos -->
        <div style="margin-top: 30px; text-align: right;">
            <a href="exportar_productos.php" class="btn btn-primary">Exportar a Excel</a>
        </div>
    </div>

    <script>
        // Validación antes de eliminar
        function confirmarEliminacion() {
            return confirm('¿Estás seguro de eliminar este producto? Esta acción no se puede deshacer.');
        }

        // Mostrar vista previa de imagen al editar/agregar
        document.getElementById('imagen_url').addEventListener('change', function() {
            const preview = document.getElementById('imagen-preview');
            if (this.value) {
                preview.src = this.value;
                preview.style.display = 'block';
            } else {
                preview.style.display = 'none';
            }
        });
    </script>
</body>

</html>