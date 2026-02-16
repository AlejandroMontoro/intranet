<?php
/**
 * Script de Limpieza de Documentos y Carpetas Virtuales
 * 
 * Uso:
 * php scripts/clean_documents.php [opciones]
 * 
 * Opciones:
 * -h, --help            Muestra esta ayuda
 * --all                 Limpia TODAS las carpetas raíz (reinicia estructura completa)
 * --folder-ids=<ids>    Lista separada por comas de IDs de carpetas a limpiar (ej: 1,5,10)
 * --delete-roots        Elimina también las carpetas raíz (VACÍA TOTALMENTE EL SISTEMA)
 * --dry-run             Ejecuta en modo prueba (sin eliminar nada)
 * --backup              Realiza un respaldo de los registros eliminados
 * --log-level=<level>   Nivel de log (INFO, DEBUG). Default: INFO
 * 
 * Descripción:
 * Elimina recursivamente documentos y subcarpetas.
 * Si se usa --delete-roots con --all, el sistema quedará sin ninguna carpeta virtual.
 */

if (php_sapi_name() !== 'cli') {
    die("Este script solo puede ejecutarse desde la línea de comandos.\n");
}

require_once __DIR__ . '/../config/config.php';

// Configuración predeterminada
$config = [
    'dry_run' => false,
    'backup' => false,
    'log_level' => 'INFO',
    'folder_ids' => [],
    'all' => false,
    'delete_roots' => false
];

// Parseo de argumentos
$shortopts = "h";
$longopts = [
    "help",
    "all",
    "folder-ids:",
    "dry-run",
    "backup",
    "log-level:",
    "delete-roots"
];

$options = getopt($shortopts, $longopts);

if (isset($options['h']) || isset($options['help'])) {
    showHelp();
    exit(0);
}

if (isset($options['dry-run'])) {
    $config['dry_run'] = true;
}

if (isset($options['backup'])) {
    $config['backup'] = true;
}

if (isset($options['all'])) {
    $config['all'] = true;
}

if (isset($options['delete-roots'])) {
    $config['delete_roots'] = true;
}

if (isset($options['folder-ids'])) {
    $ids = explode(',', $options['folder-ids']);
    $config['folder_ids'] = array_filter(array_map('intval', $ids));
}

if (isset($options['log-level'])) {
    $config['log_level'] = strtoupper($options['log-level']);
}

// Validación de argumentos
if (!$config['all'] && empty($config['folder_ids'])) {
    echo "Error: Debe especificar --all o --folder-ids\n\n";
    showHelp();
    exit(1);
}

// Inicialización
$conn = getDbConnection();
if ($conn->connect_error) {
    die("Error de conexión a la BD: " . $conn->connect_error);
}

$logFile = __DIR__ . '/../storage/logs/cleanup_' . date('Y-m-d_H-i-s') . '.log';
$backupFile = __DIR__ . '/../storage/backups/docs_backup_' . date('Y-m-d_H-i-s') . '.json';
$backupData = [];
$stats = [
    'folders_processed' => 0,
    'folders_deleted' => 0,
    'files_deleted' => 0,
    'files_failed' => 0,
    'db_records_deleted' => 0,
    'errors' => 0
];

// Asegurar directorio de logs y backups
if (!is_dir(dirname($logFile))) @mkdir(dirname($logFile), 0755, true);
if ($config['backup'] && !is_dir(dirname($backupFile))) @mkdir(dirname($backupFile), 0755, true);

logMsg("Inicio de limpieza. Modo: " . ($config['dry_run'] ? "DRY-RUN" : "LIVE"));
logMsg("Configuración: " . json_encode($config));

// Obtener carpetas raíz a procesar
$rootFolders = [];

if ($config['all']) {
    $sql = "SELECT id_carpeta, nombre FROM documentos_carpetas WHERE parent_id IS NULL OR parent_id = 0";
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $rootFolders[] = $row;
    }
} else {
    foreach ($config['folder_ids'] as $id) {
        $sql = "SELECT id_carpeta, nombre FROM documentos_carpetas WHERE id_carpeta = " . intval($id);
        $res = $conn->query($sql);
        if ($row = $res->fetch_assoc()) {
            $rootFolders[] = $row;
        } else {
            logMsg("Advertencia: Carpeta ID $id no encontrada.", 'WARN');
        }
    }
}

logMsg("Carpetas raíz encontradas para procesar: " . count($rootFolders));

// Procesamiento principal
foreach ($rootFolders as $folder) {
    logMsg("Procesando carpeta raíz: " . $folder['nombre'] . " (ID: " . $folder['id_carpeta'] . ")");
    $preserveRoot = !$config['delete_roots'];
    cleanFolder($folder['id_carpeta'], $preserveRoot); 
}

    // 2.1 Limpieza de carpetas de prueba generadas automáticamente (TEST_AUTO_*)
    // Estas se crearon durante los tests y no deberían quedar como raíz
    if ($config['all']) {
        logMsg("Buscando carpetas de prueba residuales...");
        $conn->query("DELETE FROM documentos_carpetas WHERE nombre LIKE 'TEST_AUTO_%'");
        $deletedTests = $conn->affected_rows;
        if ($deletedTests > 0) {
            logMsg("Carpetas de prueba residuales eliminadas: $deletedTests");
        }
    }

if ($config['all']) {
        logMsg("Procesando documentos huérfanos (sin carpeta)...");
        cleanOrphans();
        
        logMsg("Procesando limpieza física profunda de carpetas de almacenamiento...");
        cleanPhysicalDirectory(STORAGE_DOCUMENTOS_PATH);
        if (defined('STORAGE_VENCIDOS_PATH')) cleanPhysicalDirectory(STORAGE_VENCIDOS_PATH);
        if (defined('STORAGE_ELIMINADOS_PATH')) cleanPhysicalDirectory(STORAGE_ELIMINADOS_PATH);
    }

    // Guardar backup si es necesario
    if ($config['backup'] && !empty($backupData)) {
        if ($config['dry_run']) {
            logMsg("Backup simulado (no se escribe archivo en dry-run). Registros: " . count($backupData));
        } else {
            $json = json_encode($backupData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            if (file_put_contents($backupFile, $json)) {
                logMsg("Backup guardado en: $backupFile");
            } else {
                logMsg("Error al guardar backup en: $backupFile", 'ERROR');
            }
        }
    }

    // 4. Limpieza de Bitácora (Opcional, pero recomendada si se quiere "borrón y cuenta nueva")
    // Solo eliminamos eventos relacionados con documentos
    if ($config['all'] && !$config['dry_run']) {
        logMsg("Limpiando bitácora de eventos relacionados con documentos...");
        $conn->query("DELETE FROM core_bitacora_eventos WHERE tipo_recurso = 'documento'");
        $affected = $conn->affected_rows;
        logMsg("Eventos de bitácora eliminados: $affected");
    }

    // Verificación Post-Ejecución
verifyCleanup();

logMsg("Fin del proceso.");
logMsg("Estadísticas: " . json_encode($stats));

// ==========================================
// Funciones
// ==========================================

function cleanFolder($folderId, $isRoot = false) {
    global $conn, $config, $stats, $backupData;

    $stats['folders_processed']++;

    // 1. Obtener subcarpetas y procesar recursivamente
    $subFolders = [];
    $sql = "SELECT id_carpeta, nombre FROM documentos_carpetas WHERE parent_id = " . intval($folderId);
    $res = $conn->query($sql);
    while ($row = $res->fetch_assoc()) {
        $subFolders[] = $row;
    }

    foreach ($subFolders as $sub) {
        cleanFolder($sub['id_carpeta'], false);
    }

    // 2. Eliminar documentos en esta carpeta
    $docs = [];
    $sqlDocs = "SELECT * FROM documentos WHERE id_carpeta = " . intval($folderId);
    $resDocs = $conn->query($sqlDocs);
    while ($row = $resDocs->fetch_assoc()) {
        $docs[] = $row;
    }

    foreach ($docs as $doc) {
        deleteDocument($doc);
    }

    // 3. Si NO es raíz, eliminar la carpeta de la BD
    if (!$isRoot) {
        if ($config['backup']) {
            $backupData['folders'][] = [
                'id' => $folderId,
                'parent' => $folderId // Simplified context
            ];
        }

        if ($config['dry_run']) {
            logMsg("[DRY-RUN] Eliminaría carpeta virtual ID: $folderId");
            $stats['folders_deleted']++;
        } else {
            // Verificar si quedó vacía (seguridad extra)
            $check = $conn->query("SELECT COUNT(*) as c FROM documentos WHERE id_carpeta = $folderId");
            $count = $check->fetch_assoc()['c'];
            
            $checkSub = $conn->query("SELECT COUNT(*) as c FROM documentos_carpetas WHERE parent_id = $folderId");
            $countSub = $checkSub->fetch_assoc()['c'];

            if ($count == 0 && $countSub == 0) {
                $delSql = "DELETE FROM documentos_carpetas WHERE id_carpeta = $folderId";
                if ($conn->query($delSql)) {
                    logMsg("Carpeta virtual eliminada ID: $folderId", 'DEBUG');
                    $stats['folders_deleted']++;
                } else {
                    logMsg("Error eliminando carpeta ID $folderId: " . $conn->error, 'ERROR');
                    $stats['errors']++;
                }
            } else {
                logMsg("No se pudo eliminar carpeta ID $folderId, no está vacía ($count docs, $countSub subs)", 'ERROR');
                $stats['errors']++;
            }
        }
    } else {
        logMsg("Carpeta raíz ID $folderId preservada (pero vaciada).", 'DEBUG');
    }
}

function cleanOrphans() {
    global $conn, $config;
    
    $docs = [];
    $sqlDocs = "SELECT * FROM documentos WHERE id_carpeta IS NULL OR id_carpeta = 0";
    $resDocs = $conn->query($sqlDocs);
    while ($row = $resDocs->fetch_assoc()) {
        $docs[] = $row;
    }

    foreach ($docs as $doc) {
        deleteDocument($doc);
    }
}

function cleanPhysicalDirectory($dir) {
    global $config, $stats;

    if (!is_dir($dir)) return;

    $items = scandir($dir);
    foreach ($items as $item) {
        if ($item === '.' || $item === '..') continue;

        $path = $dir . '/' . $item;

        if (is_dir($path)) {
            // Llamada recursiva
            cleanPhysicalDirectory($path);
            
            // Intentar borrar directorio si quedó vacío
            if ($config['dry_run']) {
                logMsg("[DRY-RUN] Eliminaría directorio físico: $path");
            } else {
                if (@rmdir($path)) {
                    logMsg("Directorio físico eliminado: $path", 'DEBUG');
                }
            }
        } else {
            // Es un archivo
            if ($config['dry_run']) {
                logMsg("[DRY-RUN] Eliminaría archivo físico: $path");
            } else {
                if (@unlink($path)) {
                    logMsg("Archivo físico eliminado: $path", 'DEBUG');
                    $stats['files_deleted']++;
                } else {
                    logMsg("Error eliminando archivo físico: $path", 'ERROR');
                    $stats['errors']++;
                }
            }
        }
    }
}

function deleteDocument($doc) {
    global $conn, $config, $stats, $backupData;

    $docId = $doc['id_documento'];
    $ruta = $doc['ruta_fisica'];
    
    // Ruta absoluta
    // Si ruta_fisica es relativa (storage/...), concatenar ROOT_PATH
    // Si ya es absoluta, usarla tal cual
    $fullPath = $ruta;
    if (!file_exists($fullPath) && defined('ROOT_PATH')) {
        $fullPath = ROOT_PATH . '/' . $ruta;
    }

    if ($config['backup']) {
        $backupData['documents'][] = $doc;
    }

    if ($config['dry_run']) {
        logMsg("[DRY-RUN] Eliminaría documento ID $docId: $ruta");
        $stats['files_deleted']++;
        $stats['db_records_deleted']++;
    } else {
        // 1. Eliminar archivo físico
        $fileDeleted = false;
        if (file_exists($fullPath) && is_file($fullPath)) {
            if (unlink($fullPath)) {
                $fileDeleted = true;
                logMsg("Archivo eliminado: $fullPath", 'DEBUG');
                
                // Intentar eliminar directorio padre si queda vacío (estructura /id_doc/archivo)
                $parentDir = dirname($fullPath);
                // Verificar si es un directorio numérico (ID del documento) para evitar borrar directorios padre comunes
                if (basename($parentDir) == $docId) {
                    $filesInDir = glob("$parentDir/*");
                    if (empty($filesInDir)) {
                        @rmdir($parentDir);
                    }
                }
            } else {
                logMsg("Fallo al eliminar archivo: $fullPath", 'ERROR');
                $stats['files_failed']++;
            }
        } else {
            logMsg("Archivo no encontrado (se eliminará registro): $fullPath", 'WARN');
        }

        // 2. Eliminar registros BD
        // Eliminar dependencias primero
        $conn->query("DELETE FROM documentos_roles WHERE id_documento = $docId");
        
        // Eliminar documento
        $delSql = "DELETE FROM documentos WHERE id_documento = $docId";
        if ($conn->query($delSql)) {
            $stats['db_records_deleted']++;
            $stats['files_deleted'] += ($fileDeleted ? 1 : 0);
        } else {
            logMsg("Error eliminando registro BD ID $docId: " . $conn->error, 'ERROR');
            $stats['errors']++;
        }
    }
}

function verifyCleanup() {
    global $conn, $config;
    
    logMsg("--- Verificación Post-Ejecución ---");
    
    if ($config['dry_run']) {
        logMsg("Modo Dry-Run: No hay cambios que verificar.");
        return;
    }

    // Verificar documentos huérfanos en carpetas procesadas
    // Esto es complejo de verificar globalmente si solo borramos parcial
    // Verificamos si quedaron archivos en STORAGE_DOCUMENTOS_PATH
    // Esto solo tiene sentido si usamos --all
    
    if ($config['all']) {
        $res = $conn->query("SELECT COUNT(*) as c FROM documentos");
        $row = $res->fetch_assoc();
        logMsg("Documentos restantes en BD: " . $row['c']);
        
        $res2 = $conn->query("SELECT COUNT(*) as c FROM documentos_carpetas WHERE parent_id > 0");
        $row2 = $res2->fetch_assoc();
        logMsg("Subcarpetas restantes en BD: " . $row2['c']);
    }
}

function logMsg($msg, $level = 'INFO') {
    global $config, $logFile;
    
    if ($level === 'DEBUG' && $config['log_level'] !== 'DEBUG') {
        return;
    }

    $timestamp = date('Y-m-d H:i:s');
    $formattedMsg = "[$timestamp] [$level] $msg";
    
    echo $formattedMsg . "\n";
    
    file_put_contents($logFile, $formattedMsg . "\n", FILE_APPEND);
}

function showHelp() {
    echo "Uso: php clean_documents.php [opciones]\n";
    echo "Opciones:\n";
    echo "  -h, --help            Muestra esta ayuda\n";
    echo "  --all                 Limpia TODAS las carpetas raíz\n";
    echo "  --folder-ids=<ids>    IDs de carpetas a limpiar (ej: 1,5)\n";
    echo "  --delete-roots        Elimina también las carpetas raíz\n";
    echo "  --dry-run             Simular ejecución\n";
    echo "  --backup              Guardar respaldo de registros\n";
    echo "  --log-level=<lvl>     INFO o DEBUG\n";
}
