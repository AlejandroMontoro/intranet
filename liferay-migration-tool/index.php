<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Documentos Liferay</title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background-color: #f4f4f9; color: #333; margin: 0; padding: 20px; }
        .container { max-width: 1200px; margin: 0 auto; background: white; padding: 20px; border-radius: 8px; box-shadow: 0 2px 5px rgba(0,0,0,0.1); }
        h1 { color: #0b5fff; border-bottom: 2px solid #eee; padding-bottom: 10px; }
        
        /* Tree Styles */
        ul.tree, ul.tree ul { list-style-type: none; margin: 0; padding: 0; }
        ul.tree ul { margin-left: 20px; border-left: 1px solid #ddd; }
        ul.tree li { margin: 5px 0; padding-left: 10px; position: relative; }
        
        .item-content { display: flex; align-items: center; padding: 4px 8px; border-radius: 4px; transition: background 0.2s; cursor: default; }
        .item-content:hover { background-color: #f0f7ff; }
        
        .icon { margin-right: 8px; width: 16px; text-align: center; }
        .folder-icon { color: #f7b925; }
        .file-icon { color: #666; }
        .site-icon { color: #0b5fff; }
        
        .caret { cursor: pointer; user-select: none; margin-right: 5px; color: #999; font-weight: bold; display: inline-block; width: 10px; }
        .caret::before { content: "\25B6"; font-size: 10px; }
        .caret-down::before { content: "\25BC"; }
        
        /* Modificado: Mostrar siempre por defecto para evitar problemas de JS */
        .nested { display: block; margin-left: 20px; }
        .collapsed { display: none; }
        
        .meta { font-size: 0.8em; color: #888; margin-left: 10px; }
        
        .error { color: red; background: #ffe6e6; padding: 10px; border-radius: 4px; }
        .config-box { background: #eef; padding: 15px; border-radius: 5px; margin-bottom: 20px; border: 1px solid #ccd; }
    </style>
</head>
<body>

<div class="container">
    <h1>Documentos Liferay</h1>

    <?php
    // ==========================================
    // CONFIGURACIÓN
    // ==========================================
    require 'config.php';
    $dbPort = isset($dbPort) ? $dbPort : '3306';
    
    // ==========================================
    // LÓGICA
    // ==========================================
    
    // ID DEL SITIO ESPECÍFICO
    $targetGroupId = isset($defaultGroupId) ? $defaultGroupId : 451292;
    // Capturamos el groupId desde la URL si viene
    if (isset($_GET['groupId'])) {
        $targetGroupId = (int)$_GET['groupId'];
    }

    $currentView = isset($_GET['view']) ? $_GET['view'] : 'tree';

    try {
        $dsn = "mysql:host=$dbHost;dbname=$dbName;port=$dbPort;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        $pdo = new PDO($dsn, $dbUser, $dbPass, $options);

        // Barra de Navegación Simple
        echo "<div style='margin-bottom:20px;'>";
        echo "<a href='?view=tree&groupId=$targetGroupId' style='margin-right:15px; text-decoration:none; font-weight:bold; " . ($currentView == 'tree' ? 'color:#333; border-bottom:2px solid #0b5fff;' : 'color:#0b5fff;') . "'>📂 Explorador de Documentos</a>";
        echo "<a href='?view=users&groupId=$targetGroupId' style='text-decoration:none; font-weight:bold; " . ($currentView == 'users' ? 'color:#333; border-bottom:2px solid #0b5fff;' : 'color:#0b5fff;') . "'>👥 Auditoría de Usuarios</a>";
        echo "</div>";

        // DESCARGAS
        if (file_exists('liferay_migration_data.json')) {
            echo "<div style='background:#fff3cd; padding:10px; margin-bottom:20px; border:1px solid #ffeeba; border-radius:4px;'>";
            echo "<strong>⬇️ Descargas Disponibles:</strong> ";
            echo "<a href='liferay_migration_data.json' download style='margin-right:15px; color:#856404; text-decoration:none;'>📄 Datos de Migración (JSON)</a>";
            echo "<a href='README_MIGRATION.txt' download style='color:#856404; text-decoration:none;'>ℹ️ Guía de Migración (TXT)</a>";
            echo "</div>";
        }

        if ($currentView == 'users') {
             renderUsersReport($pdo, $targetGroupId);
        } elseif ($currentView == 'files_by_ext') {
             $ext = isset($_GET['ext']) ? $_GET['ext'] : '';
             renderFilesByExtension($pdo, $targetGroupId, $ext);
        } else {
            // ==========================================
            // 0. ESTADÍSTICAS DE MIGRACIÓN
            // ==========================================
            $totalSize = 0;
        $totalFiles = 0;
        $totalFolders = 0;
        
        // Contar carpetas
        $sqlCountFolders = "SELECT count(*) as total FROM DLFolder WHERE groupId = $targetGroupId AND status = 0 AND hidden_ = 0";
        $stmtCountF = $pdo->query($sqlCountFolders);
        $totalFolders = $stmtCountF->fetchColumn();

        // Contar archivos y peso total (solo última versión aprobada)
        $sqlStats = "SELECT count(fe.fileEntryId) as totalFiles, sum(fv.size_) as totalSize 
                     FROM DLFileEntry fe 
                     JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId 
                     WHERE fe.groupId = $targetGroupId AND fv.status = 0";
        
        try {
            $stmtStats = $pdo->query($sqlStats);
            $stats = $stmtStats->fetch();
            $totalFiles = $stats['totalFiles'];
            $totalSize = $stats['totalSize'];
        } catch (Exception $e) {
            // Fallback por si size_ falla
            $totalSize = 0; 
            $totalFiles = 0;
        }

        // F) Estadísticas por Tipo de Archivo (Extensiones)
        $extensionStats = [];
        $sqlExtStats = "SELECT fe.extension, count(*) as total 
                        FROM DLFileEntry fe 
                        JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId 
                        WHERE fe.groupId = $targetGroupId AND fv.status = 0 
                        GROUP BY fe.extension 
                        ORDER BY total DESC";
        try {
            $stmtExt = $pdo->query($sqlExtStats);
            $extensionStats = $stmtExt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            // Ignore errors or empty table
        }
        
        // A) Obtener información del Grupo (Movido antes del resumen para mostrar nombre)
        $sqlGroups = "SELECT groupId, name, friendlyURL FROM Group_ WHERE groupId = $targetGroupId";
        $stmtGroups = $pdo->query($sqlGroups);
        $group = $stmtGroups->fetch();
        
        echo "<div class='config-box' style='background:#e3f2fd; border-color:#90caf9;'>";
        echo "<h3 style='margin-top:0;'>📊 Resumen para Migración</h3>";
        if ($group) {
            echo "<p><strong>Sitio:</strong> " . htmlspecialchars($group['name']) . " (" . htmlspecialchars($group['friendlyURL']) . ")</p>";
        }
        echo "<p><strong>Sitio ID:</strong> $targetGroupId</p>";
        echo "<p><strong>Total Carpetas:</strong> " . number_format($totalFolders) . "</p>";
        echo "<p><strong>Total Archivos:</strong> " . number_format($totalFiles) . "</p>";
        echo "<p><strong>Peso Total Estimado:</strong> " . formatBytes($totalSize) . "</p>";

        // NEW CODE: Display Extension Stats
        if (!empty($extensionStats)) {
            echo "<div style='margin-top:10px; border-top:1px dashed #ccc; padding-top:10px;'>";
            echo "<strong>Desglose por Tipo de Archivo:</strong><br>";
            echo "<div style='display:flex; flex-wrap:wrap; gap:8px; margin-top:5px;'>";
            foreach ($extensionStats as $stat) {
                $rawExt = $stat['extension'];
                $ext = strtoupper($rawExt);
                if (empty($ext)) $ext = "SIN EXTENSIÓN";
                $count = number_format($stat['total']);
                
                // Colorize common types
                $bg = "#fff";
                if (in_array($ext, ['PDF'])) $bg = "#ffebee";
                if (in_array($ext, ['JPG','PNG','JPEG'])) $bg = "#e8f5e9";
                if (in_array($ext, ['DOC','DOCX','XLS','XLSX'])) $bg = "#e3f2fd";

                echo "<a href='?view=files_by_ext&groupId=$targetGroupId&ext=" . urlencode($rawExt) . "' style='text-decoration:none;'>";
                echo "<span style='background:$bg; border:1px solid #ddd; padding:3px 8px; border-radius:12px; font-size:0.85em; color:#444; margin-right:4px; cursor:pointer;'>";
                echo "<strong>$ext</strong>: $count";
                echo "</span>";
                echo "</a>";
            }
            echo "</div>";
            echo "</div>";
        }

        echo "<p style='font-size:0.9em; color:#666;'>* Calculado sobre versiones actuales aprobadas (excluye papelera y versiones históricas).</p>";
        echo "</div>";

        echo "<ul class='tree'>";
        
        // 1. Obtener datos masivos (Batch Fetching) para evitar timeout
        // Esto reduce miles de consultas SQL a solo 3 consultas principales.
        
        if ($group) {
            
            // B) Obtener TODAS las carpetas del grupo
            // FILTRO: Solo carpetas Aprobadas (status=0) y No Ocultas (hidden_=0)
            $foldersByParent = [];
            try {
                // Intento con filtros de visibilidad estándar de Liferay
                $sqlAllFolders = "SELECT folderId, parentFolderId, name, description FROM DLFolder WHERE groupId = $targetGroupId AND status = 0 AND hidden_ = 0 ORDER BY name ASC";
                $stmtAllFolders = $pdo->query($sqlAllFolders);
            } catch (Exception $e) {
                // Fallback: Si falla (ej. columnas no existen en versiones viejas), intentamos solo status
                try {
                    $sqlAllFolders = "SELECT folderId, parentFolderId, name, description FROM DLFolder WHERE groupId = $targetGroupId AND status = 0 ORDER BY name ASC";
                    $stmtAllFolders = $pdo->query($sqlAllFolders);
                } catch (Exception $e2) {
                     // Último recurso: Sin filtros (mostrará todo, incluyendo Trash)
                     $sqlAllFolders = "SELECT folderId, parentFolderId, name, description FROM DLFolder WHERE groupId = $targetGroupId ORDER BY name ASC";
                     $stmtAllFolders = $pdo->query($sqlAllFolders);
                }
            }
            
            while ($row = $stmtAllFolders->fetch(PDO::FETCH_ASSOC)) {
                $foldersByParent[$row['parentFolderId']][] = $row;
            }

            // C) Obtener TODOS los archivos del grupo
            // FILTRO: Solo archivos con Versión Aprobada (status=0)
            $filesByFolder = [];
            
            // Agregamos fv.mimeType y fe.description para detectar videos/enlaces
            $sqlAllFiles = "SELECT fe.fileEntryId, fe.folderId, fe.title, fe.extension, fe.description, fv.size_ as size_, fv.version, fv.mimeType 
                              FROM DLFileEntry fe 
                              JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId 
                              WHERE fe.groupId = $targetGroupId AND fv.status = 0
                              GROUP BY fe.fileEntryId
                              ORDER BY fe.title ASC";
            
            try {
                $stmtAllFiles = $pdo->query($sqlAllFiles);
                while ($row = $stmtAllFiles->fetch(PDO::FETCH_ASSOC)) {
                    $filesByFolder[$row['folderId']][] = $row;
                }
            } catch (Exception $e) {
                // Si falla, intentamos con columna 'size' alternativa
                 try {
                    $sqlAllFilesRetry = "SELECT fe.fileEntryId, fe.folderId, fe.title, fe.extension, fe.description, fv.size as size_, fv.version, fv.mimeType 
                                      FROM DLFileEntry fe 
                                      JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId 
                                      WHERE fe.groupId = $targetGroupId AND fv.status = 0
                                      GROUP BY fe.fileEntryId
                                      ORDER BY fe.title ASC";
                    $stmtAllFiles = $pdo->query($sqlAllFilesRetry);
                    while ($row = $stmtAllFiles->fetch(PDO::FETCH_ASSOC)) {
                        $filesByFolder[$row['folderId']][] = $row;
                    }
                 } catch (Exception $e2) {
                     echo "<div class='error'>Error filtrando archivos aprobados: " . $e2->getMessage() . "</div>";
                 }
            }

            // D) Obtener Accesos Directos (Shortcuts)
            // DLFileShortcut: Apuntan a otros archivos dentro del mismo u otros sitios.
            $shortcutsByFolder = [];
            try {
                // Hacemos JOIN con DLFileEntry para saber el nombre del archivo destino
                // Nota: Usamos LEFT JOIN por si el archivo destino fue borrado pero el shortcut quedó huérfano
                $sqlShortcuts = "SELECT fs.folderId, fs.toFileEntryId, fe.title AS targetTitle, fe.extension, fe.description
                                 FROM DLFileShortcut fs
                                 LEFT JOIN DLFileEntry fe ON fs.toFileEntryId = fe.fileEntryId
                                 WHERE fs.groupId = $targetGroupId AND fs.status = 0";
                
                $stmtShortcuts = $pdo->query($sqlShortcuts);
                while ($row = $stmtShortcuts->fetch(PDO::FETCH_ASSOC)) {
                    $shortcutsByFolder[$row['folderId']][] = $row;
                }
            } catch (Exception $e) {
                 // Si falla la tabla DLFileShortcut (muy raro), lo ignoramos silenciosamente o mostramos error debug
                 // echo "<!-- Error shortcuts: " . $e->getMessage() . " -->";
            }

            // E) Obtener Permisos/Roles (ResourcePermission)
            // Esto es complejo. Mapeamos primKey -> lista de Roles con VIEW
            // DLFileEntry model: com.liferay.portlet.documentlibrary.model.DLFileEntry
            // DLFolder model: com.liferay.portlet.documentlibrary.model.DLFolder
            
            $permissionsByEntity = []; // 'folderId' => [Role1, Role2], 'fileId' => ...
            
            // Consultamos Roles asociados
            // actionIds >= 1 suele implicar VIEW (Bit 1). 
            // Para simplificar, traemos todos los roles asignados explícitamente.
            $sqlPerms = "SELECT rp.primKey, r.name as roleName, rp.name as modelName
                         FROM ResourcePermission rp
                         JOIN Role_ r ON rp.roleId = r.roleId
                         WHERE rp.groupId = $targetGroupId 
                         AND rp.name IN ('com.liferay.portlet.documentlibrary.model.DLFileEntry', 'com.liferay.portlet.documentlibrary.model.DLFolder')";
            
            try {
                $stmtPerms = $pdo->query($sqlPerms);
                while ($row = $stmtPerms->fetch(PDO::FETCH_ASSOC)) {
                    $key = $row['primKey']; // Es string en BD
                    $role = $row['roleName'];
                    // Filtramos roles comunes que meten ruido si se desea
                    // if ($role == 'Owner') continue; 
                    
                    // Traducimos nombres comunes
                    if ($role == 'Guest') $role = 'Guest (Público)';
                    if ($role == 'Site Member') $role = 'Miembros del Sitio';
                    
                    $permissionsByEntity[$key][] = $role;
                }
            } catch (Exception $e) {
                // Si falla permissions, continuamos
            }

            // Renderizar árbol en memoria
            renderGroupNode($group, $foldersByParent, $filesByFolder, $shortcutsByFolder, $permissionsByEntity);
            
        } else {
            echo "<li class='error'>No se encontró el Sitio con ID <strong>$targetGroupId</strong>.</li>";
        }
        
        echo "</ul>";
        } // End if (currentView == users) else { ...

        // ==========================================
        // SECCIÓN: EXPLORADOR DE OTROS SITIOS (SUCURSALES)
        // ==========================================
        echo "<div style='margin-top: 40px; border-top: 2px solid #eee; padding-top: 20px;'>";
        echo "<h3>🌐 Otros Sitios / Sucursales Detectados</h3>";
        echo "<p style='color:#666; font-size:0.9em;'>Listado de otros Grupos encontrados en el sistema (posibles sucursales o áreas). Haz clic para explorar.</p>";
        
        // Consultamos otros grupos
        $sqlOtherGroups = "SELECT groupId, name, friendlyURL, type_ FROM Group_ WHERE active_ = 1 ORDER BY friendlyURL ASC LIMIT 100";
        try {
            $stmtOther = $pdo->query($sqlOtherGroups);
            echo "<div style='max-height: 300px; overflow-y: auto; background: #fafafa; border: 1px solid #ddd; padding: 10px;'>";
            echo "<table style='width:100%; border-collapse: collapse; font-size: 0.9em;'>";
            echo "<tr style='text-align:left; background:#eee;'><th style='padding:5px;'>ID</th><th style='padding:5px;'>Nombre</th><th style='padding:5px;'>URL Amigable</th><th style='padding:5px;'>Acción</th></tr>";
            
            while ($row = $stmtOther->fetch(PDO::FETCH_ASSOC)) {
                $gId = $row['groupId'];
                $gName = cleanName($row['name']);
                if (empty($gName)) $gName = "(Sin nombre)";
                $fUrl = $row['friendlyURL'];
                
                // Resaltar fila si es el sitio actual
                $style = ($gId == $targetGroupId) ? "background-color: #e3f2fd; font-weight:bold;" : "border-bottom: 1px solid #eee;";
                
                echo "<tr style='$style'>";
                echo "<td style='padding:5px;'>$gId</td>";
                echo "<td style='padding:5px;'>$gName</td>";
                echo "<td style='padding:5px;'><code>$fUrl</code></td>";
                echo "<td style='padding:5px;'><a href='?groupId=$gId' style='text-decoration:none; color:#0b5fff;'>Ver Archivos ➜</a></td>";
                echo "</tr>";
            }
            echo "</table>";
            echo "</div>";
        } catch (Exception $e) {
            echo "<p style='color:red;'>No se pudieron listar otros sitios (Error: " . $e->getMessage() . ")</p>";
        }
        echo "</div>";

    } catch (\PDOException $e) {
        echo "<div class='error'><strong>Error de conexión:</strong> " . $e->getMessage() . "<br>";
        echo "Por favor, edita el archivo <code>index.php</code> y verifica tus credenciales de base de datos.</div>";
        echo "<div class='config-box'>";
        echo "<strong>Configuración actual:</strong><br>";
        echo "Host: $dbHost<br>BD: $dbName<br>User: $dbUser<br>Pass: ******";
        echo "</div>";
    }

    // ==========================================
    // FUNCIONES
    // ==========================================

    function renderGroupNode($group, &$foldersByParent, &$filesByFolder, &$shortcutsByFolder, &$permissionsByEntity) {
        $groupId = $group['groupId'];
        $groupName = cleanName($group['name']);
        if (empty($groupName)) $groupName = "Site " . $groupId;
        $url = isset($group['friendlyURL']) ? $group['friendlyURL'] : '';
        
        echo "<li>";
        echo "<span class='caret'></span>";
        echo "<span class='item-content'><span class='icon site-icon'>🌐</span> <strong>$groupName</strong> <span class='meta'>($url) [ID: $groupId]</span></span>";
        echo "<ul class='nested'>";
        // Renderizar desde la raíz (parentFolderId = 0)
        renderFolders(0, $foldersByParent, $filesByFolder, $shortcutsByFolder, $permissionsByEntity);
        echo "</ul>";
        echo "</li>";
    }

    function renderFolders($parentFolderId, &$foldersByParent, &$filesByFolder, &$shortcutsByFolder, &$permissionsByEntity, $level = 0) {
        
        $folders = isset($foldersByParent[$parentFolderId]) ? $foldersByParent[$parentFolderId] : [];
        $files = isset($filesByFolder[$parentFolderId]) ? $filesByFolder[$parentFolderId] : [];
        $shortcuts = isset($shortcutsByFolder[$parentFolderId]) ? $shortcutsByFolder[$parentFolderId] : [];

        if (empty($folders) && empty($files) && empty($shortcuts)) {
            echo "<li><span class='item-content meta' style='font-style:italic;'>Carpeta vacía</span></li>";
            return;
        }

        // Render Carpetas
        foreach ($folders as $folder) {
            $fName = $folder['name'];
            $fId = $folder['folderId'];
            
            // Permisos
            $perms = isset($permissionsByEntity[(string)$fId]) ? $permissionsByEntity[(string)$fId] : [];
            $permStr = "";
            if (!empty($perms)) {
                $uniquePerms = array_unique($perms);
                $permStr = "<span style='font-size:0.8em; color:#e67e22; margin-left:5px;' title='Roles con permisos explícitos'>🔒 [" . implode(", ", $uniquePerms) . "]</span>";
            }
            
            // Highlight Root Level Items
            $rootStyle = "";
            $rootBadge = "";
            if ($level === 0) {
                $rootStyle = "border-left: 3px solid #0b5fff; background-color: #f8fbff;";
                $rootBadge = "<span style='background:#0b5fff; color:white; font-size:0.7em; padding:1px 4px; border-radius:3px; margin-left:5px; vertical-align:middle;'>RAÍZ</span>";
            }

            echo "<li>";
            echo "<span class='caret'></span>";
            echo "<span class='item-content' style='$rootStyle'><span class='icon folder-icon'>📁</span> $fName $rootBadge $permStr</span>";
            echo "<ul class='nested'>";
            renderFolders($fId, $foldersByParent, $filesByFolder, $shortcutsByFolder, $permissionsByEntity, $level + 1);
            echo "</ul>";
            echo "</li>";
        }

        // Render Archivos
        foreach ($files as $file) {
            $fId = $file['fileEntryId'];
            $title = $file['title'];
            $ext = $file['extension'];
            $sizeVal = isset($file['size_']) ? $file['size_'] : 0;
            $size = formatBytes($sizeVal);
            $ver = isset($file['version']) ? $file['version'] : '1.0';
            $mime = isset($file['mimeType']) ? strtolower($file['mimeType']) : '';
            $desc = isset($file['description']) ? $file['description'] : '';
            
            // Permisos
            $perms = isset($permissionsByEntity[(string)$fId]) ? $permissionsByEntity[(string)$fId] : [];
            $permStr = "";
            if (!empty($perms)) {
                $uniquePerms = array_unique($perms);
                $permStr = "<span style='font-size:0.8em; color:#e67e22; margin-left:5px;' title='Roles con permisos explícitos'>🔒 [" . implode(", ", $uniquePerms) . "]</span>";
            }
            
            // Highlight Root Level Files
            $rootStyle = "";
            $rootBadge = "";
            if ($level === 0) {
                $rootStyle = "border-left: 3px solid #666; background-color: #f8fbff;";
                $rootBadge = "<span style='background:#666; color:white; font-size:0.7em; padding:1px 4px; border-radius:3px; margin-left:5px; vertical-align:middle;'>RAÍZ</span>";
            }
            
            // Icono simple basado en extensión y mimeType
            $icon = "📄";
            $extraInfo = "";

            if (in_array(strtolower($ext), ['jpg','png','gif','jpeg','bmp','webp'])) $icon = "🖼️";
            if (in_array(strtolower($ext), ['pdf'])) $icon = "📕";
            if (in_array(strtolower($ext), ['doc','docx'])) $icon = "📘";
            if (in_array(strtolower($ext), ['xls','xlsx'])) $icon = "📊";
            if (in_array(strtolower($ext), ['ppt','pptx'])) $icon = "📙";
            if (in_array(strtolower($ext), ['zip','rar','7z'])) $icon = "📦";
            
            // Detección de Video o Enlace Youtube
            $isVideo = false;
            if (strpos($mime, 'video') !== false || in_array(strtolower($ext), ['mp4','avi','mov','wmv'])) {
                $icon = "🎥";
                $isVideo = true;
            }
            
            // Detección de enlace (URL file o descripción con link)
            // Ampliado para .webloc, .desktop
            if (in_array(strtolower($ext), ['url','webloc','desktop']) || strpos($mime, 'url') !== false || strpos(strtolower($title), 'youtube') !== false) {
                 $icon = "🔗";
                 // Si es un video de youtube detectado por título
                 if (strpos(strtolower($title), 'youtube') !== false) {
                     $icon = "📺"; // Icono de TV/Youtube
                     $extraInfo = " <span style='color:#c4302b; font-size:0.9em;'>(Enlace YouTube)</span>";
                 } else {
                     $extraInfo = " <span style='color:#666; font-size:0.9em;'>(Enlace Externo)</span>";
                 }
            }

            echo "<li>";
            echo "<span class='item-content' style='$rootStyle'><span class='icon file-icon'>$icon</span> $title $rootBadge <span class='meta'>.$ext | $size | v$ver $extraInfo $permStr</span></span>";
            echo "</li>";
        }
        
        // Render Accesos Directos (Shortcuts)
        foreach ($shortcuts as $sc) {
            $targetTitle = !empty($sc['targetTitle']) ? $sc['targetTitle'] : "Documento desconocido (ID: " . $sc['toFileEntryId'] . ")";
            $ext = isset($sc['extension']) ? $sc['extension'] : '?';
            
            // Highlight Root Level Shortcuts
            $rootStyle = "";
            $rootBadge = "";
            if ($level === 0) {
                $rootStyle = "border-left: 3px solid #0088cc; background-color: #f8fbff;";
                $rootBadge = "<span style='background:#0088cc; color:white; font-size:0.7em; padding:1px 4px; border-radius:3px; margin-left:5px; vertical-align:middle;'>RAÍZ</span>";
            }
            
            echo "<li>";
            echo "<span class='item-content' style='opacity:0.8; $rootStyle'><span class='icon file-icon'>↪️</span> $targetTitle $rootBadge <span class='meta'>.$ext <span style='color:#0088cc;'>(Acceso Directo Liferay)</span></span></span>";
            echo "</li>";
        }
    }

    function cleanName($name) {
        if (strpos($name, '<?xml') !== false) {
            try {
                $xml = simplexml_load_string($name);
                if ($xml && isset($xml->Name)) {
                    return (string)$xml->Name;
                }
            } catch (Exception $e) {}
        }
        return $name;
    }
    
    function formatBytes($bytes, $precision = 2) { 
        if ($bytes <= 0) return '0 B';
        $units = array('B', 'KB', 'MB', 'GB', 'TB'); 
        $bytes = max($bytes, 0); 
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024)); 
        $pow = min($pow, count($units) - 1); 
        $bytes /= pow(1024, $pow); 
        return round($bytes, $precision) . ' ' . $units[$pow]; 
    }

    function renderUsersReport($pdo, $targetGroupId) {
        echo "<div class='config-box' style='background:#f0f7ff; border-color:#0b5fff;'>";
        echo "<h3>👥 Auditoría de Usuarios y Accesos</h3>";
        
        // NEW: Search for RC roles
        $rcRoles = [];
        try {
            $stmtRC = $pdo->query("SELECT name FROM Role_ WHERE name LIKE '%RC%' ORDER BY name ASC");
            $rcRoles = $stmtRC->fetchAll(PDO::FETCH_COLUMN);
        } catch (Exception $e) {}
        
        echo "<div style='background:white; padding:10px; margin-bottom:15px; border:1px solid #ddd; border-left:4px solid #e67e22;'>";
        echo "<strong>🔍 Roles detectados con 'RC':</strong> " . count($rcRoles);
        if (!empty($rcRoles)) {
            echo "<br><span style='font-size:0.85em; color:#666;'>" . implode(", ", $rcRoles) . "</span>";
        }
        echo "</div>";

        echo "<p>Listado de usuarios activos con acceso al Sitio (Grupo ID: $targetGroupId) y sus roles asignados.</p>";
        
        // 1. Obtener Usuarios del Grupo (Directos en Users_Groups)
        // También incluimos usuarios con Roles de Sitio explícitos (UserGroupRole)
        $sqlUsers = "SELECT DISTINCT u.userId, u.screenName, u.firstName, u.lastName, u.emailAddress 
                     FROM User_ u 
                     JOIN Users_Groups ug ON u.userId = ug.userId 
                     WHERE ug.groupId = $targetGroupId AND u.status = 0
                     ORDER BY u.screenName ASC";
                     
        // Nota: Podríamos hacer UNION con UserGroupRole si fuera necesario, pero Users_Groups cubre la membresía estándar.
        
        try {
            $stmtUsers = $pdo->query($sqlUsers);
            $users = $stmtUsers->fetchAll();
            
            if (empty($users)) {
                echo "<p class='error'>No se encontraron usuarios activos asignados explícitamente a este grupo.</p>";
                return;
            }
            
            echo "<table style='width:100%; border-collapse: collapse; background:white; font-size:0.9em;'>";
            echo "<thead style='background:#0b5fff; color:white;'>";
            echo "<tr>";
            echo "<th style='padding:10px; text-align:left;'>Usuario</th>";
            echo "<th style='padding:10px; text-align:left;'>Roles Asignados</th>";
            echo "<th style='padding:10px; text-align:left;'>Carpetas con Permiso Explícito</th>";
            echo "</tr>";
            echo "</thead>";
            echo "<tbody>";
            
            // Pre-fetch de permisos de carpetas para no hacer N queries
            // Mapa: RoleId -> [FolderNames...]
            $roleFolderMap = [];
            $sqlRolePerms = "SELECT rp.roleId, f.name as folderName 
                             FROM ResourcePermission rp
                             JOIN DLFolder f ON rp.primKey = f.folderId
                             WHERE rp.groupId = $targetGroupId 
                             AND rp.name = 'com.liferay.portlet.documentlibrary.model.DLFolder'";
            try {
                $stmtRP = $pdo->query($sqlRolePerms);
                while ($r = $stmtRP->fetch()) {
                    $roleFolderMap[$r['roleId']][] = $r['folderName'];
                }
            } catch (Exception $e) {}

            foreach ($users as $user) {
                $uid = $user['userId'];
                $fullName = $user['firstName'] . ' ' . $user['lastName'];
                $screenName = $user['screenName'];
                
                // 2. Obtener Roles
                // Globales
                $roles = [];
                $folderAccess = [];
                
                // Roles Globales
                $sqlGlobalRoles = "SELECT r.roleId, r.name FROM Role_ r JOIN Users_Roles ur ON r.roleId = ur.roleId WHERE ur.userId = $uid";
                $stmtGR = $pdo->query($sqlGlobalRoles);
                while ($r = $stmtGR->fetch()) {
                    $roles[] = "<span style='background:#eee; padding:2px 6px; border-radius:4px; margin-right:4px;'>🌍 " . $r['name'] . "</span>";
                    
                    // Checar acceso a carpetas por este rol
                    if (isset($roleFolderMap[$r['roleId']])) {
                        $folderAccess = array_merge($folderAccess, $roleFolderMap[$r['roleId']]);
                    }
                }
                
                // Roles de Sitio (UserGroupRole)
                $sqlSiteRoles = "SELECT r.roleId, r.name FROM Role_ r JOIN UserGroupRole ugr ON r.roleId = ugr.roleId WHERE ugr.userId = $uid AND ugr.groupId = $targetGroupId";
                $stmtSR = $pdo->query($sqlSiteRoles);
                while ($r = $stmtSR->fetch()) {
                    $roles[] = "<span style='background:#e3f2fd; color:#0b5fff; padding:2px 6px; border-radius:4px; margin-right:4px; font-weight:bold;'>🏢 " . $r['name'] . "</span>";
                    
                    // Checar acceso a carpetas por este rol
                    if (isset($roleFolderMap[$r['roleId']])) {
                        $folderAccess = array_merge($folderAccess, $roleFolderMap[$r['roleId']]);
                    }
                }
                
                // Formatear carpetas
                $folderStr = "";
                if (!empty($folderAccess)) {
                    $folderAccess = array_unique($folderAccess);
                    $folderStr = "<ul style='margin:0; padding-left:15px; font-size:0.85em; color:#e67e22;'><li>" . implode("</li><li>", array_slice($folderAccess, 0, 10)) . "</li>";
                    if (count($folderAccess) > 10) $folderStr .= "<li>... y " . (count($folderAccess) - 10) . " más</li>";
                    $folderStr .= "</ul>";
                } else {
                    $folderStr = "<span style='color:#999; font-style:italic;'>Acceso estándar (sin restricciones explícitas detectadas)</span>";
                }

                echo "<tr style='border-bottom:1px solid #eee;'>";
                echo "<td style='padding:10px;'><strong>$screenName</strong><br><span style='color:#666; font-size:0.8em;'>$fullName</span></td>";
                echo "<td style='padding:10px;'>" . implode(" ", $roles) . "</td>";
                echo "<td style='padding:10px;'>$folderStr</td>";
                echo "</tr>";
            }
            
            echo "</tbody>";
            echo "</table>";
            
        } catch (Exception $e) {
            echo "<p class='error'>Error consultando usuarios: " . $e->getMessage() . "</p>";
        }
        echo "</div>";
    }

    function renderFilesByExtension($pdo, $targetGroupId, $ext) {
        $displayExt = strtoupper($ext);
        if (empty($displayExt)) $displayExt = "SIN EXTENSIÓN";
        
        echo "<div class='config-box' style='background:#f9fbe7; border-color:#c0ca33;'>";
        echo "<h3>📂 Archivos de tipo: <span style='background:#fff; padding:2px 8px; border-radius:4px;'>$displayExt</span></h3>";
        echo "<p><a href='?groupId=$targetGroupId' style='text-decoration:none; color:#0b5fff;'>⬅️ Volver al Árbol de Documentos</a></p>";
        
        // Query
        $sql = "SELECT fe.fileEntryId, fe.title, fe.extension, fv.size_ as size_, fv.version, dl.name as folderName, dl.folderId 
                FROM DLFileEntry fe
                JOIN DLFileVersion fv ON fe.fileEntryId = fv.fileEntryId
                JOIN DLFolder dl ON fe.folderId = dl.folderId
                WHERE fe.groupId = $targetGroupId 
                AND fv.status = 0 
                AND fe.extension = :ext
                ORDER BY fe.title ASC";
        
        try {
            $stmt = $pdo->prepare($sql);
            $stmt->execute(['ext' => $ext]);
            $files = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            echo "<p>Total encontrados: <strong>" . count($files) . "</strong></p>";
            
            if (empty($files)) {
                echo "<p>No se encontraron archivos.</p>";
            } else {
                echo "<table style='width:100%; border-collapse: collapse; background:white; font-size:0.9em; border:1px solid #ddd;'>";
                echo "<thead style='background:#f0f0f0;'><tr>";
                echo "<th style='padding:8px; text-align:left;'>Nombre Archivo</th>";
                echo "<th style='padding:8px; text-align:left;'>Ubicación (Carpeta)</th>";
                echo "<th style='padding:8px; text-align:left;'>Tamaño</th>";
                echo "<th style='padding:8px; text-align:left;'>Versión</th>";
                echo "</tr></thead><tbody>";
                
                foreach ($files as $file) {
                    $size = formatBytes($file['size_']);
                    echo "<tr style='border-bottom:1px solid #eee;'>";
                    echo "<td style='padding:8px;'>📄 " . htmlspecialchars($file['title']) . "</td>";
                    echo "<td style='padding:8px;'>📁 " . htmlspecialchars($file['folderName']) . "</td>";
                    echo "<td style='padding:8px;'>$size</td>";
                    echo "<td style='padding:8px;'>v" . $file['version'] . "</td>";
                    echo "</tr>";
                }
                echo "</tbody></table>";
            }
        } catch (Exception $e) {
            echo "<p class='error'>Error al buscar archivos: " . $e->getMessage() . "</p>";
        }
        echo "</div>";
    }
    ?>

</div>

<script>
        document.addEventListener('DOMContentLoaded', function() {
            var toggler = document.getElementsByClassName("caret");
            for (var i = 0; i < toggler.length; i++) {
                // Estado inicial: expandido (caret-down)
                toggler[i].classList.add("caret-down");
                
                toggler[i].addEventListener("click", function() {
                    // Alternar clase caret-down para rotar flecha
                    this.classList.toggle("caret-down");
                    
                    // Buscar el siguiente elemento hermano (la lista ul.nested)
                    // Nota: nextElementSibling salta nodos de texto vacíos, es más seguro
                    var nestedList = this.parentElement.querySelector(".nested");
                    
                    if (nestedList) {
                        nestedList.classList.toggle("collapsed");
                    }
                });
            }
        });
    </script>

</body>
</html>
