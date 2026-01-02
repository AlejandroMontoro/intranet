<?php
require_once 'config/config.php';
$conn = getDbConnection();

// Update menu name and url
$sql = "UPDATE core_menus SET nombre_menu = 'Modos de Vista', data_url = 'modos_vista.php', icono = 'bi bi-eye' WHERE data_url LIKE '%presentacion.php%' OR nombre_menu LIKE '%Presentac%'";
if ($conn->query($sql) === TRUE) {
    echo "Menu updated successfully.\n";
} else {
    echo "Error updating menu: " . $conn->error . "\n";
}

// Verify
$res = $conn->query("SELECT * FROM core_menus WHERE data_url LIKE '%modos_vista.php%'");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
?>
