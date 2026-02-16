<?php
define('BASE_PATH', 'C:/xampp/htdocs/intranet');
require_once BASE_PATH . '/config/config.php';

$conn = getDbConnection();

echo "--- Menu ID 1 ---\n";
$res = $conn->query("SELECT * FROM core_menus WHERE id = 1");
if ($res) {
    print_r($res->fetch_assoc());
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\n--- Menus for Role 2 ---\n";
$res2 = $conn->query("SELECT m.id, m.nombre_menu, m.data_url FROM core_rol_menu rm JOIN core_menus m ON rm.menu_id = m.id WHERE rm.rol_id = 2");
if ($res2) {
    while ($row = $res2->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error . "\n";
}
?>
