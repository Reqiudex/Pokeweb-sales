<?php
session_start();
// Verificar si el usuario es administrador
if (!isset($_SESSION['nombre']) || $_SESSION['rol'] !== 'admin') {
    header("Location: login.php");
    exit();
}

// Conexión a la base de datos
require_once 'backend/db.php'; // Asume que tienes un archivo de conexión

// Obtener lista de usuarios
$query_usuarios = "SELECT u.*, r.nombre_rol FROM usuarios u JOIN roles r ON u.id_rol = r.id_rol ORDER BY u.id_usuario";
$result_usuarios = $conn->query($query_usuarios);

// Obtener lista de roles
$query_roles = "SELECT * FROM roles";
$result_roles = $conn->query($query_roles);

// Procesar formulario de agregar/editar usuario
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['agregar_usuario'])) {
        // Agregar nuevo usuario
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $correo = $conn->real_escape_string($_POST['correo']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $id_rol = intval($_POST['id_rol']);

        $query = "INSERT INTO usuarios (nombre, correo, contraseña, id_rol) VALUES ('$nombre', '$correo', '$password', $id_rol)";
        $conn->query($query);
        $_SESSION['mensaje'] = 'Usuario agregado correctamente';
        $_SESSION['tipo_mensaje'] = 'success';
        header("Location: gestion_usuarios.php");
        exit();
    } elseif (isset($_POST['editar_usuario'])) {
        // Editar usuario existente
        $id_usuario = intval($_POST['id_usuario']);
        $nombre = $conn->real_escape_string($_POST['nombre']);
        $correo = $conn->real_escape_string($_POST['correo']);
        $id_rol = intval($_POST['id_rol']);

        $query = "UPDATE usuarios SET nombre='$nombre', correo='$correo', id_rol=$id_rol WHERE id_usuario=$id_usuario";

        // Si se proporcionó una nueva contraseña, actualizarla
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $query = "UPDATE usuarios SET nombre='$nombre', correo='$correo', contraseña='$password', id_rol=$id_rol WHERE id_usuario=$id_usuario";
        }

        $conn->query($query);
        $_SESSION['mensaje'] = 'Usuario editado correctamente';
        $_SESSION['tipo_mensaje'] = 'success';
        header("Location: gestion_usuarios.php");
        exit();
    }
}

// Procesar eliminación de usuario
if (isset($_GET['eliminar'])) {
    $id_usuario = intval($_GET['eliminar']);
    // No permitir eliminar al propio administrador
    if ($id_usuario != $_SESSION['id_usuario']) {
        $query = "DELETE FROM usuarios WHERE id_usuario=$id_usuario";
        $conn->query($query);
        $_SESSION['mensaje'] = 'Usuario eliminado correctamente';
        $_SESSION['tipo_mensaje'] = 'success';
    } else {
        $_SESSION['mensaje'] = 'No se puede eliminar al propio administrador';
        $_SESSION['tipo_mensaje'] = 'danger';
    }
    header("Location: gestion_usuarios.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Usuarios</title>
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
        }

        .container {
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

        h1 {
            color: var(--dark-color);
        }

        .btn {
            display: inline-block;
            padding: 0.6rem 1.2rem;
            background-color: var(--primary-color);
            color: white;
            text-decoration: none;
            border-radius: 5px;
            font-weight: bold;
            transition: background-color 0.3s ease;
            border: none;
            cursor: pointer;
            font-size: 0.9rem;
        }

        .btn:hover {
            background-color: var(--secondary-color);
        }

        .btn-danger {
            background-color: var(--accent-color);
        }

        .btn-danger:hover {
            background-color: #c0392b;
        }

        .btn-success {
            background-color: var(--success-color);
        }

        .btn-success:hover {
            background-color: #27ae60;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 2rem;
        }

        th,
        td {
            padding: 0.8rem;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        th {
            background-color: var(--light-color);
            font-weight: bold;
        }

        tr:hover {
            background-color: #f9f9f9;
        }

        .actions {
            display: flex;
            gap: 0.5rem;
        }

        .form-container {
            background-color: white;
            padding: 1.5rem;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
            margin-bottom: 2rem;
        }

        .form-group {
            margin-bottom: 1rem;
        }

        label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: bold;
        }

        input,
        select {
            width: 100%;
            padding: 0.6rem;
            border: 1px solid #ddd;
            border-radius: 4px;
            font-size: 1rem;
        }

        .hidden {
            display: none;
        }

        .alert {
            padding: 0.8rem;
            margin-bottom: 1rem;
            border-radius: 4px;
        }

        .alert-success {
            background-color: #d4edda;
            color: #155724;
        }

        .alert-danger {
            background-color: #f8d7da;
            color: #721c24;
        }

        @media (max-width: 768px) {
            .container {
                margin: 1rem;
                padding: 1rem;
            }

            .actions {
                flex-direction: column;
            }

            .btn {
                width: 100%;
                margin-bottom: 0.5rem;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>Gestión de Usuarios</h1>
            <a href="dashboard.php" class="btn">Volver al Panel</a>
        </div>

        <?php if (isset($_SESSION['mensaje'])): ?>
            <div class="alert alert-<?php echo $_SESSION['tipo_mensaje']; ?>">
                <?php echo $_SESSION['mensaje']; ?>
            </div>
            <?php unset($_SESSION['mensaje']);
            unset($_SESSION['tipo_mensaje']); ?>
        <?php endif; ?>

        <!-- Formulario para agregar/editar usuario -->
        <div class="form-container">
            <h2 id="form-title">Agregar Nuevo Usuario</h2>
            <form id="usuario-form" method="POST">
                <input type="hidden" id="id_usuario" name="id_usuario" value="">

                <div class="form-group">
                    <label for="nombre">Nombre:</label>
                    <input type="text" id="nombre" name="nombre" required>
                </div>

                <div class="form-group">
                    <label for="correo">Correo Electrónico:</label>
                    <input type="email" id="correo" name="correo" required>
                </div>

                <div class="form-group">
                    <label for="password">Contraseña:</label>
                    <input type="password" id="password" name="password">
                    <small>Dejar en blanco para no cambiar (al editar)</small>
                </div>

                <div class="form-group">
                    <label for="id_rol">Rol:</label>
                    <select id="id_rol" name="id_rol" required>
                        <?php while ($rol = $result_roles->fetch_assoc()): ?>
                            <option value="<?php echo $rol['id_rol']; ?>"><?php echo $rol['nombre_rol']; ?></option>
                        <?php endwhile; ?>
                        <?php $result_roles->data_seek(0); ?>
                    </select>
                </div>

                <button type="submit" name="agregar_usuario" id="submit-btn" class="btn btn-success">Agregar Usuario</button>
                <button type="button" id="cancel-edit" class="btn btn-danger hidden">Cancelar Edición</button>
            </form>
        </div>

        <!-- Tabla de usuarios -->
        <h2>Lista de Usuarios</h2>
        <table>
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre</th>
                    <th>Correo</th>
                    <th>Rol</th>
                    <th>Fecha Registro</th>
                    <th>Acciones</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($usuario = $result_usuarios->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $usuario['id_usuario']; ?></td>
                        <td><?php echo htmlspecialchars($usuario['nombre']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['correo']); ?></td>
                        <td><?php echo htmlspecialchars($usuario['nombre_rol']); ?></td>
                        <td><?php echo $usuario['fecha_registro']; ?></td>
                        <td class="actions">
                            <button onclick="editarUsuario(
                            <?php echo $usuario['id_usuario']; ?>, 
                            '<?php echo addslashes($usuario['nombre']); ?>', 
                            '<?php echo addslashes($usuario['correo']); ?>', 
                            <?php echo $usuario['id_rol']; ?>
                        )" class="btn">Editar</button>

                            <?php if ($usuario['id_usuario'] != $_SESSION['id_usuario']): ?>
                                <a href="gestion_usuarios.php?eliminar=<?php echo $usuario['id_usuario']; ?>" class="btn btn-danger" onclick="return confirm('¿Estás seguro de eliminar este usuario? Se eliminarán también todas sus ventas asociadas.')">Eliminar</a>
                            <?php else: ?>
                                <button class="btn" disabled>Eliminar</button>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>

    <script>
        function editarUsuario(id, nombre, correo, id_rol) {
            document.getElementById('form-title').textContent = 'Editar Usuario';
            document.getElementById('id_usuario').value = id;
            document.getElementById('nombre').value = nombre;
            document.getElementById('correo').value = correo;
            document.getElementById('id_rol').value = id_rol;
            document.getElementById('password').placeholder = 'Nueva contraseña (opcional)';

            // Cambiar el botón de submit
            document.getElementById('submit-btn').name = 'editar_usuario';
            document.getElementById('submit-btn').textContent = 'Guardar Cambios';

            // Mostrar botón de cancelar
            document.getElementById('cancel-edit').classList.remove('hidden');

            // Desplazarse al formulario
            document.getElementById('usuario-form').scrollIntoView({
                behavior: 'smooth'
            });
        }

        document.getElementById('cancel-edit').addEventListener('click', function() {
            resetForm();
        });

        function resetForm() {
            document.getElementById('usuario-form').reset();
            document.getElementById('form-title').textContent = 'Agregar Nuevo Usuario';
            document.getElementById('id_usuario').value = '';
            document.getElementById('password').placeholder = '';

            // Restaurar el botón de submit
            document.getElementById('submit-btn').name = 'agregar_usuario';
            document.getElementById('submit-btn').textContent = 'Agregar Usuario';

            // Ocultar botón de cancelar
            document.getElementById('cancel-edit').classList.add('hidden');
        }
    </script>
</body>

</html>