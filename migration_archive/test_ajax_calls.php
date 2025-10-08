<?php
// Iniciar sesión y simular usuario autenticado
session_start();
$_SESSION['usuario_id'] = 1;
$_SESSION['usuario_nombre'] = 'Test User';

echo "<h2>Diagnóstico del problema de AJAX</h2>";

// Verificar si podemos incluir el modelo directamente
echo "<h3>1. Probando conexión directa al modelo:</h3>";
try {
    require_once 'config/config.php';
    require_once 'models/RolMenuModel.php';
    
    $model = new RolMenuModel();
    
    // Probar estadísticas
    $stats = $model->getAssignmentStats();
    echo "<p>✅ Estadísticas obtenidas: " . json_encode($stats) . "</p>";
    
    // Probar roles
    $roles = $model->getAllRoles();
    echo "<p>✅ Roles obtenidos: " . count($roles) . " roles</p>";
    
    // Probar menús
    $menus = $model->getAllMenus();
    echo "<p>✅ Menús obtenidos: " . count($menus) . " menús</p>";
    
    // Probar asignaciones
    $assignments = $model->getAllAssignments();
    echo "<p>✅ Asignaciones obtenidas: " . count($assignments) . " asignaciones</p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error: " . $e->getMessage() . "</p>";
}

echo "<h3>2. Probando controlador manualmente:</h3>";
try {
    // Crear una instancia del controlador manualmente
    if (!class_exists('RolMenuController')) {
        require_once 'controllers/RolMenuController.php';
    }
    
    // Simular petición
    $_GET['action'] = 'stats';
    $_SERVER['REQUEST_METHOD'] = 'GET';
    
    // Crear instancia y probar método
    $controller = new RolMenuController();
    
    // Capturar salida
    ob_start();
    $controller->handleRequest();
    $output = ob_get_clean();
    
    echo "<p>✅ Respuesta del controlador para stats: <code>" . htmlspecialchars($output) . "</code></p>";
    
    // Probar otras acciones
    $_GET['action'] = 'roles';
    ob_start();
    $controller->handleRequest();
    $output = ob_get_clean();
    echo "<p>✅ Respuesta del controlador para roles: <code>" . htmlspecialchars($output) . "</code></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error en controlador: " . $e->getMessage() . "</p>";
}

echo "<h3>3. Información de sesión:</h3>";
echo "<p>Session ID: " . session_id() . "</p>";
echo "<p>Usuario ID: " . ($_SESSION['usuario_id'] ?? 'No definido') . "</p>";
echo "<p>Usuario Nombre: " . ($_SESSION['usuario_nombre'] ?? 'No definido') . "</p>";
?>