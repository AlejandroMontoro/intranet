<?php
require_once __DIR__ . '/config/config.php';
$conn = getDbConnection();

$types = [
    ['nombre' => 'Acordeón', 'descripcion' => 'Lista colapsable para FAQs o manuales'],
    ['nombre' => 'Árbol', 'descripcion' => 'Vista jerárquica de carpetas y archivos'],
    ['nombre' => 'Timeline', 'descripcion' => 'Línea de tiempo cronológica'],
    ['nombre' => 'Calendario', 'descripcion' => 'Vista de calendario por fecha de vigencia/alta'],
    ['nombre' => 'Masonry', 'descripcion' => 'Galería tipo Pinterest dinámica'],
    ['nombre' => 'Kanban', 'descripcion' => 'Tablero de estados (Pendiente, Vigente, etc)'],
    ['nombre' => 'Wiki', 'descripcion' => 'Vista de lectura tipo artículo o documentación']
];

echo "Iniciando actualización de tipos de presentación...\n";

foreach ($types as $type) {
    $name = $type['nombre'];
    $desc = $type['descripcion'];
    
    // Check if exists
    $stmt = $conn->prepare("SELECT id_presentacion FROM documentos_presentacion_tipo WHERE nombre = ?");
    $stmt->bind_param("s", $name);
    $stmt->execute();
    $res = $stmt->get_result();
    
    if ($res->num_rows == 0) {
        $stmtInsert = $conn->prepare("INSERT INTO documentos_presentacion_tipo (nombre, descripcion, activo) VALUES (?, ?, 1)");
        $stmtInsert->bind_param("ss", $name, $desc);
        if ($stmtInsert->execute()) {
            echo "[OK] Insertado: $name\n";
        } else {
            echo "[ERROR] Falló al insertar $name: " . $conn->error . "\n";
        }
    } else {
        echo "[SKIP] Ya existe: $name\n";
    }
}

echo "Proceso finalizado.\n";
