<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { fwrite(STDERR, "No DB connection\n"); exit(1);} 
$rs = $conn->query("SELECT id, nombre_menu, menu_padre_id FROM menus ORDER BY id ASC");
if (!$rs) { fwrite(STDERR, "Query error: " . $conn->error . "\n"); exit(1);} 
while ($row = $rs->fetch_assoc()) {
    echo $row['id'] . "\t" . $row['nombre_menu'] . "\t" . ($row['menu_padre_id'] === null ? '' : $row['menu_padre_id']) . "\n";
}
exit(0);