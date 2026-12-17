<?php
session_start();
?>

<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8" />
    <title>Login - Tienda Ejemplo</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Ingreso a la PokéTienda.">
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

        .login-container {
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

        input[type="email"],
        input[type="password"] {
            padding: 12px 15px;
            font-size: 1rem;
            border: 1.8px solid #ccc;
            border-radius: 10px;
            transition: border-color 0.3s ease;
        }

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

        .crear-cuenta-btn {
            margin-top: 18px;
            background: transparent;
            color: #4a90e2;
            font-weight: 600;
            border: 2px solid #4a90e2;
            border-radius: 12px;
            transition: background-color 0.3s ease, color 0.3s ease;
        }

        .crear-cuenta-btn:hover {
            background-color: #4a90e2;
            color: white;
        }

        .error-message {
            margin-top: 12px;
            color: #e74c3c;
            font-weight: 600;
            font-size: 0.9rem;
        }
    </style>
</head>

<body>
    <div class="login-container">
        <h1>Bienvenido a la Tienda Ejemplo</h1>

        <!-- Formulario de login -->
        <form method="POST" action="/backend/procesar_login.php" autocomplete="off">
            <label for="correo">Correo:</label>
            <input type="email" name="correo" id="correo" required autocomplete="username" />

            <label for="contrasena">Contraseña:</label>
            <input type="password" name="contrasena" id="contrasena" required autocomplete="current-password" />

            <button type="submit">Iniciar sesión</button>
        </form>

        <form action="registro.php" method="GET" style="margin-top: 10px;">
            <button type="submit" class="crear-cuenta-btn">Crear cuenta</button>
        </form>

        <?php
        if (isset($_SESSION['error'])) {
            echo "<p class='error-message'>" . htmlspecialchars($_SESSION['error']) . "</p>";
            unset($_SESSION['error']);
        }
        ?>
    </div>
</body>

</html>