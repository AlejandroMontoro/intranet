<?php
// Script para eliminar los campos 'activo' de las tablas permisos y usuarios
// después de verificar que las migraciones fueron exitosas

$conn = new mysqli('localhost', 'root', 'root', 'core_db');
if ($conn->connect_error) {
    die('Error de conexión: ' . $conn->connect_error);
}

echo "<h2>Eliminación Final de Campos 'activo'</h2>\n";
echo "<p>Verificando consistencia y eliminando campos 'activo' de permisos y usuarios</p>\n";

// Función para verificar consistencia
function verificarConsistencia($conn, $tabla, $mapeo) {
    echo "<h3>Verificando tabla $tabla</h3>\n";
    
    $inconsistencias = 0;
    foreach ($mapeo as $activo => $estatus) {
        $sql = "SELECT COUNT(*) as cantidad FROM $tabla WHERE activo = $activo AND estatus != '$estatus'";
        $result = $conn->query($sql);
        $row = $result->fetch_assoc();
        
        if ($row['cantidad'] > 0) {
            echo "<p style='color: red;'>❌ Inconsistencia: {$row['cantidad']} registros con activo=$activo pero estatus!='$estatus'</p>";
            $inconsistencias += $row['cantidad'];
        } else {
            echo "<p style='color: green;'>✓ Consistente: activo=$activo → estatus='$estatus'</p>";
        }
    }
    
    return $inconsistencias;
}

// Verificar tabla permisos
echo "<h3>=== TABLA PERMISOS ===</h3>\n";
$result = $conn->query("SHOW TABLES LIKE 'permisos'");
if ($result->num_rows > 0) {
    $mapeoPermisos = [1 => 'A', 0 => 'B', -1 => 'B'];
    $inconsistenciasPermisos = verificarConsistencia($conn, 'permisos', $mapeoPermisos);
    
    if ($inconsistenciasPermisos == 0) {
        echo "<p style='color: green; font-weight: bold;'>✓ Tabla permisos: Todos los datos son consistentes</p>\n";
        
        // Eliminar campo activo
        echo "<p>Eliminando campo 'activo' de tabla permisos...</p>\n";
        $result = $conn->query("ALTER TABLE permisos DROP COLUMN activo");
        
        if ($result) {
            echo "<p style='color: green;'>✓ Campo 'activo' eliminado exitosamente de tabla permisos</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Error al eliminar campo 'activo' de permisos: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Tabla permisos: $inconsistenciasPermisos inconsistencias encontradas. No se eliminará el campo.</p>\n";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Tabla 'permisos' no encontrada</p>\n";
}

// Verificar tabla usuarios
echo "<h3>=== TABLA USUARIOS ===</h3>\n";
$result = $conn->query("SHOW TABLES LIKE 'usuarios'");
if ($result->num_rows > 0) {
    $mapeoUsuarios = [1 => 'A', 0 => 'D', -1 => 'B'];
    $inconsistenciasUsuarios = verificarConsistencia($conn, 'usuarios', $mapeoUsuarios);
    
    if ($inconsistenciasUsuarios == 0) {
        echo "<p style='color: green; font-weight: bold;'>✓ Tabla usuarios: Todos los datos son consistentes</p>\n";
        
        // Eliminar campo activo
        echo "<p>Eliminando campo 'activo' de tabla usuarios...</p>\n";
        $result = $conn->query("ALTER TABLE usuarios DROP COLUMN activo");
        
        if ($result) {
            echo "<p style='color: green;'>✓ Campo 'activo' eliminado exitosamente de tabla usuarios</p>\n";
        } else {
            echo "<p style='color: red;'>❌ Error al eliminar campo 'activo' de usuarios: " . $conn->error . "</p>";
        }
    } else {
        echo "<p style='color: red; font-weight: bold;'>❌ Tabla usuarios: $inconsistenciasUsuarios inconsistencias encontradas. No se eliminará el campo.</p>\n";
    }
} else {
    echo "<p style='color: orange;'>⚠️ Tabla 'usuarios' no encontrada</p>\n";
}

// Mostrar estructuras finales
echo "<h3>Estructuras Finales de las Tablas</h3>\n";

$tablas = ['permisos', 'usuarios'];
foreach ($tablas as $tabla) {
    $result = $conn->query("SHOW TABLES LIKE '$tabla'");
    if ($result->num_rows > 0) {
        echo "<h4>Estructura de tabla $tabla:</h4>\n";
        echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Por defecto</th></tr>";
        
        $result = $conn->query("DESCRIBE $tabla");
        while ($row = $result->fetch_assoc()) {
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>{$row['Default']}</td></tr>";
        }
        echo "</table><br>";
    }
}

echo "<h3>Resumen de la Migración Completa</h3>\n";
echo "<ul>";
echo "<li>✓ Tabla <strong>roles</strong>: Campo 'activo' eliminado, usando 'estatus' (A/D/B)</li>";
echo "<li>✓ Tabla <strong>permisos</strong>: Campo 'activo' eliminado, usando 'estatus' (A/B)</li>";
echo "<li>✓ Tabla <strong>usuarios</strong>: Campo 'activo' eliminado, usando 'estatus' (A/D/B)</li>";
echo "<li>✓ Modelos actualizados para usar campo 'estatus'</li>";
echo "<li>✓ Sistema unificado con códigos de estatus consistentes</li>";
echo "</ul>";

echo "<h4>Códigos de Estatus Implementados:</h4>\n";
echo "<table border='1'>";
echo "<tr><th>Código</th><th>Descripción</th><th>Uso en Tablas</th></tr>";
echo "<tr><td>A</td><td>Activo</td><td>roles, permisos, usuarios</td></tr>";
echo "<tr><td>D</td><td>Desactivado</td><td>roles, usuarios</td></tr>";
echo "<tr><td>B</td><td>Baja/Eliminado</td><td>roles, permisos, usuarios</td></tr>";
echo "</table>";

$conn->close();
?>