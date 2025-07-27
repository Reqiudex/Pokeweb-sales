<?php
// db.php - Conexión a base de datos
$servername = "localhost";
$username = "root"; // Usuario por defecto XAMPP
$password = "";     // Contraseña por defecto XAMPP
$dbname = "sistema_tienda";

// Crear conexión
$conn = new mysqli($servername, $username, $password, $dbname);

// Verificar conexión
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// No cerramos la conexión aquí, se cerrará en cada script
