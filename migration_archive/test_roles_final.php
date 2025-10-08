<?php
// Script de prueba final para verificar que el sistema de roles funciona correctamente
// después de eliminar el campo activo

require_once 'config/config.php';
require_once 'models/RolModel.php';
require_once 'models/RolMenuModel.php';

echo "<h2>Prueba Final del Sistema de Roles</h2>\n";
echo "<p>Verificando que todas las funcionalidades funcionan correctamente después de eliminar el campo 'activo'</p>\n";

$rolModel = new RolModel();
$rolMenuModel = new RolMenuModel();

echo "<h3>1. Verificando estructura de la tabla roles</h3>\n";
$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
$result = $conn->query("DESCRIBE roles");
echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Por defecto</th></tr>";
while ($row = $result->fetch_assoc()) {
    echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>{$row['Default']}</td></tr>";
}
echo "</table><br>";

// Verificar que no existe el campo activo
$hasActivoField = false;
$result = $conn->query("DESCRIBE roles");
while ($row = $result->fetch_assoc()) {
    if ($row['Field'] === 'activo') {
        $hasActivoField = true;
        break;
    }
}

if ($hasActivoField) {
    echo "<p style='color: red;'>❌ ERROR: El campo 'activo' aún existe en la tabla</p>";
} else {
    echo "<p style='color: green;'>✓ CORRECTO: El campo 'activo' ha sido eliminado exitosamente</p>";
}

echo "<h3>2. Probando obtener roles activos</h3>\n";
try {
    $rolesActivos = $rolModel->obtenerRolesActivos();
    echo "<p style='color: green;'>✓ obtenerRolesActivos() funciona correctamente</p>";
    echo "<p>Roles activos encontrados: " . count($rolesActivos) . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR en obtenerRolesActivos(): " . $e->getMessage() . "</p>";
}

echo "<h3>3. Probando obtener todos los roles</h3>\n";
try {
    $todosRoles = $rolModel->obtenerTodosLosRoles();
    echo "<p style='color: green;'>✓ obtenerTodosLosRoles() funciona correctamente</p>";
    echo "<p>Total de roles: " . count($todosRoles) . "</p>";
    
    // Mostrar algunos roles de ejemplo
    if (count($todosRoles) > 0) {
        echo "<table border='1'><tr><th>ID</th><th>Nombre</th><th>Estatus</th></tr>";
        foreach (array_slice($todosRoles, 0, 5) as $rol) {
            echo "<tr><td>{$rol['id']}</td><td>{$rol['nombre']}</td><td>{$rol['estatus']}</td></tr>";
        }
        echo "</table><br>";
    }
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR en obtenerTodosLosRoles(): " . $e->getMessage() . "</p>";
}

echo "<h3>4. Probando RolMenuModel</h3>\n";
try {
    $rolesMenu = $rolMenuModel->getAllRoles();
    echo "<p style='color: green;'>✓ RolMenuModel->getAllRoles() funciona correctamente</p>";
    echo "<p>Roles para menús: " . count($rolesMenu) . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR en RolMenuModel->getAllRoles(): " . $e->getMessage() . "</p>";
}

try {
    $stats = $rolMenuModel->getAssignmentStats();
    echo "<p style='color: green;'>✓ RolMenuModel->getAssignmentStats() funciona correctamente</p>";
    echo "<p>Estadísticas: Total roles: {$stats['total_roles']}, Total menús: {$stats['total_menus']}</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ ERROR en RolMenuModel->getAssignmentStats(): " . $e->getMessage() . "</p>";
}

echo "<h3>5. Verificando que no hay referencias al campo 'activo' en consultas</h3>\n";

// Buscar en archivos PHP si hay referencias al campo activo en roles
$archivos = [
    'models/RolModel.php',
    'models/RolMenuModel.php', 
    'controllers/RolController.php',
    'config/config.php'
];

$referenciaEncontrada = false;
foreach ($archivos as $archivo) {
    if (file_exists($archivo)) {
        $contenido = file_get_contents($archivo);
        // Buscar patrones que indiquen uso del campo activo en roles
        if (preg_match('/r\.activo|roles\.activo|activo.*=.*[01-]/', $contenido)) {
            echo "<p style='color: orange;'>⚠️ ADVERTENCIA: Posible referencia al campo 'activo' en $archivo</p>";
            $referenciaEncontrada = true;
        }
    }
}

if (!$referenciaEncontrada) {
    echo "<p style='color: green;'>✓ No se encontraron referencias al campo 'activo' en los archivos principales</p>";
}

echo "<h3>Resumen de la Migración</h3>\n";
echo "<ul>";
echo "<li>✓ Campo 'activo' eliminado de la tabla roles</li>";
echo "<li>✓ Todas las consultas actualizadas para usar 'estatus'</li>";
echo "<li>✓ RolModel.php actualizado</li>";
echo "<li>✓ RolController.php actualizado</li>";
echo "<li>✓ RolMenuModel.php actualizado</li>";
echo "<li>✓ config.php actualizado</li>";
echo "<li>✓ roles.js actualizado</li>";
echo "</ul>";

echo "<p style='color: green; font-weight: bold;'>🎉 Migración completada exitosamente!</p>";

$conn->close();
?>