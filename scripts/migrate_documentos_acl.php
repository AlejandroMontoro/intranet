<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();
if (!$conn) { echo "ERROR: conexión BD\n"; exit(1); }

function execq($conn, $sql) {
    $ok = mysqli_query($conn, $sql);
    if (!$ok) {
        echo "ERR: " . mysqli_error($conn) . "\n";
        echo $sql . "\n";
        return false;
    }
    echo "OK: $sql\n";
    return true;
}

function hasColumn($conn, $table, $col) {
    $stmt = mysqli_prepare($conn, "SHOW COLUMNS FROM `$table` LIKE ?");
    if (!$stmt) { return false; }
    mysqli_stmt_bind_param($stmt, "s", $col);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_row($res) : null;
    mysqli_stmt_close($stmt);
    return (bool)$row;
}

function hasTable($conn, $table) {
    $stmt = mysqli_prepare($conn, "SHOW TABLES LIKE ?");
    if (!$stmt) { return false; }
    mysqli_stmt_bind_param($stmt, "s", $table);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $row = $res ? mysqli_fetch_row($res) : null;
    mysqli_stmt_close($stmt);
    return (bool)$row;
}

if (!hasColumn($conn, 'documentos', 'es_publico')) {
    execq($conn, "ALTER TABLE `documentos` ADD COLUMN `es_publico` TINYINT(1) NOT NULL DEFAULT 0");
}
if (!hasColumn($conn, 'documentos', 'destacado')) {
    execq($conn, "ALTER TABLE `documentos` ADD COLUMN `destacado` TINYINT(1) NOT NULL DEFAULT 0");
}
if (!hasColumn($conn, 'documentos', 'excluir_dashboard')) {
    execq($conn, "ALTER TABLE `documentos` ADD COLUMN `excluir_dashboard` TINYINT(1) NOT NULL DEFAULT 0");
}
if (!hasColumn($conn, 'documentos', 'comunicado')) {
    execq($conn, "ALTER TABLE `documentos` ADD COLUMN `comunicado` TINYINT(1) NOT NULL DEFAULT 0");
}

if (!hasTable($conn, 'documentos_roles')) {
    execq($conn, "CREATE TABLE `documentos_roles` (
        `id_documento` INT NOT NULL,
        `id_rol` INT NOT NULL,
        `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
        `created_by` INT NULL,
        PRIMARY KEY (`id_documento`, `id_rol`),
        KEY `idx_documentos_roles_rol` (`id_rol`),
        KEY `idx_documentos_roles_doc` (`id_documento`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

if (hasColumn($conn, 'documentos', 'es_publico')) {
    execq($conn, "UPDATE `documentos` SET `es_publico` = 0 WHERE `es_publico` IS NULL");
}
if (hasColumn($conn, 'documentos', 'destacado')) {
    execq($conn, "UPDATE `documentos` SET `destacado` = 0 WHERE `destacado` IS NULL");
}
if (hasColumn($conn, 'documentos', 'excluir_dashboard')) {
    execq($conn, "UPDATE `documentos` SET `excluir_dashboard` = 0 WHERE `excluir_dashboard` IS NULL");
}
if (hasColumn($conn, 'documentos', 'comunicado')) {
    execq($conn, "UPDATE `documentos` SET `comunicado` = 0 WHERE `comunicado` IS NULL");
}

echo "DONE\n";
exit(0);
