<?php
require_once 'config/config.php';
$conn = getDbConnection();

echo "Checking docs dates:\n";
$sql = "SELECT id_documento, nombre_original, fecha_alta FROM documentos LIMIT 5";
$res = $conn->query($sql);
while($row = $res->fetch_assoc()) {
    echo "ID: " . $row['id_documento'] . ", Date: " . $row['fecha_alta'] . "\n";
}
?>
