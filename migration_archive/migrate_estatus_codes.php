<?php
require_once 'config/config.php';

echo "=== MIGRACIÓN DE ESTATUS A CÓDIGOS DE UNA LETRA ===\n\n";

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        ]
    );

    // 1. Mostrar datos actuales
    echo "1. DATOS ACTUALES:\n";
    echo "-------------------\n";
    $stmt = $pdo->query("SELECT id, nombre, estatus FROM roles ORDER BY id");
    $roles = $stmt->fetchAll();
    
    foreach ($roles as $rol) {
        echo "ID: {$rol['id']}, Nombre: {$rol['nombre']}, Estatus actual: {$rol['estatus']}\n";
    }

    // 2. Crear nueva columna temporal con códigos
    echo "\n2. CREANDO COLUMNA TEMPORAL:\n";
    echo "-----------------------------\n";
    
    // Verificar si ya existe la columna temporal
    $stmt = $pdo->query("SHOW COLUMNS FROM roles LIKE 'estatus_temp'");
    if ($stmt->rowCount() == 0) {
        $pdo->exec("ALTER TABLE roles ADD COLUMN estatus_temp ENUM('A', 'D', 'B') DEFAULT 'A' AFTER estatus");
        echo "✓ Columna temporal 'estatus_temp' creada\n";
    } else {
        echo "✓ Columna temporal 'estatus_temp' ya existe\n";
    }

    // 3. Migrar datos a códigos
    echo "\n3. MIGRANDO DATOS A CÓDIGOS:\n";
    echo "-----------------------------\n";
    
    $migraciones = [
        'activo' => 'A',
        'desactivado' => 'D', 
        'cancelado' => 'B'
    ];
    
    foreach ($migraciones as $estadoAntiguo => $codigoNuevo) {
        $stmt = $pdo->prepare("UPDATE roles SET estatus_temp = ? WHERE estatus = ?");
        $stmt->execute([$codigoNuevo, $estadoAntiguo]);
        $affected = $stmt->rowCount();
        echo "✓ Migrados {$affected} registros de '{$estadoAntiguo}' a '{$codigoNuevo}'\n";
    }

    // 4. Verificar migración
    echo "\n4. VERIFICANDO MIGRACIÓN:\n";
    echo "--------------------------\n";
    $stmt = $pdo->query("SELECT estatus, estatus_temp, COUNT(*) as total FROM roles GROUP BY estatus, estatus_temp");
    $verificacion = $stmt->fetchAll();
    
    foreach ($verificacion as $row) {
        echo "Estatus: {$row['estatus']} -> Código: {$row['estatus_temp']} ({$row['total']} registros)\n";
    }

    // 5. Eliminar columna antigua y renombrar la nueva
    echo "\n5. APLICANDO CAMBIOS FINALES:\n";
    echo "------------------------------\n";
    
    $pdo->exec("ALTER TABLE roles DROP COLUMN estatus");
    echo "✓ Columna 'estatus' antigua eliminada\n";
    
    $pdo->exec("ALTER TABLE roles CHANGE estatus_temp estatus ENUM('A', 'D', 'B') DEFAULT 'A'");
    echo "✓ Columna renombrada a 'estatus' con códigos\n";

    // 6. Verificación final
    echo "\n6. VERIFICACIÓN FINAL:\n";
    echo "-----------------------\n";
    $stmt = $pdo->query("SELECT id, nombre, estatus FROM roles ORDER BY id");
    $rolesFinal = $stmt->fetchAll();
    
    foreach ($rolesFinal as $rol) {
        switch($rol['estatus']) {
            case 'A':
                $descripcion = 'Activo';
                break;
            case 'D':
                $descripcion = 'Desactivado';
                break;
            case 'B':
                $descripcion = 'Baja/Cancelado';
                break;
            default:
                $descripcion = 'Desconocido';
        }
        echo "ID: {$rol['id']}, Nombre: {$rol['nombre']}, Estatus: {$rol['estatus']} ({$descripcion})\n";
    }

    echo "\n=== MIGRACIÓN COMPLETADA EXITOSAMENTE ===\n";
    echo "\nCódigos de estatus:\n";
    echo "- A: Activo\n";
    echo "- D: Desactivado\n";
    echo "- B: Baja/Cancelado\n";

} catch (PDOException $e) {
    echo "ERROR DE BASE DE DATOS: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>