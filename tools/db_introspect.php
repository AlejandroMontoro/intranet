<?php
// Introspección de esquema para core_db
// Usa getDbConnection() y DB_NAME desde config/config.php

require_once __DIR__ . '/../config/config.php';

header('Content-Type: text/plain; charset=UTF-8');

$dbName = DB_NAME;
$conn = getDbConnection();
if (!$conn) {
    echo "Error: no se pudo obtener conexión a la BD" . PHP_EOL;
    exit(1);
}

echo "DB: {$dbName}" . PHP_EOL;

// Listar tablas
$tables = [];
$res = $conn->query("SHOW TABLES");
if ($res) {
    while ($row = $res->fetch_array()) {
        $tables[] = $row[0];
    }
}
echo "Tablas: " . count($tables) . PHP_EOL;

// Mapear columnas por tabla
$columnsByTable = [];
foreach ($tables as $t) {
    $stmt = $conn->prepare("SELECT COLUMN_NAME, DATA_TYPE, IS_NULLABLE, COLUMN_KEY, EXTRA FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? ORDER BY ORDINAL_POSITION");
    $stmt->bind_param('ss', $dbName, $t);
    $stmt->execute();
    $rs = $stmt->get_result();
    $cols = [];
    while ($c = $rs->fetch_assoc()) {
        $cols[] = $c;
    }
    $columnsByTable[$t] = $cols;
    $stmt->close();
}

// Llaves foráneas
$fkByTable = [];
$stmtFk = $conn->prepare("SELECT CONSTRAINT_NAME, TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA = ? AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, CONSTRAINT_NAME, ORDINAL_POSITION");
$stmtFk->bind_param('s', $dbName);
$stmtFk->execute();
$rsFk = $stmtFk->get_result();
while ($fk = $rsFk->fetch_assoc()) {
    $tbl = $fk['TABLE_NAME'];
    if (!isset($fkByTable[$tbl])) $fkByTable[$tbl] = [];
    $fkByTable[$tbl][] = $fk;
}
$stmtFk->close();

// Conteo de filas por tabla (rápido)
$counts = [];
foreach ($tables as $t) {
    $q = $conn->query("SELECT COUNT(*) AS total FROM `{$t}`");
    if ($q) {
        $row = $q->fetch_assoc();
        $counts[$t] = (int)($row['total'] ?? 0);
    } else {
        $counts[$t] = null;
    }
}

// Imprimir resumen
foreach ($tables as $t) {
    $total = $counts[$t];
    echo PHP_EOL . "Table: {$t} (rows: " . ($total === null ? 'n/a' : $total) . ")" . PHP_EOL;
    echo "  Columns:" . PHP_EOL;
    foreach ($columnsByTable[$t] as $c) {
        echo "    - {$c['COLUMN_NAME']} {$c['DATA_TYPE']}";
        echo ($c['IS_NULLABLE'] === 'NO' ? ' NOT NULL' : '');
        if (!empty($c['COLUMN_KEY'])) echo " KEY({$c['COLUMN_KEY']})";
        if (!empty($c['EXTRA'])) echo " {$c['EXTRA']}";
        echo PHP_EOL;
    }
    if (!empty($fkByTable[$t])) {
        echo "  Foreign Keys:" . PHP_EOL;
        foreach ($fkByTable[$t] as $fk) {
            echo "    - {$fk['CONSTRAINT_NAME']}: {$fk['COLUMN_NAME']} -> {$fk['REFERENCED_TABLE_NAME']}({$fk['REFERENCED_COLUMN_NAME']})" . PHP_EOL;
        }
    }
}

// Chequeos RBAC comunes
$checkTables = ['usuarios','roles','usuario_roles','menus','rol_menu','menu_roles'];
echo PHP_EOL . "RBAC Summary:" . PHP_EOL;
foreach ($checkTables as $ct) {
    $exists = in_array($ct, $tables, true);
    echo "  - {$ct}: " . ($exists ? 'EXISTS' : 'MISSING') . PHP_EOL;
}

// Nota sobre discrepancias conocidas
if (in_array('menu_roles', $tables, true) && in_array('rol_menu', $tables, true)) {
    echo "\nAviso: Existen ambas tablas 'menu_roles' y 'rol_menu'. Conviene unificar su uso." . PHP_EOL;
}

// Cerrar conexión
$conn->close();

exit(0);
?>