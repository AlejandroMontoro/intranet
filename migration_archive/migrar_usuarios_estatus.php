<?php
// Script de migración para tabla usuarios: de campo 'activo' a campo 'estatus'

$conn = new mysqli('localhost', 'root', 'root', 'core_db');
if ($conn->connect_error) {
    die('Error de conexión: ' . $conn->connect_error);
}

echo "<h2>Migración de Tabla Usuarios: activo → estatus</h2>\n";

// Verificar si la tabla usuarios existe
$result = $conn->query("SHOW TABLES LIKE 'usuarios'");
if ($result->num_rows == 0) {
    echo "<p style='color: red;'>❌ Tabla 'usuarios' no encontrada. Abortando migración.</p>";
    $conn->close();
    exit;
}

echo "<p>✓ Tabla 'usuarios' encontrada</p>\n";

// Verificar si existe el campo activo
$result = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'activo'");
if ($result->num_rows == 0) {
    echo "<p style='color: orange;'>⚠️ Campo 'activo' no encontrado en tabla usuarios. Puede que ya esté migrada.</p>";
} else {
    echo "<p>✓ Campo 'activo' encontrado</p>\n";
}

// Verificar si ya existe el campo estatus
$result = $conn->query("SHOW COLUMNS FROM usuarios LIKE 'estatus'");
$estatusExists = $result->num_rows > 0;

if ($estatusExists) {
    echo "<p style='color: orange;'>⚠️ Campo 'estatus' ya existe. Verificando datos...</p>\n";
} else {
    echo "<p>Campo 'estatus' no existe. Creándolo...</p>\n";
    
    // Crear campo estatus con valores A=Activo, D=Desactivado, B=Baja
    $sql = "ALTER TABLE usuarios ADD COLUMN estatus ENUM('A', 'D', 'B') DEFAULT 'A' AFTER activo";
    if ($conn->query($sql)) {
        echo "<p style='color: green;'>✓ Campo 'estatus' creado exitosamente</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Error al crear campo 'estatus': " . $conn->error . "</p>";
        $conn->close();
        exit;
    }
}

// Mostrar estado actual antes de la migración
echo "<h3>Estado antes de la migración:</h3>\n";
$result = $conn->query("SELECT activo, COUNT(*) as cantidad FROM usuarios GROUP BY activo ORDER BY activo");
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>Valor activo</th><th>Cantidad</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['activo']}</td><td>{$row['cantidad']}</td></tr>";
    }
    echo "</table><br>";
} else {
    echo "<p>No hay datos en la tabla usuarios</p>\n";
}

// Migrar datos del campo activo al campo estatus
echo "<h3>Migrando datos...</h3>\n";

// Mapeo para usuarios:
// activo = 1 → estatus = 'A' (Activo)
// activo = 0 → estatus = 'D' (Desactivado)
// activo = -1 → estatus = 'B' (Baja)

$migrations = [
    ['activo' => 1, 'estatus' => 'A', 'descripcion' => 'Activo'],
    ['activo' => 0, 'estatus' => 'D', 'descripcion' => 'Desactivado'],
    ['activo' => -1, 'estatus' => 'B', 'descripcion' => 'Baja']
];

foreach ($migrations as $migration) {
    $sql = "UPDATE usuarios SET estatus = '{$migration['estatus']}' WHERE activo = {$migration['activo']}";
    $result = $conn->query($sql);
    
    if ($result) {
        $affected = $conn->affected_rows;
        echo "<p>✓ Migrados $affected registros: activo = {$migration['activo']} → estatus = '{$migration['estatus']}' ({$migration['descripcion']})</p>\n";
    } else {
        echo "<p style='color: red;'>❌ Error en migración para activo = {$migration['activo']}: " . $conn->error . "</p>";
    }
}

// Verificar estado después de la migración
echo "<h3>Estado después de la migración:</h3>\n";
$result = $conn->query("SELECT estatus, COUNT(*) as cantidad FROM usuarios GROUP BY estatus ORDER BY estatus");
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>Valor estatus</th><th>Cantidad</th><th>Descripción</th></tr>";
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

// Verificar consistencia
echo "<h3>Verificación de consistencia:</h3>\n";
$sql = "SELECT 
    activo,
    estatus,
    COUNT(*) as cantidad,
    CASE 
        WHEN activo = 1 AND estatus = 'A' THEN 'CONSISTENTE'
        WHEN activo = 0 AND estatus = 'D' THEN 'CONSISTENTE'
        WHEN activo = -1 AND estatus = 'B' THEN 'CONSISTENTE'
        ELSE 'INCONSISTENTE'
    END as estado_consistencia
FROM usuarios 
GROUP BY activo, estatus
ORDER BY activo, estatus";

$result = $conn->query($sql);
$inconsistencias = 0;

if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>Activo</th><th>Estatus</th><th>Cantidad</th><th>Estado</th></tr>";
    while ($row = $result->fetch_assoc()) {
        $color = $row['estado_consistencia'] == 'CONSISTENTE' ? 'green' : 'red';
        echo "<tr style='color: $color;'><td>{$row['activo']}</td><td>{$row['estatus']}</td><td>{$row['cantidad']}</td><td>{$row['estado_consistencia']}</td></tr>";
        if ($row['estado_consistencia'] == 'INCONSISTENTE') {
            $inconsistencias++;
        }
    }
    echo "</table><br>";
}

if ($inconsistencias == 0) {
    echo "<p style='color: green; font-weight: bold;'>✓ Todos los datos son consistentes. La migración fue exitosa.</p>\n";
    echo "<p><strong>Próximo paso:</strong> Eliminar el campo 'activo' cuando esté seguro de que todo funciona correctamente.</p>\n";
    echo "<p><em>Comando SQL para eliminar campo:</em> <code>ALTER TABLE usuarios DROP COLUMN activo;</code></p>\n";
} else {
    echo "<p style='color: red; font-weight: bold;'>❌ Se encontraron $inconsistencias inconsistencias. Revisar antes de continuar.</p>\n";
}

// Mostrar algunos ejemplos de registros migrados
echo "<h3>Ejemplos de registros migrados:</h3>\n";
$result = $conn->query("SELECT id, nombre, email, activo, estatus FROM usuarios LIMIT 5");
if ($result && $result->num_rows > 0) {
    echo "<table border='1'><tr><th>ID</th><th>Nombre</th><th>Email</th><th>Activo</th><th>Estatus</th></tr>";
    while ($row = $result->fetch_assoc()) {
        echo "<tr><td>{$row['id']}</td><td>{$row['nombre']}</td><td>{$row['email']}</td><td>{$row['activo']}</td><td>{$row['estatus']}</td></tr>";
    }
    echo "</table><br>";
}

$conn->close();
?>