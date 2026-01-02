<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();

if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

// Verificar tabla documentos_tipo
$res = $conn->query("SELECT * FROM documentos_tipo");
if ($res) {
    echo "Tabla 'documentos_tipo' existe.\n";
    $count = $res->num_rows;
    echo "Número de filas: " . $count . "\n";
    while ($row = $res->fetch_assoc()) {
        echo "ID: " . $row['id_tipo'] . " - Nombre: " . $row['nombre'] . "\n";
    }
} else {
    echo "Error consultando 'documentos_tipo': " . $conn->error . "\n";
}

// Verificar tabla documentos_estado
$res = $conn->query("SELECT * FROM documentos_estado");
if ($res) {
    echo "\nTabla 'documentos_estado' existe. Filas: " . $res->num_rows . "\n";
} else {
    echo "\nError consultando 'documentos_estado': " . $conn->error . "\n";
}
