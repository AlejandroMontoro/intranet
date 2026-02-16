<?php
/**
 * Script de Reinicio Completo y Carga Inicial del Sistema de Documentos
 * 
 * Acciones:
 * 1. Elimina todos los documentos y sus relaciones (versiones, roles).
 * 2. Elimina todas las carpetas virtuales.
 * 3. Limpia los archivos físicos de los directorios de almacenamiento.
 * 4. Reinicia los contadores de ID (AUTO_INCREMENT).
 * 5. Carga la estructura de carpetas base.
 * 
 * Uso: Ejecutar desde línea de comandos para reiniciar completamente el módulo.
 */

// Detectar entorno para ruta de configuración
$configPath = __DIR__ . '/../config/config.php';
if (!file_exists($configPath)) {
    die("Error: No se encuentra el archivo de configuración en $configPath\n");
}
require_once $configPath;

// Configuración de ejecución
set_time_limit(300);
ini_set('memory_limit', '256M');
header('Content-Type: text/plain; charset=utf-8');

echo "=================================================\n";
echo "   REINICIO Y SEEDING - SISTEMA DE DOCUMENTOS    \n";
echo "=================================================\n\n";

$conn = getDbConnection();
$conn->autocommit(false);

// ==========================================
// 1. Limpieza de Base de Datos
// ==========================================
echo "[1/3] Limpiando Base de Datos...\n";

try {
    // Desactivar restricciones de clave foránea
    $conn->query("SET FOREIGN_KEY_CHECKS = 0");

    $tables = [
        'documentos_roles',
        'documentos_versiones',
        'documentos',
        'documentos_carpetas'
    ];

    foreach ($tables as $table) {
        // Eliminar datos
        if (!$conn->query("DELETE FROM $table")) {
            throw new Exception("Error eliminando datos de $table: " . $conn->error);
        }
        echo "  - Datos eliminados de: $table\n";

        // Reiniciar contador
        if (!$conn->query("ALTER TABLE $table AUTO_INCREMENT = 1")) {
            throw new Exception("Error reiniciando ID de $table: " . $conn->error);
        }
        echo "  - Contador reiniciado para: $table\n";
    }

    // Reactivar restricciones
    $conn->query("SET FOREIGN_KEY_CHECKS = 1");
    $conn->commit();
    echo "  > Base de datos limpia correctamente.\n\n";

} catch (Exception $e) {
    $conn->rollback();
    echo "  ! ERROR CRÍTICO EN BD: " . $e->getMessage() . "\n";
    exit(1);
}

// ==========================================
// 2. Limpieza de Archivos Físicos
// ==========================================
echo "[2/3] Limpiando Archivos Físicos...\n";

function borrarDirectorioRecursivo($dir) {
    if (!file_exists($dir)) return true;
    if (!is_dir($dir)) return unlink($dir);
    
    foreach (scandir($dir) as $item) {
        if ($item == '.' || $item == '..') continue;
        if (!borrarDirectorioRecursivo($dir . DIRECTORY_SEPARATOR . $item)) return false;
    }
    return rmdir($dir);
}

$directorios = [
    STORAGE_DOCUMENTOS_PATH,
    STORAGE_ELIMINADOS_PATH,
    STORAGE_VENCIDOS_PATH
];

foreach ($directorios as $dir) {
    echo "  - Procesando: $dir\n";
    
    // Eliminar contenido si existe
    if (file_exists($dir)) {
        borrarDirectorioRecursivo($dir);
    }
    
    // Recrear directorio vacío
    if (!file_exists($dir)) {
        if (mkdir($dir, 0755, true)) {
            echo "    > Directorio recreado.\n";
        } else {
            echo "    ! Error al crear directorio.\n";
        }
    }
}
echo "  > Sistema de archivos limpio.\n\n";

// ==========================================
// 3. Carga de Estructura de Carpetas (Seeding)
// ==========================================
echo "[3/3] Cargando Estructura de Carpetas...\n";

try {
    $conn->autocommit(false);

    $estructura = [
        'Filosofía Organizacional' => [
            'Misión',
            'Visión',
            'Valores',
            'Principios',
            'Historia',
            'Objetivo',
            'Valores comerciales'
        ],
        'Comunicados' => [],
        'Documentos' => [
            'Manuales de puesto',
            'Decálogos de puesto',
            'Formatos'
        ],
        'Capacitación' => [
            'Fichas técnicas',
            'Pláticas',
            'Capsulas'
        ],
        'Resultados' => [
            'Informe',
            'Productividad',
            'BxA',
            'Sistemas'
        ],
        'Directorio' => [
            'Sitios de fabricantes',
            'Sucursales',
            'Atención del personal de corporativo'
        ]
    ];

    $stmt = $conn->prepare("INSERT INTO documentos_carpetas (nombre, parent_id, activo) VALUES (?, ?, 1)");
    
    foreach ($estructura as $raiz => $hijos) {
        // Insertar carpeta raíz
        $parentId = null;
        $stmt->bind_param("si", $raiz, $parentId);
        
        if (!$stmt->execute()) {
            throw new Exception("Error al insertar raíz '$raiz': " . $stmt->error);
        }
        
        $raizId = $conn->insert_id;
        echo "  + Raíz: $raiz (ID: $raizId)\n";

        // Insertar subcarpetas
        if (!empty($hijos)) {
            foreach ($hijos as $hijo) {
                $stmt->bind_param("si", $hijo, $raizId);
                if (!$stmt->execute()) {
                    throw new Exception("Error al insertar subcarpeta '$hijo': " . $stmt->error);
                }
                echo "    - Sub: $hijo (ID: " . $conn->insert_id . ")\n";
            }
        }
    }
    
    $conn->commit();
    echo "  > Estructura de carpetas cargada correctamente.\n\n";

} catch (Exception $e) {
    $conn->rollback();
    echo "  ! ERROR AL CARGAR CARPETAS: " . $e->getMessage() . "\n";
    exit(1);
}

echo "=================================================\n";
echo "   PROCESO COMPLETADO CON ÉXITO\n";
echo "=================================================\n";
