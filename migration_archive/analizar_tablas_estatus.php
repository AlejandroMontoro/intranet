<?php
// Script para analizar las estructuras de las tablas permisos y usuarios

$conn = new mysqli('localhost', 'root', 'root', 'core_db');
if ($conn->connect_error) {
    die('Error de conexión: ' . $conn->connect_error);
}

echo "<h2>Análisis de Tablas para Migración de Estatus</h2>\n";

// Función para analizar una tabla
function analizarTabla($conn, $nombreTabla) {
    echo "<h3>=== ANÁLISIS DE TABLA $nombreTabla ===</h3>\n";
    
    // Verificar si la tabla existe
    $result = $conn->query("SHOW TABLES LIKE '$nombreTabla'");
    if ($result->num_rows > 0) {
        echo "<p>✓ Tabla '$nombreTabla' encontrada</p>\n";
        
        // Mostrar estructura
        echo "<h4>Estructura actual:</h4>\n";
        echo "<table border='1'><tr><th>Campo</th><th>Tipo</th><th>Nulo</th><th>Clave</th><th>Por defecto</th></tr>";
        $result = $conn->query("DESCRIBE $nombreTabla");
        $campos = [];
        while ($row = $result->fetch_assoc()) {
            $campos[] = $row['Field'];
            echo "<tr><td>{$row['Field']}</td><td>{$row['Type']}</td><td>{$row['Null']}</td><td>{$row['Key']}</td><td>{$row['Default']}</td></tr>";
        }
        echo "</table><br>";
        
        // Verificar datos actuales
        $result = $conn->query("SELECT COUNT(*) as total FROM $nombreTabla");
        $total = $result->fetch_assoc()['total'];
        echo "<p><strong>Total de registros:</strong> $total</p>\n";
        
        if ($total > 0) {
            // Verificar si existe campo activo
            if (in_array('activo', $campos)) {
                echo "<h4>Distribución de valores en campo 'activo':</h4>\n";
                $result = $conn->query("SELECT activo, COUNT(*) as cantidad FROM $nombreTabla GROUP BY activo ORDER BY activo");
                echo "<table border='1'><tr><th>Valor activo</th><th>Cantidad</th></tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr><td>{$row['activo']}</td><td>{$row['cantidad']}</td></tr>";
                }
                echo "</table><br>";
            } else {
                echo "<p>❌ Campo 'activo' no encontrado en tabla $nombreTabla</p>\n";
            }
            
            // Verificar si ya existe campo estatus
            if (in_array('estatus', $campos)) {
                echo "<h4>Campo 'estatus' ya existe:</h4>\n";
                $result = $conn->query("SELECT estatus, COUNT(*) as cantidad FROM $nombreTabla GROUP BY estatus ORDER BY estatus");
                echo "<table border='1'><tr><th>Valor estatus</th><th>Cantidad</th></tr>";
                while ($row = $result->fetch_assoc()) {
                    echo "<tr><td>{$row['estatus']}</td><td>{$row['cantidad']}</td></tr>";
                }
                echo "</table><br>";
            }
            
            // Mostrar algunos registros de ejemplo
            echo "<h4>Primeros 5 registros:</h4>\n";
            $result = $conn->query("SELECT * FROM $nombreTabla LIMIT 5");
            if ($result->num_rows > 0) {
                echo "<table border='1'>";
                $firstRow = true;
                while ($row = $result->fetch_assoc()) {
                    if ($firstRow) {
                        echo "<tr>";
                        foreach (array_keys($row) as $campo) {
                            echo "<th>$campo</th>";
                        }
                        echo "</tr>";
                        $firstRow = false;
                    }
                    echo "<tr>";
                    foreach ($row as $valor) {
                        echo "<td>$valor</td>";
                    }
                    echo "</tr>";
                }
                echo "</table><br>";
            }
        }
    } else {
        echo "<p>❌ Tabla '$nombreTabla' no encontrada</p>\n";
    }
    
    echo "<hr>\n";
}

// Analizar tabla permisos
analizarTabla($conn, 'permisos');

// Analizar tabla usuarios
analizarTabla($conn, 'usuarios');

echo "<h3>Recomendaciones de Migración:</h3>\n";
echo "<ul>";
echo "<li><strong>Tabla permisos:</strong> Migrar de 'activo' a 'estatus' con valores A (Activo) y B (Baja)</li>";
echo "<li><strong>Tabla usuarios:</strong> Migrar de 'activo' a 'estatus' con valores A (Activo), D (Desactivado) y B (Baja)</li>";
echo "</ul>";

$conn->close();
?>