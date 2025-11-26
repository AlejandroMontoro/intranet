<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { fwrite(STDERR, "No DB connection\n"); exit(1);} 
$rs = $conn->query("SELECT id_usuario, nombres, apellidos, email, estatus FROM usuarios ORDER BY id_usuario ASC");
if (!$rs) { fwrite(STDERR, "Query error: " . $conn->error . "\n"); exit(1);} 
while ($row = $rs->fetch_assoc()) {
    echo $row['id_usuario'] . "\t" . $row['estatus'] . "\t" . $row['email'] . "\t" . $row['nombres'] . " " . $row['apellidos'] . "\n";
}
exit(0);