<?php
/**
 * Script de Limpieza Post-Migración
 * Organiza los archivos temporales de migración en una carpeta de archivo
 */

echo "<h2>Limpieza de Archivos de Migración</h2>";
echo "<p>Organizando archivos temporales de la migración activo → estatus</p>";

// Crear directorio de archivo si no existe
$archiveDir = __DIR__ . '/migration_archive';
if (!is_dir($archiveDir)) {
    if (mkdir($archiveDir, 0755, true)) {
        echo "<p style='color: green;'>✓ Directorio de archivo creado: migration_archive/</p>";
    } else {
        echo "<p style='color: red;'>✗ Error al crear directorio de archivo</p>";
        exit(1);
    }
} else {
    echo "<p style='color: blue;'>ℹ Directorio de archivo ya existe</p>";
}

// Lista de archivos temporales a archivar
$filesToArchive = [
    // Scripts de análisis
    'analizar_tablas_estatus.php',
    'analizar_estatus_tablas.php',
    'analyze_db.php',
    
    // Scripts de migración
    'migrar_permisos_estatus.php',
    'migrar_usuarios_estatus.php',
    'migrate_estatus.php',
    'migrate_estatus_codes.php',
    'eliminar_campo_activo.php',
    'eliminar_campos_activo_final.php',
    
    // Scripts de verificación y testing
    'verificacion_sistema_final.php',
    'check_roles_table.php',
    'test_roles_codes.php',
    'test_roles_final.php',
    'test_roles_system.php',
    'test_ajax_calls.php',
    'test_menus.php',
    'test_submenu.php',
    'create_test_submenus.php',
    
    // Este mismo script de limpieza
    'cleanup_migration_files.php'
];

$movedCount = 0;
$errorCount = 0;

echo "<h3>Archivando archivos temporales:</h3>";
echo "<ul>";

foreach ($filesToArchive as $file) {
    $sourcePath = __DIR__ . '/' . $file;
    $destPath = $archiveDir . '/' . $file;
    
    if (file_exists($sourcePath)) {
        if (rename($sourcePath, $destPath)) {
            echo "<li style='color: green;'>✓ Archivado: $file</li>";
            $movedCount++;
        } else {
            echo "<li style='color: red;'>✗ Error archivando: $file</li>";
            $errorCount++;
        }
    } else {
        echo "<li style='color: gray;'>- No encontrado: $file</li>";
    }
}

echo "</ul>";

// Crear archivo README en el directorio de archivo
$readmeContent = "# Archivos de Migración - activo → estatus

Este directorio contiene todos los archivos temporales utilizados durante la migración del campo `activo` al campo `estatus`.

## Fecha de Migración
1 de Octubre, 2025

## Archivos Incluidos

### Scripts de Análisis
- `analizar_tablas_estatus.php` - Análisis inicial de estructuras de tabla
- `analizar_estatus_tablas.php` - Análisis completo del sistema
- `analyze_db.php` - Análisis general de base de datos

### Scripts de Migración
- `migrar_permisos_estatus.php` - Migración de tabla permisos
- `migrar_usuarios_estatus.php` - Migración de tabla usuarios
- `migrate_estatus.php` - Script de migración general
- `migrate_estatus_codes.php` - Migración de códigos de estatus
- `eliminar_campo_activo.php` - Eliminación de campo activo (roles)
- `eliminar_campos_activo_final.php` - Eliminación final de campos activo

### Scripts de Verificación
- `verificacion_sistema_final.php` - Verificación completa del sistema
- `check_roles_table.php` - Verificación específica de tabla roles

### Scripts de Testing
- `test_roles_codes.php` - Testing de códigos de roles
- `test_roles_final.php` - Testing final de roles
- `test_roles_system.php` - Testing del sistema de roles
- `test_ajax_calls.php` - Testing de llamadas AJAX
- `test_menus.php` - Testing de menús
- `test_submenu.php` - Testing de submenús
- `create_test_submenus.php` - Creación de submenús de prueba

### Utilidades
- `cleanup_migration_files.php` - Este script de limpieza

## Estado de la Migración
✅ COMPLETADA EXITOSAMENTE

Todos los archivos en este directorio son de referencia histórica y pueden ser eliminados si no se necesitan para auditoría o referencia futura.
";

file_put_contents($archiveDir . '/README.md', $readmeContent);
echo "<p style='color: green;'>✓ Archivo README.md creado en migration_archive/</p>";

// Resumen final
echo "<h3>Resumen de Limpieza</h3>";
echo "<div style='background-color: #f8f9fa; border: 1px solid #dee2e6; padding: 15px; border-radius: 5px;'>";
echo "<ul>";
echo "<li><strong>Archivos archivados:</strong> $movedCount</li>";
echo "<li><strong>Errores:</strong> $errorCount</li>";
echo "<li><strong>Directorio de archivo:</strong> migration_archive/</li>";
echo "</ul>";

if ($errorCount === 0) {
    echo "<p style='color: green; font-weight: bold;'>🎉 Limpieza completada exitosamente</p>";
} else {
    echo "<p style='color: orange; font-weight: bold;'>⚠️ Limpieza completada con algunos errores</p>";
}

echo "</div>";

echo "<h3>Archivos Principales Mantenidos</h3>";
echo "<ul>";
echo "<li><strong>MIGRACION_ACTIVO_ESTATUS_RESUMEN.md</strong> - Resumen completo de la migración</li>";
echo "<li><strong>reporte_inconsistencias_estatus.md</strong> - Reporte de inconsistencias inicial</li>";
echo "<li><strong>analisis_campo_activo.md</strong> - Análisis del campo activo en roles</li>";
echo "<li><strong>Modelos actualizados</strong> - Usuario.php, AuthModel.php, RolModel.php</li>";
echo "</ul>";

echo "<p><em>La migración ha sido completada exitosamente. El sistema ahora utiliza el campo 'estatus' de manera consistente en todas las tablas.</em></p>";
?>