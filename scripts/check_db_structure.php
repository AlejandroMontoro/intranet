<?php
require_once 'config/config.php';
$conn = getDbConnection();

function describeTable($conn, $table) {
    echo "Table: $table\n";
    $res = $conn->query("DESCRIBE $table");
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            echo "  " . $row['Field'] . " - " . $row['Type'] . "\n";
        }
    } else {
        echo "  Table not found or error: " . $conn->error . "\n";
    }
    echo "\n";
}

describeTable($conn, 'documentos');
describeTable($conn, 'documentos_config_visual');
describeTable($conn, 'documentos_presentacion_tipo');
describeTable($conn, 'documentos_presentacion'); // Just in case
?>
