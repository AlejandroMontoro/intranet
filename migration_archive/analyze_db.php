<?php
// Script para analizar la estructura de la base de datos
require_once 'config/config.php';

try {
    $pdo = new PDO('mysql:host=' . DB_HOST . ';dbname=' . DB_NAME, DB_USER, DB_PASS);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>Análisis de la Base de Datos " . DB_NAME . "</h2>";
    
    // Mostrar todas las tablas
    echo "<h3>Tablas en la base de datos:</h3>";
    $stmt = $pdo->query("SHOW TABLES");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    foreach ($tables as $table) {
        echo "<h4>Tabla: $table</h4>";
        
        // Mostrar estructura de la tabla
        $stmt = $pdo->query("DESCRIBE $table");
        $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
        echo "<tr><th>Campo</th><th>Tipo</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
        
        foreach ($columns as $column) {
            echo "<tr>";
            echo "<td>{$column['Field']}</td>";
            echo "<td>{$column['Type']}</td>";
            echo "<td>{$column['Null']}</td>";
            echo "<td>{$column['Key']}</td>";
            echo "<td>{$column['Default']}</td>";
            echo "<td>{$column['Extra']}</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Mostrar algunos datos de ejemplo si la tabla tiene datos
        $stmt = $pdo->query("SELECT COUNT(*) FROM $table");
        $count = $stmt->fetchColumn();
        
        if ($count > 0) {
            echo "<p><strong>Registros en la tabla:</strong> $count</p>";
            
            // Mostrar primeros 5 registros
            $stmt = $pdo->query("SELECT * FROM $table LIMIT 5");
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            if (!empty($data)) {
                echo "<h5>Primeros 5 registros:</h5>";
                echo "<table border='1' style='border-collapse: collapse; margin-bottom: 20px;'>";
                
                // Headers
                echo "<tr>";
                foreach (array_keys($data[0]) as $header) {
                    echo "<th>$header</th>";
                }
                echo "</tr>";
                
                // Data
                foreach ($data as $row) {
                    echo "<tr>";
                    foreach ($row as $value) {
                        echo "<td>" . htmlspecialchars($value ?? '') . "</td>";
                    }
                    echo "</tr>";
                }
                echo "</table>";
            }
        } else {
            echo "<p><em>La tabla está vacía</em></p>";
        }
        
        echo "<hr>";
    }
    
} catch (PDOException $e) {
    echo "Error de conexión: " . $e->getMessage();
}
?>