<?php
define('BASE_PATH', 'C:/xampp/htdocs/intranet');
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/models/AuthModel.php';

$authModel = new AuthModel();
try {
    echo "Checking User 131...\n";
    $user = $authModel->obtenerUsuarioConRol(131);
    if ($user) {
        print_r($user);
    } else {
        echo "User 131 not found or no role.\n";
    }
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>
