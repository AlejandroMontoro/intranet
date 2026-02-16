<?php
require_once 'config/config.php';
$conn = getDbConnection();

$userId = 131;

echo "Checking roles for user $userId:\n";
$sql = "SELECT * FROM core_usuario_roles WHERE usuario_id = $userId";
$res = $conn->query($sql);
if ($res) {
    while($row = $res->fetch_assoc()) {
        print_r($row);
    }
} else {
    echo "Error: " . $conn->error . "\n";
}

echo "\nChecking what AuthModel would return:\n";
$sqlAuth = "
            SELECT u.id_usuario, u.nombres, u.apellidos, u.email, u.estatus,
                   r.id as rol_id, r.nombre as nombre_rol
            FROM `core_usuarios` u
            LEFT JOIN `core_usuario_roles` ur ON u.id_usuario = ur.usuario_id
            LEFT JOIN `core_roles` r ON ur.rol_id = r.id AND r.estatus = 'A'
            WHERE u.id_usuario = $userId AND u.estatus = 'A'
            LIMIT 1
        ";
$resAuth = $conn->query($sqlAuth);
if ($resAuth) {
    print_r($resAuth->fetch_assoc());
}

echo "\nChecking system config:\n";
$sqlConfig = "SELECT * FROM core_configuracion_sistema";
$resConfig = $conn->query($sqlConfig);
if ($resConfig) {
    while($row = $resConfig->fetch_assoc()) {
        echo $row['nombre_config'] . ": " . $row['valor'] . "\n";
    }
}
?>
