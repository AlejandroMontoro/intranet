# Herramienta de Exploración y Migración Liferay

Esta carpeta contiene scripts PHP para analizar y extraer información de la base de datos de Liferay.

## Instalación
1. Copia esta carpeta a tu servidor web (XAMPP/Apache).
2. Edita `config.php` con las credenciales de tu base de datos si cambian.

## Uso
1. Abre `index.php` en tu navegador para ver la interfaz gráfica.
   - Explora carpetas y archivos.
   - Audita usuarios y permisos.
   - Analiza tipos de archivos.
2. Ejecuta `php generate_exports.php` en la terminal para generar un snapshot JSON de los datos.

## Archivos
- `index.php`: Interfaz web.
- `config.php`: Configuración.
- `AI_CONTEXT.md`: Información técnica para asistentes de IA.
