<?php
// Habilitar todos los errores para desarrollo
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();

// Verificar si el usuario es administrador
if (!isset($_SESSION['id_usuario']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Incluir conexión con manejo de errores
try {
    require __DIR__ . '/backend/db.php';

    // Verificación EXTRA de conexión
    if (!isset($conn) || !($conn instanceof mysqli)) {
        throw new Exception("Error en la configuración de la conexión a la base de datos");
    }

    if ($conn->connect_error) {
        throw new Exception("Error de conexión MySQL: " . $conn->connect_error);
    }
} catch (Exception $e) {
    die("Error al conectar con la base de datos: " . $e->getMessage());
}

// Procesar el formulario de creación
$mensaje = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Procesar creación de rol
    if (isset($_POST['crear_rol'])) {
        $nombre_rol = trim($_POST['nombre_rol'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');

        if (empty($nombre_rol)) {
            $error = "El nombre del rol es obligatorio";
        } else {
            try {
                // Verificar si el rol ya existe
                $consulta = $conn->prepare("SELECT id_rol FROM roles WHERE nombre_rol = ?");
                if (!$consulta) {
                    throw new Exception("Error al preparar la consulta: " . $conn->error);
                }

                $consulta->bind_param("s", $nombre_rol);
                if (!$consulta->execute()) {
                    throw new Exception("Error al verificar el rol: " . $consulta->error);
                }

                $resultado = $consulta->get_result();

                if ($resultado->num_rows > 0) {
                    $error = "El rol '" . htmlspecialchars($nombre_rol) . "' ya existe en el sistema";
                } else {
                    // Insertar el nuevo rol
                    $stmt = $conn->prepare("INSERT INTO roles (nombre_rol, descripcion) VALUES (?, ?)");
                    if (!$stmt) {
                        throw new Exception("Error al preparar la inserción: " . $conn->error);
                    }

                    $stmt->bind_param("ss", $nombre_rol, $descripcion);
                    if ($stmt->execute()) {
                        $mensaje = "Rol '" . htmlspecialchars($nombre_rol) . "' creado exitosamente";
                        // Limpiar los campos
                        $nombre_rol = '';
                        $descripcion = '';
                    } else {
                        throw new Exception("Error al guardar el rol: " . $stmt->error);
                    }
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                error_log("Error en nuevo_rol.php: " . $e->getMessage());
            }
        }
    }

    // Procesar eliminación de rol
    if (isset($_POST['eliminar_rol'])) {
        $id_rol = (int)($_POST['id_rol'] ?? 0);

        if ($id_rol > 0) {
            try {
                // Verificar si el rol está en uso
                $check = $conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE id_rol = ?");
                $check->bind_param("i", $id_rol);
                $check->execute();
                $result = $check->get_result()->fetch_assoc();

                if ($result['total'] > 0) {
                    $error = "No se puede eliminar el rol porque está asignado a usuarios";
                } else {
                    // Eliminar el rol
                    $stmt = $conn->prepare("DELETE FROM roles WHERE id_rol = ?");
                    $stmt->bind_param("i", $id_rol);

                    if ($stmt->execute()) {
                        $mensaje = "Rol eliminado correctamente";
                    } else {
                        throw new Exception("Error al eliminar el rol: " . $conn->error);
                    }
                }
            } catch (Exception $e) {
                $error = $e->getMessage();
                error_log("Error al eliminar rol: " . $e->getMessage());
            }
        }
    }
}

// Obtener lista de roles para mostrar
$roles = [];
try {
    $query = "SELECT id_rol, nombre_rol, descripcion FROM roles ORDER BY nombre_rol";
    $result = $conn->query($query);
    if ($result) {
        $roles = $result->fetch_all(MYSQLI_ASSOC);
    }
} catch (Exception $e) {
    error_log("Error al obtener roles: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Roles</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2980b9;
            --accent-color: #e74c3c;
            --light-color: #ecf0f1;
            --dark-color: #2c3e50;
            --success-color: #2ecc71;
            --error-color: #e74c3c;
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
            max-width: 800px;
            margin: 2rem auto;
            padding: 2rem;
            background-color: white;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0, 0, 0, 0.1);
        }

        h1,
        h2 {
            color: var(--dark-color);
            margin-bottom: 1.5rem;
            text-align: center;
        }

        .form-group {
            margin-bottom: 1.5rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
            color: var(--dark-color);
        }

        input[type="text"],
        textarea {
            width: 100%;
            padding: 0.8rem;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        textarea:focus {
            border-color: var(--primary-color);
            outline: none;
        }

        textarea {
            min-height: 100px;
            resize: vertical;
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

        .btn-danger {
            background-color: var(--error-color);
            color: white;
            padding: 0.5rem 1rem;
            border-radius: 5px;
            text-decoration: none;
            font-size: 0.9rem;
            transition: background-color 0.3s;
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .mensaje {
            padding: 1rem;
            margin-bottom: 1.5rem;
            border-radius: 5px;
            text-align: center;
        }

        .mensaje-exito {
            background-color: rgba(46, 204, 113, 0.2);
            color: var(--success-color);
            border: 1px solid var(--success-color);
        }

        .mensaje-error {
            background-color: rgba(231, 76, 60, 0.2);
            color: var(--error-color);
            border: 1px solid var(--error-color);
        }

        .roles-list {
            margin-top: 2rem;
            border-top: 2px solid var(--light-color);
            padding-top: 1.5rem;
        }

        .role-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 1rem;
            background-color: white;
            border: 1px solid #eee;
            border-radius: 5px;
            margin-bottom: 0.5rem;
        }

        .role-info {
            flex-grow: 1;
        }

        .role-name {
            font-weight: bold;
            color: var(--dark-color);
        }

        .role-desc {
            color: #666;
            font-size: 0.9rem;
        }

        .volver-link {
            display: inline-block;
            margin-top: 1.5rem;
            color: var(--primary-color);
            text-decoration: none;
            font-weight: bold;
            transition: color 0.3s ease;
        }

        .volver-link:hover {
            color: var(--secondary-color);
            text-decoration: underline;
        }

        @media (max-width: 768px) {
            .container {
                margin: 1rem;
                padding: 1rem;
            }

            .role-item {
                flex-direction: column;
                align-items: flex-start;
            }

            .btn-danger {
                margin-top: 0.5rem;
                width: 100%;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <h1>Gestión de Roles</h1>

        <?php if (!empty($mensaje)): ?>
            <div class="mensaje mensaje-exito"><?php echo htmlspecialchars($mensaje); ?></div>
        <?php endif; ?>

        <?php if (!empty($error)): ?>
            <div class="mensaje mensaje-error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <h2>Crear Nuevo Rol</h2>
        <form method="post">
            <div class="form-group">
                <label for="nombre_rol">Nombre del Rol*</label>
                <input type="text" id="nombre_rol" name="nombre_rol" required
                    value="<?php echo isset($nombre_rol) ? htmlspecialchars($nombre_rol) : ''; ?>">
                <small>Ejemplo: supervisor, gerente, etc.</small>
            </div>

            <div class="form-group">
                <label for="descripcion">Descripción</label>
                <textarea id="descripcion" name="descripcion"><?php echo isset($descripcion) ? htmlspecialchars($descripcion) : ''; ?></textarea>
                <small>Breve descripción de los permisos o funciones de este rol.</small>
            </div>

            <button type="submit" name="crear_rol" class="btn btn-admin">Crear Rol</button>
        </form>

        <div class="roles-list">
            <h2>Roles Existentes</h2>

            <?php if (!empty($roles)): ?>
                <?php foreach ($roles as $rol): ?>
                    <div class="role-item">
                        <div class="role-info">
                            <div class="role-name"><?= htmlspecialchars($rol['nombre_rol']) ?></div>
                            <div class="role-desc"><?= htmlspecialchars($rol['descripcion']) ?></div>
                        </div>
                        <form method="post" onsubmit="return confirm('¿Estás seguro de eliminar este rol?');">
                            <input type="hidden" name="id_rol" value="<?= $rol['id_rol'] ?>">
                            <button type="submit" name="eliminar_rol" class="btn-danger">Eliminar</button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p>No hay roles registrados.</p>
            <?php endif; ?>
        </div>

        <a href="dashboard.php" class="volver-link">← Volver al panel de administración</a>
    </div>
</body>

</html>