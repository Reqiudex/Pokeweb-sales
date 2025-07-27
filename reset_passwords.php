<?php
require __DIR__ . '/backend/db.php';

$passwords = [
    'adm@mail.com' => password_hash('password', PASSWORD_BCRYPT),
    'caj@mail.com' => password_hash('password', PASSWORD_BCRYPT),
    'cli@mail.com' => password_hash('password', PASSWORD_BCRYPT)
];

foreach ($passwords as $email => $hash) {
    $stmt = $pdo->prepare("UPDATE usuarios SET contraseña = ? WHERE correo = ?");
    $stmt->execute([$hash, $email]);
    echo "Actualizado $email<br>";
}

echo "Contraseñas reseteadas a 'password'";
