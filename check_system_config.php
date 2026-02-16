<?php
define('BASE_PATH', 'C:/xampp/htdocs/intranet');
require_once BASE_PATH . '/config/config.php';

// Get system config using the helper function
$config = getSystemConfig();

echo "System Configuration Dump:\n";
echo "--------------------------\n";
foreach ($config as $key => $value) {
    echo "[$key]: $value\n";
}

echo "\nDashboard Mode Resolution:\n";
echo "--------------------------\n";
$mode = resolveDashboardMode($config);
echo "Resolved Mode: " . $mode . "\n";

// Manual check of logic
$nombre = strtolower(trim($config['nombre_sistema'] ?? ''));
$desc   = strtolower(trim($config['descripcion_sistema'] ?? ''));
$sinNombre = ($nombre === '' || $nombre === 'por definir');
$sinDescripcion = ($desc === '' || $desc === 'por definir' || $desc === 'infraestructura crítica del sistema.' || $desc === 'infraestructura critica del sistema.');

echo "Nombre: '$nombre' (Sin nombre? " . ($sinNombre ? 'YES' : 'NO') . ")\n";
echo "Descripcion: '$desc' (Sin descripcion? " . ($sinDescripcion ? 'YES' : 'NO') . ")\n";
