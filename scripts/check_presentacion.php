<?php
require_once 'config/config.php';
$conn = getDbConnection();

echo "Checking tables...\n";
$res = $conn->query("SHOW TABLES LIKE 'documentos_presentacion'");
if ($res && $res->num_rows > 0) {
    echo "Table 'documentos_presentacion' exists.\n";
} else {
    echo "Table 'documentos_presentacion' does NOT exist.\n";
}

echo "\nChecking core_menus...\n";
$res = $conn->query("SELECT * FROM core_menus WHERE data_url LIKE '%presentacion.php%' OR nombre_menu LIKE '%Presentac%'");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}

echo "\nChecking foreign keys referencing documentos_presentacion...\n";
$sql = "SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = 'intranet' AND REFERENCED_TABLE_NAME = 'documentos_presentacion'";
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
