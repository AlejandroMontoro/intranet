<?php
require_once 'config/config.php';
$conn = getDbConnection();

$table = 'documentos_presentacion_tipo';
echo "Checking FKs referencing $table...\n";
$sql = "SELECT TABLE_NAME, COLUMN_NAME, CONSTRAINT_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME
FROM INFORMATION_SCHEMA.KEY_COLUMN_USAGE
WHERE REFERENCED_TABLE_SCHEMA = 'intranet' AND REFERENCED_TABLE_NAME = '$table'";
$res = $conn->query($sql);
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
