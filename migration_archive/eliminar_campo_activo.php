<?php
// Script para verificar consistencia y eliminar el campo activo de la tabla roles

$conn = new mysqli('localhost', 'root', 'root', 'core_db');
if ($conn->connect_error) {
    die('Error de conexión: ' . $conn->connect_error);
}

echo "Verificando consistencia de datos antes de eliminar campo activo...\n\n";

$sql = "SELECT 
    id,
    nombre,
    activo,
    estatus,
    CASE 
        WHEN activo = 1 AND estatus = 'A' THEN 'CONSISTENTE'
        WHEN activo = 0 AND estatus = 'D' THEN 'CONSISTENTE'
        WHEN activo = -1 AND estatus = 'B' THEN 'CONSISTENTE'
        ELSE 'INCONSISTENTE'
    END as estado_consistencia
FROM roles
WHERE CASE 
    WHEN activo = 1 AND estatus = 'A' THEN 'CONSISTENTE'
    WHEN activo = 0 AND estatus = 'D' THEN 'CONSISTENTE'
    WHEN activo = -1 AND estatus = 'B' THEN 'CONSISTENTE'
    ELSE 'INCONSISTENTE'
END = 'INCONSISTENTE'";

$result = $conn->query($sql);

if ($result->num_rows > 0) {
    echo "ADVERTENCIA: Se encontraron inconsistencias:\n";
    while ($row = $result->fetch_assoc()) {
        echo "ID: {$row['id']}, Nombre: {$row['nombre']}, Activo: {$row['activo']}, Estatus: {$row['estatus']}, Estado: {$row['estado_consistencia']}\n";
    }
} else {
    echo "✓ Todos los datos son consistentes. Es seguro eliminar el campo activo.\n";
    
    // Proceder con la eliminación del campo
    echo "\nEliminando campo activo...\n";
    $dropResult = $conn->query('ALTER TABLE roles DROP COLUMN activo');
    
    if ($dropResult) {
        echo "✓ Campo activo eliminado exitosamente.\n";
        
        // Verificar estructura final
        echo "\nEstructura final de la tabla roles:\n";
        $descResult = $conn->query('DESCRIBE roles');
        while ($row = $descResult->fetch_assoc()) {
            echo "{$row['Field']} - {$row['Type']} - {$row['Null']} - {$row['Key']} - {$row['Default']}\n";
        }
    } else {
        echo "✗ Error al eliminar el campo: " . $conn->error . "\n";
    }
}

$conn->close();
?>