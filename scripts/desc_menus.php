<?php
require_once 'config/config.php';
$conn = getDbConnection();
$res = $conn->query("DESCRIBE core_menus");
while ($row = $res->fetch_assoc()) {
    print_r($row);
}
