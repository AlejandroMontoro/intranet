<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }

function listTable($conn, $table, $cols) {
    $sql = "SELECT " . implode(",", $cols) . " FROM $table ORDER BY nombre";
    $res = mysqli_query($conn, $sql);
    if (!$res) { echo "ERROR: $table\n"; return; }
    while ($row = mysqli_fetch_assoc($res)) {
        echo $table . ": " . $row['nombre'] . " (" . (isset($row['activo']) ? $row['activo'] : '1') . ")\n";
    }
}

listTable($conn, 'documentos_tipo', ['nombre','activo']);
listTable($conn, 'documentos_presentacion_tipo', ['nombre','activo']);
listTable($conn, 'documentos_carpetas', ['nombre','activo']);
exit(0);

