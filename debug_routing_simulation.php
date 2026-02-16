<?php
// Simulate User 131 Session
session_start();
$_SESSION['user_data'] = [
    'id_usuario' => 131,
    'rol_id' => 2,
    'nombre_rol' => 'Usuario'
];
$_SESSION['user_id'] = 131;
$_SESSION['rol_id'] = 2;
$_SESSION['nombre_rol'] = 'Usuario';

define('BASE_PATH', 'C:/xampp/htdocs/intranet');

// Mock functions usually provided by config/config.php or helpers if needed
// But we'll try to use the real ones by including config
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/models/MenuModel.php';

// Copy-paste logic from includes/menu.php (or include it if possible, but it might output HTML)
// menu.php generates HTML, so we can't just include it and inspect variables easily without buffering.
// But we can replicate the logic.

$systemConfig = getSystemConfig();
$defaultDashboard = isBasicDashboardMode($systemConfig)
    ? 'views/dashboard_basic.php'
    : 'views/dashboard.php';

echo "Initial Default: " . $defaultDashboard . "\n";

$rolId = $_SESSION['user_data']['rol_id'];
$menuModel = new MenuModel();
$menus = $menuModel->getMenusByRole($rolId);

echo "Menus Found: " . count($menus) . "\n";

// Filter hidden paths (same as menu.php)
$hiddenMenuPaths = [
    'views/documentos/vinculacion.php',
    'views/documentos/config_visual.php'
];
$menus = array_values(array_filter($menus, function($m) use ($hiddenMenuPaths) {
    $u = strtolower(trim($m['data_url'] ?? ''));
    if ($u === '') return true;
    foreach ($hiddenMenuPaths as $p) {
        if (strpos($u, strtolower($p)) !== false) return false;
    }
    return true;
}));

$foundDashboard = false;
foreach ($menus as $menu) {
    // echo "Checking menu ID: " . $menu['id'] . " URL: " . $menu['data_url'] . "\n";
    if ($menu['id'] == 1 && !empty($menu['data_url'])) {
        $defaultDashboard = $menu['data_url'];
        $foundDashboard = true;
        echo "Found Menu ID 1. New Default: " . $defaultDashboard . "\n";
        break;
    }
}

if (!$foundDashboard) {
    echo "Menu ID 1 not found or empty URL. Checking first available...\n";
    foreach ($menus as $menu) {
        if (!empty($menu['data_url'])) {
            $defaultDashboard = $menu['data_url'];
            echo "Found alternative: " . $defaultDashboard . "\n";
            break;
        }
    }
}

echo "Final Default Dashboard: " . $defaultDashboard . "\n";
?>
