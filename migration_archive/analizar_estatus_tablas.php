<?php
// Script para analizar campos de estatus en todas las tablas

$host = 'localhost';
$dbname = 'core_db';
$username = 'root';
$password = 'root';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== ANÁLISIS DE CAMPOS DE ESTATUS EN TODAS LAS TABLAS ===\n\n";
    
    // Obtener todas las tablas
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        echo "Tabla: $table\n";
        
        // Obtener información de columnas
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $statusFields = [];
        foreach ($columns as $column) {
            $columnName = strtolower($column['Field']);
            if (strpos($columnName, 'estatus') !== false || 
                strpos($columnName, 'estado') !== false || 
                strpos($columnName, 'activo') !== false ||
                strpos($columnName, 'status') !== false) {
                $statusFields[] = [
                    'field' => $column['Field'],
                    'type' => $column['Type'],
                    'default' => $column['Default']
                ];
            }
        }
        
        if (!empty($statusFields)) {
            foreach ($statusFields as $field) {
                echo "  - {$field['field']}: {$field['type']} (default: {$field['default']})\n";
            }
            
            // Mostrar algunos valores de ejemplo
            try {
                $sampleStmt = $pdo->query("SELECT * FROM $table LIMIT 3");
                $samples = $sampleStmt->fetchAll(PDO::FETCH_ASSOC);
                if (!empty($samples)) {
                    echo "    Valores de ejemplo:\n";
                    foreach ($samples as $sample) {
                        foreach ($statusFields as $field) {
                            $fieldName = $field['field'];
                            if (isset($sample[$fieldName])) {
                                echo "      {$fieldName}: {$sample[$fieldName]}\n";
                            }
                        }
                        break; // Solo mostrar el primer registro
                    }
                }
            } catch (Exception $e) {
                echo "    Error al obtener ejemplos: " . $e->getMessage() . "\n";
            }
        } else {
            echo "  (Sin campos de estatus)\n";
        }
        echo "\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>