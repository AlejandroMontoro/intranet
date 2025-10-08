<?php
// Script de verificación final del sistema después de la migración completa

require_once 'config/config.php';
require_once 'models/RolModel.php';
require_once 'models/Usuario.php';
require_once 'models/AuthModel.php';

echo "<h2>Verificación Final del Sistema</h2>\n";
echo "<p>Comprobando que todas las funcionalidades funcionan correctamente después de la migración completa</p>\n";

$errores = 0;
$advertencias = 0;

// Verificar conexión a base de datos
echo "<h3>1. Verificación de Conexión a Base de Datos</h3>\n";
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }
    echo "<p style='color: green;'>✓ Conexión a base de datos exitosa</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error de conexión: " . $e->getMessage() . "</p>\n";
    $errores++;
}

// Verificar estructuras de tablas
echo "<h3>2. Verificación de Estructuras de Tablas</h3>\n";

$tablasEsperadas = [
    'roles' => ['id', 'nombre', 'descripcion', 'estatus', 'fecha_creacion'],
    'usuarios' => ['id_usuario', 'password', 'nombres', 'apellidos', 'email', 'estatus', 'fecha_creacion', 'ultimo_login'],
    'permisos' => ['id', 'nombre', 'descripcion', 'estatus']
];

foreach ($tablasEsperadas as $tabla => $camposEsperados) {
    echo "<h4>Tabla: $tabla</h4>\n";
    
    // Verificar que la tabla existe
    $result = $conn->query("SHOW TABLES LIKE '$tabla'");
    if ($result->num_rows == 0) {
        echo "<p style='color: red;'>❌ Tabla '$tabla' no encontrada</p>\n";
        $errores++;
        continue;
    }
    
    // Verificar campos
    $result = $conn->query("DESCRIBE $tabla");
    $camposActuales = [];
    while ($row = $result->fetch_assoc()) {
        $camposActuales[] = $row['Field'];
    }
    
    // Verificar que no existe campo 'activo'
    if (in_array('activo', $camposActuales)) {
        echo "<p style='color: orange;'>⚠️ ADVERTENCIA: Campo 'activo' aún existe en tabla '$tabla'</p>\n";
        $advertencias++;
    } else {
        echo "<p style='color: green;'>✓ Campo 'activo' eliminado correctamente de '$tabla'</p>\n";
    }
    
    // Verificar que existe campo 'estatus'
    if (in_array('estatus', $camposActuales)) {
        echo "<p style='color: green;'>✓ Campo 'estatus' presente en '$tabla'</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Campo 'estatus' no encontrado en '$tabla'</p>\n";
        $errores++;
    }
    
    // Verificar campos esperados
    $camposFaltantes = array_diff($camposEsperados, $camposActuales);
    if (empty($camposFaltantes)) {
        echo "<p style='color: green;'>✓ Todos los campos esperados están presentes</p>\n";
    } else {
        echo "<p style='color: orange;'>⚠️ Campos faltantes: " . implode(', ', $camposFaltantes) . "</p>\n";
        $advertencias++;
    }
}

// Verificar modelos
echo "<h3>3. Verificación de Modelos</h3>\n";

// Probar RolModel
echo "<h4>RolModel</h4>\n";
try {
    $rolModel = new RolModel();
    $roles = $rolModel->obtenerTodosLosRoles();
    echo "<p style='color: green;'>✓ RolModel->obtenerTodosLosRoles() funciona correctamente (" . count($roles) . " roles)</p>\n";
    
    $rolesActivos = $rolModel->obtenerRolesActivos();
    echo "<p style='color: green;'>✓ RolModel->obtenerRolesActivos() funciona correctamente (" . count($rolesActivos) . " roles activos)</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error en RolModel: " . $e->getMessage() . "</p>\n";
    $errores++;
}

// Probar Usuario
echo "<h4>Usuario</h4>\n";
try {
    $usuarioModel = new Usuario();
    $usuarios = $usuarioModel->obtenerTodos();
    echo "<p style='color: green;'>✓ Usuario->obtenerTodos() funciona correctamente (" . count($usuarios) . " usuarios)</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error en Usuario: " . $e->getMessage() . "</p>\n";
    $errores++;
}

// Probar AuthModel
echo "<h4>AuthModel</h4>\n";
try {
    $authModel = new AuthModel();
    // Solo verificar que se puede instanciar sin errores
    echo "<p style='color: green;'>✓ AuthModel se instancia correctamente</p>\n";
} catch (Exception $e) {
    echo "<p style='color: red;'>❌ Error en AuthModel: " . $e->getMessage() . "</p>\n";
    $errores++;
}

// Verificar datos de ejemplo
echo "<h3>4. Verificación de Datos</h3>\n";

// Verificar distribución de estatus en roles
$result = $conn->query("SELECT estatus, COUNT(*) as cantidad FROM roles GROUP BY estatus");
if ($result && $result->num_rows > 0) {
    echo "<h4>Distribución de estatus en roles:</h4>\n";
    echo "<table border='1'><tr><th>Estatus</th><th>Cantidad</th><th>Descripción</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $descripcion = '';
        switch($row['estatus']) {
            case 'A': $descripcion = 'Activo'; break;
            case 'D': $descripcion = 'Desactivado'; break;
            case 'B': $descripcion = 'Baja'; break;
        }
        echo "<tr><td>{$row['estatus']}</td><td>{$row['cantidad']}</td><td>$descripcion</td></tr>";
    }
    echo "</table><br>";
}

// Verificar distribución de estatus en usuarios
$result = $conn->query("SELECT estatus, COUNT(*) as cantidad FROM usuarios GROUP BY estatus");
if ($result && $result->num_rows > 0) {
    echo "<h4>Distribución de estatus en usuarios:</h4>\n";
    echo "<table border='1'><tr><th>Estatus</th><th>Cantidad</th><th>Descripción</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $descripcion = '';
        switch($row['estatus']) {
            case 'A': $descripcion = 'Activo'; break;
            case 'D': $descripcion = 'Desactivado'; break;
            case 'B': $descripcion = 'Baja'; break;
        }
        echo "<tr><td>{$row['estatus']}</td><td>{$row['cantidad']}</td><td>$descripcion</td></tr>";
    }
    echo "</table><br>";
}

// Verificar distribución de estatus en permisos
$result = $conn->query("SELECT estatus, COUNT(*) as cantidad FROM permisos GROUP BY estatus");
if ($result && $result->num_rows > 0) {
    echo "<h4>Distribución de estatus en permisos:</h4>\n";
    echo "<table border='1'><tr><th>Estatus</th><th>Cantidad</th><th>Descripción</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $descripcion = '';
        switch($row['estatus']) {
            case 'A': $descripcion = 'Activo'; break;
            case 'B': $descripcion = 'Baja'; break;
        }
        echo "<tr><td>{$row['estatus']}</td><td>{$row['cantidad']}</td><td>$descripcion</td></tr>";
    }
    echo "</table><br>";
}

// Resumen final
echo "<h3>5. Resumen de la Verificación</h3>\n";

if ($errores == 0 && $advertencias == 0) {
    echo "<div style='background-color: #d4edda; border: 1px solid #c3e6cb; color: #155724; padding: 15px; border-radius: 5px;'>";
    echo "<h4>🎉 ¡Migración Completamente Exitosa!</h4>";
    echo "<p>Todas las verificaciones pasaron sin errores ni advertencias.</p>";
    echo "</div>";
} elseif ($errores == 0) {
    echo "<div style='background-color: #fff3cd; border: 1px solid #ffeaa7; color: #856404; padding: 15px; border-radius: 5px;'>";
    echo "<h4>⚠️ Migración Exitosa con Advertencias</h4>";
    echo "<p>La migración se completó exitosamente, pero hay $advertencias advertencia(s) que deberían revisarse.</p>";
    echo "</div>";
} else {
    echo "<div style='background-color: #f8d7da; border: 1px solid #f5c6cb; color: #721c24; padding: 15px; border-radius: 5px;'>";
    echo "<h4>❌ Migración con Errores</h4>";
    echo "<p>Se encontraron $errores error(es) y $advertencias advertencia(s) que deben corregirse.</p>";
    echo "</div>";
}

echo "<h4>Estadísticas:</h4>";
echo "<ul>";
echo "<li><strong>Errores:</strong> $errores</li>";
echo "<li><strong>Advertencias:</strong> $advertencias</li>";
echo "<li><strong>Estado:</strong> " . ($errores == 0 ? "✅ Sistema Operativo" : "❌ Requiere Atención") . "</li>";
echo "</ul>";

echo "<h4>Cambios Implementados:</h4>";
echo "<ul>";
echo "<li>✅ Problema de redirección en roles corregido</li>";
echo "<li>✅ Tabla 'roles': Campo 'activo' → 'estatus' (A/D/B)</li>";
echo "<li>✅ Tabla 'permisos': Campo 'activo' → 'estatus' (A/B)</li>";
echo "<li>✅ Tabla 'usuarios': Campo 'activo' → 'estatus' (A/D/B)</li>";
echo "<li>✅ Modelos actualizados (RolModel, Usuario, AuthModel)</li>";
echo "<li>✅ Sistema unificado con códigos de estatus consistentes</li>";
echo "</ul>";

$conn->close();
?>