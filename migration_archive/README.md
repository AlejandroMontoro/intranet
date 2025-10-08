# Archivos de Migración - activo → estatus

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
