<?php
require_once __DIR__ . '/../config/config.php';
$conn = getDbConnection();

echo "Checking menus...\n";
$res = mysqli_query($conn, "SELECT id, nombre_menu, data_url FROM core_menus WHERE nombre_menu IN ('Vinculación', 'Vinculacion', 'Configuración Visual', 'Configuracion Visual', 'Modos de Vista', 'Presentacion', 'Presentación', 'Categorías', 'Categorias')");
while ($row = mysqli_fetch_assoc($res)) {
    echo "Found: ID={$row['id']}, Name={$row['nombre_menu']}, URL={$row['data_url']}\n";
}
echo "Done.\n";
