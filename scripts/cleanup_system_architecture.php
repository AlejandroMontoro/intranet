<?php
require_once __DIR__ . '/../config/config.php';

$conn = getDbConnection();

function runQuery($conn, $sql) {
    echo "Ejecutando: $sql\n";
    if (mysqli_query($conn, $sql)) {
        echo "OK\n";
    } else {
        echo "Error: " . mysqli_error($conn) . "\n";
    }
}

// 1. Agregar columna id_carpeta a documentos si no existe
$check = mysqli_query($conn, "SHOW COLUMNS FROM documentos LIKE 'id_carpeta'");
if (mysqli_num_rows($check) == 0) {
    runQuery($conn, "ALTER TABLE documentos ADD COLUMN id_carpeta INT(11) DEFAULT NULL AFTER id_tipo");
    runQuery($conn, "ALTER TABLE documentos ADD CONSTRAINT fk_doc_carpeta FOREIGN KEY (id_carpeta) REFERENCES documentos_carpetas(id_carpeta) ON DELETE SET NULL");
}

// 2. Migrar datos de vinculacion a documentos (tomar la primera carpeta encontrada)
$sqlMigrate = "UPDATE documentos d 
               JOIN (
                   SELECT id_documento, MIN(id_carpeta) as carpeta_id 
                   FROM documentos_vinculacion 
                   WHERE activo = 1 
                   GROUP BY id_documento
               ) v ON d.id_documento = v.id_documento
               SET d.id_carpeta = v.carpeta_id
               WHERE d.id_carpeta IS NULL";
runQuery($conn, $sqlMigrate);

// 3. Eliminar tablas obsoletas
runQuery($conn, "DROP TABLE IF EXISTS documentos_vinculacion");
runQuery($conn, "DROP TABLE IF EXISTS documentos_config_visual");

// 4. Limpiar menús
runQuery($conn, "DELETE FROM core_rol_menu WHERE menu_id IN (SELECT id FROM core_menus WHERE data_url IN ('vinculacion.php', 'config_visual.php'))");
runQuery($conn, "DELETE FROM core_menus WHERE data_url IN ('vinculacion.php', 'config_visual.php')");

echo "Limpieza completada.\n";
