<?php
require_once 'config/config.php';
$conn = getDbConnection();
$sql = "SELECT * FROM core_menus WHERE data_url LIKE '%presentacion.php%' OR nombre_menu LIKE '%Modos%' OR nombre_menu LIKE '%Presentac%'";
$res = $conn->query($sql);
if ($res) {
    while ($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error;
}
