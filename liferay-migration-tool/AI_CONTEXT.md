# Contexto del Proyecto de Migración Liferay

## Descripción
Esta herramienta permite explorar la estructura de documentos, usuarios y permisos de una instancia de Liferay 6.x (basado en esquemas DLFolder/DLFileEntry) sin acceso al panel de administración, utilizando únicamente conexión de solo lectura a la base de datos.

## Estructura de Archivos
- `index.php`: Aplicación web principal.
  - **Vista Árbol**: Explora carpetas y archivos. Detecta enlaces simbólicos (DLFileShortcut), videos de YouTube, y enlaces externos.
  - **Vista Usuarios**: (En desarrollo) Mapea usuarios, roles y permisos.
  - **Vista Extensiones**: Analiza archivos por extensión y permite listarlos.
- `config.php`: Credenciales de BD y configuración global.
- `generate_exports.php`: Script CLI para generar JSON completo de la estructura.
- `liferay_migration_data.json`: Snapshot de datos generado.

## Configuración de Base de Datos
Las credenciales se encuentran en `config.php`.
- **Host**: wbt.corprama.com.mx
- **DB**: LIFERAY
- **User**: alejandro.montoro

## Lógica Clave Implementada
1.  **Filtrado de Contenido**:
    - `DLFolder`: `hidden_ = 0`, `status = 0` (Aprobado).
    - `DLFileVersion`: `status = 0` (Aprobado).
    - `groupId`: 451292 (Intranet Refaccionaria California) por defecto.
2.  **Detección de Tipos**:
    - **YouTube**: Se detecta por `mimeType` ('video/x-youtube') o extensión `.url` con contenido específico.
    - **Accesos Directos**: Tabla `DLFileShortcut`. Se muestran con icono ↪️.
    - **Enlaces Externos**: Archivos `.webloc` o `.desktop`.
3.  **Optimización**:
    - Uso de `PDO` para consultas.
    - Carga por lotes (Batch Fetching) para evitar problemas de N+1 queries y timeouts.

## Estado Actual
- El explorador de documentos es funcional.
- El reporte de usuarios (`renderUsersReport`) está implementado parcialmente (estructura de navegación lista).
- El desglose por extensiones es funcional y enlaza a listados detallados.

## Instrucciones para Continuar
1.  Copiar esta carpeta al nuevo entorno.
2.  Asegurar que PHP tenga extensión `pdo_mysql` habilitada.
3.  Para ejecutar, servir `index.php` mediante un servidor web (Apache/Nginx o `php -S localhost:8000`).
