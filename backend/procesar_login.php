<?php
session_start();
include 'db.php';

$error = null;

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $error = 'Método de solicitud no válido';
} elseif (empty($_POST['correo']) || empty($_POST['contrasena'])) {
    $error = 'Por favor complete todos los campos';
} else {
    $correo = trim($_POST['correo']);
    $contrasena = $_POST['contrasena'];

    // Buscar usuario
    $sql = "SELECT U.id_usuario, U.nombre, U.contraseña, R.nombre_rol 
            FROM Usuarios U 
            JOIN Roles R ON U.id_rol = R.id_rol 
            WHERE U.correo = ?";
    $stmt = $conn->prepare($sql);

    if ($stmt === false) {
        $error = 'Error al preparar la consulta';
    } else {
        $stmt->bind_param("s", $correo);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows == 1) {
            $usuario = $result->fetch_assoc();

            // Verificar contraseña (usando hash en producción)
            if (password_verify($contrasena, $usuario['contraseña'])) {
                $_SESSION['id_usuario'] = $usuario['id_usuario'];
                $_SESSION['nombre'] = $usuario['nombre'];
                $_SESSION['rol'] = $usuario['nombre_rol'];
                $stmt->close();
                $conn->close();
                header("Location: ../dashboard.php");
                exit();
            } else {
                $error = 'Contraseña incorrecta';
            }
        } else {
            $error = 'Usuario no encontrado';
        }
        $stmt->close();
    }
    $conn->close();
}

if ($error !== null) {
    $_SESSION['error'] = $error;
    header("Location: index.php");
    exit();
}
