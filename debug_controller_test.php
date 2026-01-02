<?php
require_once 'config/config.php';
require_once 'controllers/DocumentosPresentacionController.php';

// Mock request
$_POST['accion'] = 'listar';

// Capture output
ob_start();
$controller = new DocumentosPresentacionController();
$controller->listar();
$output = ob_get_clean();

echo "JSON OUTPUT:\n" . $output . "\n";
$json = json_decode($output, true);
if (json_last_error() === JSON_ERROR_NONE) {
    echo "Valid JSON. Count: " . count($json['data'] ?? []) . "\n";
} else {
    echo "INVALID JSON: " . json_last_error_msg() . "\n";
}
