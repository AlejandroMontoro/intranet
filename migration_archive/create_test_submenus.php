<?php
require_once 'config/config.php';

try {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    echo "<h2>Creando submenús de prueba...</h2>";
    
    // Primero, verificar qué menús principales existen
    $result = $conn->query("SELECT id, nombre_menu FROM menus WHERE menu_padre_id IS NULL AND estatus = 'A' ORDER BY orden");
    
    if ($result && $result->num_rows > 0) {
        echo "<h3>Menús principales encontrados:</h3>";
        echo "<ul>";
        
        $menusPrincipales = [];
        while ($row = $result->fetch_assoc()) {
            echo "<li>ID: " . $row['id'] . " - " . htmlspecialchars($row['nombre_menu']) . "</li>";
            $menusPrincipales[] = $row;
        }
        echo "</ul>";
        
        // Crear submenús para "Configuración" (asumiendo que existe)
        $configMenuId = null;
        foreach ($menusPrincipales as $menu) {
            if (stripos($menu['nombre_menu'], 'configuraci') !== false) {
                $configMenuId = $menu['id'];
                break;
            }
        }
        
        if ($configMenuId) {
            echo "<h3>Creando submenús para Configuración (ID: $configMenuId):</h3>";
            
            // Verificar si ya existen submenús
            $existingSubmenus = $conn->query("SELECT COUNT(*) as count FROM menus WHERE menu_padre_id = $configMenuId");
            $count = $existingSubmenus->fetch_assoc()['count'];
            
            if ($count == 0) {
                // Crear submenús
                $submenus = [
                    [
                        'nombre' => 'Gestión de Menús',
                        'url' => '../views/configuracion/menus.php',
                        'icono' => 'bi bi-menu-button-wide',
                        'orden' => 1
                    ],
                    [
                        'nombre' => 'Roles y Permisos',
                        'url' => '../views/config/menu_roles.php',
                        'icono' => 'bi bi-shield-check',
                        'orden' => 2
                    ],
                    [
                        'nombre' => 'Configuración Sistema',
                        'url' => '../views/configuracion/index.php',
                        'icono' => 'bi bi-gear',
                        'orden' => 3
                    ]
                ];
                
                foreach ($submenus as $submenu) {
                    $stmt = $conn->prepare("INSERT INTO menus (nombre_menu, data_url, icono, orden, menu_padre_id, es_submenu, estatus) VALUES (?, ?, ?, ?, ?, 1, 'A')");
                    $stmt->bind_param("sssii", $submenu['nombre'], $submenu['url'], $submenu['icono'], $submenu['orden'], $configMenuId);
                    
                    if ($stmt->execute()) {
                        $submenuId = $conn->insert_id;
                        echo "<p>✓ Submenú creado: " . $submenu['nombre'] . " (ID: $submenuId)</p>";
                        
                        // Asignar el submenú al rol administrador (asumiendo rol_id = 1)
                        $stmtRol = $conn->prepare("INSERT INTO rol_menu (rol_id, menu_id, fecha_asignacion) VALUES (1, ?, NOW())");
                        $stmtRol->bind_param("i", $submenuId);
                        
                        if ($stmtRol->execute()) {
                            echo "<p>  ✓ Asignado al rol administrador</p>";
                        } else {
                            echo "<p>  ✗ Error al asignar al rol: " . $stmtRol->error . "</p>";
                        }
                        $stmtRol->close();
                    } else {
                        echo "<p>✗ Error al crear submenú: " . $stmt->error . "</p>";
                    }
                    $stmt->close();
                }
            } else {
                echo "<p>Ya existen $count submenús para Configuración.</p>";
            }
        } else {
            echo "<p>No se encontró un menú de Configuración.</p>";
        }
        
        // Crear submenús para "Gestión de usuarios" si existe
        $usersMenuId = null;
        foreach ($menusPrincipales as $menu) {
            if (stripos($menu['nombre_menu'], 'usuario') !== false || stripos($menu['nombre_menu'], 'gestión') !== false) {
                $usersMenuId = $menu['id'];
                break;
            }
        }
        
        if ($usersMenuId) {
            echo "<h3>Creando submenús para Gestión de usuarios (ID: $usersMenuId):</h3>";
            
            // Verificar si ya existen submenús
            $existingSubmenus = $conn->query("SELECT COUNT(*) as count FROM menus WHERE menu_padre_id = $usersMenuId");
            $count = $existingSubmenus->fetch_assoc()['count'];
            
            if ($count == 0) {
                // Crear submenús
                $submenus = [
                    [
                        'nombre' => 'Lista de Usuarios',
                        'url' => '../views/usuarios/index.php',
                        'icono' => 'bi bi-people',
                        'orden' => 1
                    ],
                    [
                        'nombre' => 'Gestión de Roles',
                        'url' => '../views/usuarios/roles.php',
                        'icono' => 'bi bi-person-badge',
                        'orden' => 2
                    ]
                ];
                
                foreach ($submenus as $submenu) {
                    $stmt = $conn->prepare("INSERT INTO menus (nombre_menu, data_url, icono, orden, menu_padre_id, es_submenu, estatus) VALUES (?, ?, ?, ?, ?, 1, 'A')");
                    $stmt->bind_param("sssii", $submenu['nombre'], $submenu['url'], $submenu['icono'], $submenu['orden'], $usersMenuId);
                    
                    if ($stmt->execute()) {
                        $submenuId = $conn->insert_id;
                        echo "<p>✓ Submenú creado: " . $submenu['nombre'] . " (ID: $submenuId)</p>";
                        
                        // Asignar el submenú al rol administrador
                        $stmtRol = $conn->prepare("INSERT INTO rol_menu (rol_id, menu_id, fecha_asignacion) VALUES (1, ?, NOW())");
                        $stmtRol->bind_param("i", $submenuId);
                        
                        if ($stmtRol->execute()) {
                            echo "<p>  ✓ Asignado al rol administrador</p>";
                        } else {
                            echo "<p>  ✗ Error al asignar al rol: " . $stmtRol->error . "</p>";
                        }
                        $stmtRol->close();
                    } else {
                        echo "<p>✗ Error al crear submenú: " . $stmt->error . "</p>";
                    }
                    $stmt->close();
                }
            } else {
                echo "<p>Ya existen $count submenús para Gestión de usuarios.</p>";
            }
        }
        
    } else {
        echo "<p>No se encontraron menús principales en la base de datos.</p>";
    }
    
    $conn->close();
    echo "<h3>Proceso completado.</h3>";
    echo "<p><a href='includes/menu_dinamico.php'>Ver menú actualizado</a></p>";
    
} catch (Exception $e) {
    echo "<p style='color: red;'>Error: " . $e->getMessage() . "</p>";
}
?>