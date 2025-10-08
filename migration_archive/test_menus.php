<?php
require_once 'config/config.php';
require_once 'models/MenuModel.php';

// Verificar conexión
$menuModel = new MenuModel();

echo "<h2>Verificación de Menús y Submenús</h2>";

// Obtener todos los menús
try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    echo "<h3>1. Todos los menús en la base de datos:</h3>";
    $result = $conn->query("SELECT * FROM menus ORDER BY menu_padre_id, orden");
    
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Nombre</th><th>Menú Padre ID</th><th>Es Submenú</th><th>Data URL</th><th>Icono</th><th>Orden</th><th>Estatus</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . $row['id'] . "</td>";
            echo "<td>" . htmlspecialchars($row['nombre_menu']) . "</td>";
            echo "<td>" . ($row['menu_padre_id'] ?? 'NULL') . "</td>";
            echo "<td>" . ($row['es_submenu'] ? 'Sí' : 'No') . "</td>";
            echo "<td>" . htmlspecialchars($row['data_url'] ?? '') . "</td>";
            echo "<td>" . htmlspecialchars($row['icono'] ?? '') . "</td>";
            echo "<td>" . $row['orden'] . "</td>";
            echo "<td>" . $row['estatus'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No se encontraron menús en la base de datos.</p>";
    }
    
    echo "<h3>2. Asignaciones de menús a roles:</h3>";
    $result = $conn->query("SELECT rm.*, m.nombre_menu, r.nombre as rol_nombre 
                           FROM rol_menu rm 
                           INNER JOIN menus m ON rm.menu_id = m.id 
                           INNER JOIN roles r ON rm.rol_id = r.id 
                           ORDER BY rm.rol_id, m.orden");
    
    if ($result && $result->num_rows > 0) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>Rol</th><th>Menú</th><th>Fecha Asignación</th></tr>";
        
        while ($row = $result->fetch_assoc()) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($row['rol_nombre']) . "</td>";
            echo "<td>" . htmlspecialchars($row['nombre_menu']) . "</td>";
            echo "<td>" . $row['fecha_asignacion'] . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>No se encontraron asignaciones de menús a roles.</p>";
    }
    
    // Verificar menús para el rol actual
    if (isset($_SESSION['user_data']['rol_id'])) {
        $rolId = $_SESSION['user_data']['rol_id'];
        echo "<h3>3. Menús para el rol actual (ID: $rolId):</h3>";
        
        $menus = $menuModel->getMenusByRole($rolId);
        
        if (!empty($menus)) {
            echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
            echo "<tr><th>ID</th><th>Nombre</th><th>Menú Padre ID</th><th>Es Submenú</th><th>Data URL</th><th>Icono</th><th>Orden</th></tr>";
            
            foreach ($menus as $menu) {
                echo "<tr>";
                echo "<td>" . $menu['id'] . "</td>";
                echo "<td>" . htmlspecialchars($menu['nombre_menu']) . "</td>";
                echo "<td>" . ($menu['menu_padre_id'] ?? 'NULL') . "</td>";
                echo "<td>" . ($menu['es_submenu'] ? 'Sí' : 'No') . "</td>";
                echo "<td>" . htmlspecialchars($menu['data_url'] ?? '') . "</td>";
                echo "<td>" . htmlspecialchars($menu['icono'] ?? '') . "</td>";
                echo "<td>" . $menu['orden'] . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p>No se encontraron menús para este rol.</p>";
        }
    }
    
    $conn->close();
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>