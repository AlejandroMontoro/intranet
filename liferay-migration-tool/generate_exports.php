<?php
// Script de Exportación de Datos de Migración Liferay
// Genera archivos JSON y README para análisis externo.

// ==========================================
// CONFIGURACIÓN
// ==========================================
require 'config.php';
$dbPort = isset($dbPort) ? $dbPort : '3306';
$targetGroupId = isset($defaultGroupId) ? $defaultGroupId : 451292;

// ==========================================
// HELPER FUNCTIONS
// ==========================================
function cleanName($name) {
    if (strpos($name, '<?xml') !== false) {
        try {
            $xml = new SimpleXMLElement($name);
            // Intentar obtener el nombre en español o inglés, o el primero disponible
            $namespaces = $xml->getNamespaces(true);
            // La estructura suele ser <Name language-id="es_ES">Valor</Name>
            // SimpleXMLElement a veces es tricky con atributos.
            // Hack rápido con regex para no depender de libs complejas
            if (preg_match('/<Name language-id="[^"]+">([^<]+)<\/Name>/', $name, $matches)) {
                return $matches[1];
            }
        } catch (Exception $e) {}
        return strip_tags($name);
    }
    return $name;
}

function buildTree($parentId, &$foldersByParent, &$filesByFolder, &$shortcutsByFolder, &$permissionsByEntity) {
    $node = [];
    
    // Carpetas hijas
    if (isset($foldersByParent[$parentId])) {
        foreach ($foldersByParent[$parentId] as $folder) {
            $fId = $folder['folderId'];
            $item = [
                'type' => 'folder',
                'id' => $fId,
                'name' => $folder['name'],
                'description' => $folder['description'],
                'permissions' => isset($permissionsByEntity[(string)$fId]) ? array_unique($permissionsByEntity[(string)$fId]) : [],
                'children' => buildTree($fId, $foldersByParent, $filesByFolder, $shortcutsByFolder, $permissionsByEntity)
            ];
            $node[] = $item;
        }
    }
    
    // Archivos
    if (isset($filesByFolder[$parentId])) {
        foreach ($filesByFolder[$parentId] as $file) {
            $fId = $file['fileEntryId'];
            $item = [
                'type' => 'file',
                'id' => $fId,
                'title' => $file['title'],
                'extension' => $file['extension'],
                'size_bytes' => (int)$file['size_'],
                'version' => $file['version'],
                'mimeType' => $file['mimeType'],
                'description' => $file['description'],
                'permissions' => isset($permissionsByEntity[(string)$fId]) ? array_unique($permissionsByEntity[(string)$fId]) : []
            ];
            $node[] = $item;
        }
    }

    // Accesos Directos
    if (isset($shortcutsByFolder[$parentId])) {
        foreach ($shortcutsByFolder[$parentId] as $shortcut) {
            $item = [
                'type' => 'shortcut',
                'target_file_id' => $shortcut['toFileEntryId'],
                'target_title' => $shortcut['targetTitle'],
                'extension' => $shortcut['extension']
            ];
            $node[] = $item;
        }
    }
    
    return $node;
}

// ==========================================
// EJECUCIÓN
// ==========================================
try {
    echo "Conectando a BD...\n";
    $dsn = "mysql:host=$dbHost;dbname=$dbName;port=$dbPort;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // 1. RECOPILAR DATOS DE ESTRUCTURA (COPIADO DE INDEX.PHP)
    echo "Recopilando estructura de archivos...\n";
    
    // Carpetas
    $foldersByParent = [];
    $sqlAllFolders = "SELECT folderId, parentFolderId, name, description FROM DLFolder WHERE groupId = $targetGroupId AND status = 0 AND hidden_ = 0 ORDER BY name ASC";
    try {
        $stmt = $pdo->query($sqlAllFolders);
    } catch (Exception $e) {
        // Fallback simple
        $stmt = $pdo->query("SELECT folderId, parentFolderId, name, description FROM DLFolder WHERE groupId = $targetGroupId AND status = 0 ORDER BY name ASC");
    }
    while ($row = $stmt->fetch()) {
        $foldersByParent[$row['parentFolderId']][] = $row;
    }

    // Archivos
    $filesByFolder = [];
    $sqlAllFiles = "SELECT fe.fileEntryId, fe.folderId, fe.title, fe.extension, fe.description, fv.size_ as size_, fv.version, fv.mimeType 
                    FROM DLFileEntry fe 
                    JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId 
                    WHERE fe.groupId = $targetGroupId AND fv.status = 0
                    GROUP BY fe.fileEntryId
                    ORDER BY fe.title ASC";
    try {
        $stmt = $pdo->query($sqlAllFiles);
        while ($row = $stmt->fetch()) {
            $filesByFolder[$row['folderId']][] = $row;
        }
    } catch (Exception $e) {
        // Fallback size column
        $sqlAllFilesRetry = str_replace("fv.size_", "fv.size", $sqlAllFiles);
        try {
            $stmt = $pdo->query($sqlAllFilesRetry);
            while ($row = $stmt->fetch()) {
                $filesByFolder[$row['folderId']][] = $row;
            }
        } catch (Exception $e2) {}
    }

    // Shortcuts
    $shortcutsByFolder = [];
    $sqlShortcuts = "SELECT fs.folderId, fs.toFileEntryId, fe.title AS targetTitle, fe.extension, fe.description
                     FROM DLFileShortcut fs
                     LEFT JOIN DLFileEntry fe ON fs.toFileEntryId = fe.fileEntryId
                     WHERE fs.groupId = $targetGroupId AND fs.status = 0";
    try {
        $stmt = $pdo->query($sqlShortcuts);
        while ($row = $stmt->fetch()) {
            $shortcutsByFolder[$row['folderId']][] = $row;
        }
    } catch (Exception $e) {}

    // Permisos
    $permissionsByEntity = [];
    $sqlPerms = "SELECT rp.primKey, r.name as roleName
                 FROM ResourcePermission rp
                 JOIN Role_ r ON rp.roleId = r.roleId
                 WHERE rp.groupId = $targetGroupId 
                 AND rp.name IN ('com.liferay.portlet.documentlibrary.model.DLFileEntry', 'com.liferay.portlet.documentlibrary.model.DLFolder')";
    try {
        $stmt = $pdo->query($sqlPerms);
        while ($row = $stmt->fetch()) {
            $permissionsByEntity[$row['primKey']][] = $row['roleName'];
        }
    } catch (Exception $e) {}

    // Construir Árbol
    $structureData = buildTree(0, $foldersByParent, $filesByFolder, $shortcutsByFolder, $permissionsByEntity);

    // 2. RECOPILAR DATOS DE USUARIOS (AUDITORÍA)
    echo "Recopilando auditoría de usuarios...\n";
    $usersData = [];
    
    // Usuarios del Grupo
    $sqlUsers = "SELECT DISTINCT u.userId, u.screenName, u.firstName, u.lastName, u.emailAddress 
                 FROM User_ u 
                 JOIN Users_Groups ug ON u.userId = ug.userId 
                 WHERE ug.groupId = $targetGroupId AND u.status = 0
                 ORDER BY u.screenName ASC";
    $stmtUsers = $pdo->query($sqlUsers);
    $users = $stmtUsers->fetchAll();

    // Mapa de Roles a Carpetas
    $roleFolderMap = [];
    $sqlRolePerms = "SELECT rp.roleId, f.name as folderName, f.folderId 
                     FROM ResourcePermission rp
                     JOIN DLFolder f ON rp.primKey = f.folderId
                     WHERE rp.groupId = $targetGroupId 
                     AND rp.name = 'com.liferay.portlet.documentlibrary.model.DLFolder'";
    try {
        $stmtRP = $pdo->query($sqlRolePerms);
        while ($r = $stmtRP->fetch()) {
            $roleFolderMap[$r['roleId']][] = ['id' => $r['folderId'], 'name' => $r['folderName']];
        }
    } catch (Exception $e) {}

    foreach ($users as $user) {
        $uid = $user['userId'];
        $userObj = [
            'userId' => $uid,
            'screenName' => $user['screenName'],
            'fullName' => $user['firstName'] . ' ' . $user['lastName'],
            'email' => $user['emailAddress'],
            'roles' => [],
            'accessible_folders_explicit' => []
        ];

        // Roles Globales
        $sqlGlobalRoles = "SELECT r.roleId, r.name FROM Role_ r JOIN Users_Roles ur ON r.roleId = ur.roleId WHERE ur.userId = $uid";
        $stmtGR = $pdo->query($sqlGlobalRoles);
        while ($r = $stmtGR->fetch()) {
            $userObj['roles'][] = ['type' => 'global', 'name' => $r['name'], 'id' => $r['roleId']];
            if (isset($roleFolderMap[$r['roleId']])) {
                foreach ($roleFolderMap[$r['roleId']] as $f) {
                    $userObj['accessible_folders_explicit'][] = $f['name'];
                }
            }
        }

        // Roles Sitio
        $sqlSiteRoles = "SELECT r.roleId, r.name FROM Role_ r JOIN UserGroupRole ugr ON r.roleId = ugr.roleId WHERE ugr.userId = $uid AND ugr.groupId = $targetGroupId";
        $stmtSR = $pdo->query($sqlSiteRoles);
        while ($r = $stmtSR->fetch()) {
            $userObj['roles'][] = ['type' => 'site', 'name' => $r['name'], 'id' => $r['roleId']];
            if (isset($roleFolderMap[$r['roleId']])) {
                foreach ($roleFolderMap[$r['roleId']] as $f) {
                    $userObj['accessible_folders_explicit'][] = $f['name'];
                }
            }
        }
        
        $userObj['accessible_folders_explicit'] = array_unique($userObj['accessible_folders_explicit']);
        $usersData[] = $userObj;
    }

    // 3. GUARDAR JSON
    $exportData = [
        'metadata' => [
            'siteId' => $targetGroupId,
            'generated_at' => date('Y-m-d H:i:s'),
            'description' => 'Exportación completa de estructura de archivos y auditoría de usuarios.'
        ],
        'file_structure' => $structureData,
        'users_audit' => $usersData
    ];

    $jsonFile = 'liferay_migration_data.json';
    file_put_contents($jsonFile, json_encode($exportData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    echo "Archivo JSON generado: $jsonFile\n";

    // 4. GUARDAR README
    $readmeContent = "GUÍA DE MIGRACIÓN - DATOS EXPORTADOS\n";
    $readmeContent .= "====================================\n\n";
    $readmeContent .= "Este paquete contiene la información extraída del portal Liferay para el sitio ID: $targetGroupId\n";
    $readmeContent .= "Fecha de generación: " . date('Y-m-d H:i:s') . "\n\n";
    $readmeContent .= "ARCHIVOS INCLUIDOS:\n";
    $readmeContent .= "1. liferay_migration_data.json\n";
    $readmeContent .= "   - Contiene TODA la información estructurada en formato legible por máquina.\n";
    $readmeContent .= "   - Estructura:\n";
    $readmeContent .= "     * metadata: Información general.\n";
    $readmeContent .= "     * file_structure: Árbol recursivo de carpetas y archivos.\n";
    $readmeContent .= "       - Cada nodo tiene: id, name, type (folder/file), permissions (roles con acceso explícito).\n";
    $readmeContent .= "     * users_audit: Lista de usuarios activos con sus roles y carpetas a las que tienen acceso explícito.\n\n";
    $readmeContent .= "NOTAS IMPORTANTES:\n";
    $readmeContent .= "- SOLO se incluyen elementos con status=0 (Aprobados/Publicados).\n";
    $readmeContent .= "- SOLO se incluyen carpetas visibles (hidden_=0).\n";
    $readmeContent .= "- Los permisos mostrados son aquellos asignados explícitamente en la tabla ResourcePermission.\n";
    $readmeContent .= "- Los roles 'RC' han sido incluidos en la auditoría.\n";

    $readmeFile = 'README_MIGRATION.txt';
    file_put_contents($readmeFile, $readmeContent);
    echo "Archivo README generado: $readmeFile\n";

    echo "Proceso completado exitosamente.\n";

} catch (Exception $e) {
    echo "ERROR CRÍTICO: " . $e->getMessage() . "\n";
}
?>