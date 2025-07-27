<?php
// Incluir la conexión
require_once __DIR__ . '/backend/db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nombre = $_POST['nombre'] ?? '';
    $correo = $_POST['correo'] ?? '';
    $contraseña = $_POST['contrasena'] ?? '';

    // Validar que todos los campos estén completos
    if (empty($nombre) || empty($correo) || empty($contraseña)) {
        echo "<p style='color:red;'>Por favor completa todos los campos.</p>";
        exit;
    }

    // Encriptar contraseña
    $password_hash = password_hash($contraseña, PASSWORD_DEFAULT);
    $rol = 3; // Cliente por defecto
    $fecha_registro = date('Y-m-d H:i:s');

    // Preparar consulta
    $stmt = $conn->prepare("INSERT INTO usuarios (nombre, correo, contraseña, id_rol, fecha_registro) VALUES (?, ?, ?, ?, ?)");

    if (!$stmt) {
        die("Error en prepare: " . $conn->error);
    }

    // s = string, i = integer
    $stmt->bind_param("sssis", $nombre, $correo, $password_hash, $rol, $fecha_registro);

    if ($stmt->execute()) {
        // Éxito: mostrar mensaje con botón
        echo "
        <div style='
            font-family: Arial, sans-serif;
            max-width: 400px;
            margin: 50px auto;
            padding: 20px;
            border: 2px solid #4CAF50;
            border-radius: 10px;
            background-color: #f0fff0;
            text-align: center;
        '>
            <h2 style='color: #4CAF50;'>¡Felicidades, $nombre!</h2>
            <p>Tu cuenta ha sido creada correctamente.</p>
            <a href='index.php' style='
                display: inline-block;
                margin-top: 15px;
                padding: 10px 20px;
                background-color: #4CAF50;
                color: white;
                text-decoration: none;
                border-radius: 5px;
                font-weight: bold;
            '>Volver al inicio</a>
        </div>";
    } else {
        echo "<p style='color:red;'>Error al crear la cuenta: " . $stmt->error . "</p>";
    }

    $stmt->close();
}

$conn->close();
