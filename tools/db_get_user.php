<?php
require_once __DIR__ . '/../config/config.php';
if ($argc < 2) { fwrite(STDERR, "Uso: php tools/db_get_user.php <user_id>\n"); exit(1);} 
$userId = intval($argv[1]);
$conn = getDbConnection();
if (!$conn) { fwrite(STDERR, "No DB connection\n"); exit(1);} 
$stmt = $conn->prepare("SELECT id_usuario, password, estatus FROM usuarios WHERE id_usuario = ?");
$stmt->bind_param("i", $userId);
$stmt->execute();
$rs = $stmt->get_result();
if ($row = $rs->fetch_assoc()) {
    echo json_encode($row, JSON_PRETTY_PRINT) . "\n";
    exit(0);
}
fwrite(STDERR, "Usuario no encontrado\n");
exit(2);