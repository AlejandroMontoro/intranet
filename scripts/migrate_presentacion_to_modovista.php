<?php
require_once 'config/config.php';
$conn = getDbConnection();

function runQuery($conn, $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "Success: $sql\n";
    } else {
        echo "Error: " . $conn->error . "\nSQL: $sql\n";
        // Don't stop on error, try to proceed or handle it
    }
}

// 1. Drop Foreign Keys
echo "Dropping Foreign Keys...\n";
runQuery($conn, "ALTER TABLE documentos_config_visual DROP FOREIGN KEY fk_cfg_presentacion");
runQuery($conn, "ALTER TABLE documentos_vinculacion DROP FOREIGN KEY fk_vinc_presentacion");

// 2. Rename Table
echo "Renaming Table...\n";
runQuery($conn, "RENAME TABLE documentos_presentacion_tipo TO documentos_modos_vista");

// 3. Rename Columns
echo "Renaming Columns...\n";
runQuery($conn, "ALTER TABLE documentos_modos_vista CHANGE id_presentacion id_modo_vista INT(11) NOT NULL AUTO_INCREMENT");
runQuery($conn, "ALTER TABLE documentos_config_visual CHANGE id_presentacion id_modo_vista INT(11) DEFAULT NULL");
runQuery($conn, "ALTER TABLE documentos_vinculacion CHANGE id_presentacion id_modo_vista INT(11) DEFAULT NULL");

// 4. Re-add Foreign Keys
echo "Re-adding Foreign Keys...\n";
runQuery($conn, "ALTER TABLE documentos_config_visual ADD CONSTRAINT fk_cfg_modovista FOREIGN KEY (id_modo_vista) REFERENCES documentos_modos_vista(id_modo_vista)");
runQuery($conn, "ALTER TABLE documentos_vinculacion ADD CONSTRAINT fk_vinc_modovista FOREIGN KEY (id_modo_vista) REFERENCES documentos_modos_vista(id_modo_vista)");

echo "Migration completed.\n";
?>
