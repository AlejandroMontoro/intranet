<?php
// Script simple para revisar la tabla roles
require_once 'config/config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "=== ESTRUCTURA DE LA TABLA ROLES ===\n";
    
    // Mostrar estructura de la tabla roles
    $stmt = $pdo->query("DESCRIBE roles");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($columns as $column) {
        echo "Campo: {$column['Field']} | Tipo: {$column['Type']} | Null: {$column['Null']} | Key: {$column['Key']} | Default: {$column['Default']}\n";
    }
    
    echo "\n=== DATOS ACTUALES EN LA TABLA ROLES ===\n";
    
    // Mostrar datos actuales
    $stmt = $pdo->query("SELECT * FROM roles");
    $roles = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    foreach ($roles as $rol) {
        echo "ID: {$rol['id']} | Nombre: {$rol['nombre']} | Activo: {$rol['activo']} | Fecha: {$rol['fecha_creacion']}\n";
    }
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
?>