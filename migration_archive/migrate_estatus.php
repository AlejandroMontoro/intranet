<?php
// Script para migrar la tabla roles agregando columna estatus
require_once 'config/config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== MIGRACIÓN DE TABLA ROLES ===\n";
    echo "Agregando columna estatus...\n";
    
    // Verificar si la columna ya existe
    $stmt = $pdo->query("SHOW COLUMNS FROM roles LIKE 'estatus'");
    if ($stmt->rowCount() > 0) {
        echo "La columna 'estatus' ya existe en la tabla roles.\n";
        exit;
    }
    
    // Agregar la nueva columna estatus
    $sql = "ALTER TABLE roles 
            ADD COLUMN estatus ENUM('activo', 'desactivado', 'cancelado') 
            NOT NULL DEFAULT 'activo' 
            AFTER activo";
    
    $pdo->exec($sql);
    echo "✓ Columna 'estatus' agregada exitosamente.\n";
    
    // Migrar datos existentes
    echo "Migrando datos existentes...\n";
    
    $sql = "UPDATE roles 
            SET estatus = CASE 
                WHEN activo = 1 THEN 'activo'
                WHEN activo = 0 THEN 'desactivado'
                WHEN activo = -1 THEN 'cancelado'
                ELSE 'desactivado'
            END";
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute();
    
    echo "✓ Datos migrados exitosamente. Registros afectados: " . $stmt->rowCount() . "\n";
    
    // Verificar los datos migrados
    echo "\n=== VERIFICACIÓN DE DATOS MIGRADOS ===\n";
    $stmt = $pdo->query("SELECT id, nombre, activo, estatus, fecha_creacion FROM roles");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($roles as $rol) {
        echo "ID: {$rol['id']} | Nombre: {$rol['nombre']} | Activo: {$rol['activo']} | Estatus: {$rol['estatus']} | Fecha: {$rol['fecha_creacion']}\n";
    }
    
    echo "\n✓ Migración completada exitosamente.\n";
    echo "NOTA: El campo 'activo' se mantiene por compatibilidad. Puedes eliminarlo más tarde si es necesario.\n";
    
} catch (PDOException $e) {
    echo "❌ Error en la migración: " . $e->getMessage() . "\n";
}
?>