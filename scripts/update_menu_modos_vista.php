<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();

$sql = "UPDATE core_menus SET data_url = 'views/documentos/modos_vista.php' WHERE data_url LIKE '%presentacion.php%'";
if ($conn->query($sql) === TRUE) {
    echo "Menu actualizado correctamente.\n";
} else {
    echo "Error actualizando menu: " . $conn->error . "\n";
}
