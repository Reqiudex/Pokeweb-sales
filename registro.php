<?php
session_start();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <title>Crear Cuenta - Tienda Pokémon</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Crear cuenta en la PokéTienda.">
    <meta name="robots" content="noindex">
    <style>
        body {
            background: #f0f4f8;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            display: flex;
            justify-content: center;
            align-items: center;
            height: 100vh;
            margin: 0;
        }

        .registro-container {
            background: white;
            padding: 30px 40px;
            border-radius: 15px;
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
            width: 320px;
            text-align: center;
        }

        h1 {
            margin-bottom: 25px;
            color: #333;
            font-weight: 700;
            font-size: 1.8rem;
        }

        form {
            display: flex;
            flex-direction: column;
            gap: 18px;
        }

        label {
            text-align: left;
            font-weight: 600;
            color: #555;
            font-size: 0.9rem;
        }

        input[type="text"],
        input[type="email"],
        input[type="password"] {
            padding: 12px 15px;
            font-size: 1rem;
            border: 1.8px solid #ccc;
            border-radius: 10px;
            transition: border-color 0.3s ease;
        }

        input[type="text"]:focus,
        input[type="email"]:focus,
        input[type="password"]:focus {
            border-color: #4a90e2;
            outline: none;
            box-shadow: 0 0 5px rgba(74, 144, 226, 0.5);
        }

        button {
            padding: 12px 15px;
            font-size: 1rem;
            font-weight: 600;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            background: linear-gradient(135deg, #4a90e2, #357ABD);
            color: white;
            transition: background 0.3s ease;
        }

        button:hover {
            background: linear-gradient(135deg, #357ABD, #2a5e9e);
        }

        .error-message {
            margin-top: 12px;
            color: #e74c3c;
            font-weight: 600;
            font-size: 0.9rem;
        }

        .volver-login {
            margin-top: 15px;
            font-size: 0.9rem;
            color: #4a90e2;
            text-decoration: none;
            font-weight: 600;
        }

        .volver-login:hover {
            text-decoration: underline;
        }
    </style>
</head>

<body>
    <div class="registro-container">
        <h1>Crear cuenta</h1>

        <form method="POST" action="registro_procesar.php" autocomplete="off">
            <label for="nombre">Nombre completo:</label>
            <input type="text" name="nombre" id="nombre" required autocomplete="name" />

            <label for="correo">Correo electrónico:</label>
            <input type="email" name="correo" id="correo" required autocomplete="email" />

            <label for="contrasena">Contraseña:</label>
            <input type="password" name="contrasena" id="contrasena" required autocomplete="new-password" />

            <!-- No hay opción para rol, siempre será cliente -->
            <button type="submit">Crear cuenta</button>
        </form>

        <a href="index.php" class="volver-login">Volver al login</a>

        <?php
        if (isset($_SESSION['error'])) {
            echo "<p class='error-message'>" . htmlspecialchars($_SESSION['error']) . "</p>";
            unset($_SESSION['error']);
        }
        if (isset($_SESSION['success'])) {
            echo "<p style='color: green; font-weight: 600; margin-top: 12px;'>" . htmlspecialchars($_SESSION['success']) . "</p>";
            unset($_SESSION['success']);
        }
        ?>
    </div>
</body>

</html>