<?php
// Dev-only: establece una nueva contraseña para un usuario dado
// Uso: php tools/dev_set_password.php <user_id> <new_password>

require_once __DIR__ . '/../config/config.php';

if ($argc < 3) {
    fwrite(STDERR, "Uso: php tools/dev_set_password.php <user_id> <new_password>\n");
    exit(1);
}

$userId = intval($argv[1]);
$newPassword = $argv[2];

if ($userId <= 0 || $newPassword === '') {
    fwrite(STDERR, "Parámetros inválidos.\n");
    exit(1);
}

try {
    $conn = getDbConnection();
    if (!$conn) {
        fwrite(STDERR, "No se pudo conectar a la base de datos.\n");
        exit(1);
    }

    $hashed = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id_usuario = ?");
    if (!$stmt) {
        fwrite(STDERR, "Error preparando consulta: " . $conn->error . "\n");
        exit(1);
    }
    $stmt->bind_param("si", $hashed, $userId);
    $ok = $stmt->execute();
    if (!$ok) {
        fwrite(STDERR, "Error ejecutando actualización: " . $stmt->error . "\n");
        $stmt->close();
        exit(1);
    }
    $stmt->close();
    echo "✅ Contraseña actualizada para usuario ID {$userId}\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, "Excepción: " . $e->getMessage() . "\n");
    exit(1);
}