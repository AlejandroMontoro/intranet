# Arquitectura del Sistema (Core)

Este documento ofrece una visión clara y operativa de cómo está organizado el proyecto, cómo fluyen los datos y qué convenciones usamos. Está pensado para acelerar el trabajo de cualquier programador y para facilitar la creación de nuevos módulos con mínima fricción.

## Visión General

- Patrón base: MVC en PHP (Modelos, Controladores, Vistas) con JS del lado del cliente.
- Estilo de UI: Bootstrap (CSS/JS) con fallback nativo en modales.
- Tablas: jQuery DataTables para listados interactivos (búsqueda, paginación, export).
- HTTP: `fetch` nativo y `standardFetch` para peticiones uniformes con `BASE_URL` y manejo de errores.
- Seguridad: Validación de sesión y cabecera `X-Requested-With` requerida por el backend.

## Estructura de Directorios

- `controllers/` Controladores PHP (capa de aplicación). Reciben peticiones, validan, coordinan modelos y retornan JSON/HTML.
- `models/` Modelos PHP (capa de datos). Encapsulan consultas y operaciones con la base de datos.
- `views/` Vistas PHP/HTML. Plantillas que renderizan la UI y enlazan scripts y estilos.
  - `views/auth/` Páginas de autenticación (`login.php`, `password-recovery.php`).
  - `views/usuarios/` Módulos de usuarios (bitácora, perfil, roles).
  - `views/configuracion/` Configuración del sistema y menús.
  - (sin `views/partials/`) El layout común se sirve desde `includes/menu.php`.
- `assets/js/` Scripts de frontend por módulo y utilidades compartidas.
  - `http-utils.js` `standardFetch`, normalización de `BASE_URL`, manejo de errores.
  - `modal-handler.js` API de feedback/confirmación con fallback nativo.
  - `datatables-init.js` Inicialización común de DataTables.
  - `session-manager.js` Utilidades de sesión en cliente.
- `assets/css/` Estilos modulares (modales, datatables, dashboard, utilidades).
- `assets/libs/` Librerías de terceros (Bootstrap, jQuery, DataTables, jszip, pdfmake).
- `config/` Configuración PHP (mensajes, constantes, verificación de cabeceras).
- `api/` Endpoints auxiliares (por ejemplo verificación de sesión).
- `helpers/` Servicios auxiliares (email, SMTP, avatar, bitácora).

## Flujo de Petición y Respuesta

1. La vista (`views/...`) carga JS del módulo y utilidades comunes.
2. Desde el cliente se invoca `standardFetch` o `fetch` hacia un controlador (`controllers/...`).
3. El controlador valida sesión y cabeceras (incluida `X-Requested-With`), procesa la lógica y consulta a modelos.
4. El controlador retorna JSON con `status`/`message`/`data` o HTML según el caso.
5. El cliente actualiza la UI (tablas, formularios, modales) con los resultados.

## Convenciones HTTP

- `BASE_URL`: Centralizado para construir rutas relativas consistentes.
- `standardFetch`: Wrapper sobre `fetch` que añade cabeceras requeridas, gestiona errores de red y parseo, y normaliza respuestas.
- Cabecera `X-Requested-With`: El backend la requiere; no retirar del cliente mientras exista esta validación.
- Respuesta JSON típica:
  ```json
  { "status": "success|error", "message": "...", "data": { ... } }
  ```

## Modales y Feedback

- Bootstrap es la capa principal de modales. Cuando no esté disponible, `modal-handler.js` usa fallback nativo (`alert`/`confirm`).
- Uso recomendado:
  - Modales estáticos (HTML en la vista) para formularios y flujos predecibles.
  - `ModalHandler.success|error|warning|info|confirm` para mensajes efímeros y confirmaciones.
  - Textos centralizados: botones y títulos de modales leen etiquetas desde `window.MESSAGES` (frontend) y `getMsg()` (backend); `ModalHandler` toma `generales.accionCancelar/accionConfirmar/accionEliminar` si existen.

## Tablas y DataTables

- jQuery se limita al uso de DataTables.
- Inicialización común y utilidades en `assets/js/datatables-init.js`.
- Mantener estructura consistente: columnas, formato de fechas, botones de exportación.

## Sesión y Seguridad

- Verificación de sesión en endpoints críticos (`api/session_check.php`).
- Validaciones en controladores base (`controllers/BaseController.php`) y `config/config.php`.
- Mantener el envío de `X-Requested-With: XMLHttpRequest` y proteger endpoints que esperan AJAX.

## Estándares de UI y JS

- UI: Ver `docs/UI_STANDARDS.md` para tamaños, colores, espaciados y uso de modales.
- JS: Preferir APIs nativas del navegador; limitar jQuery a DataTables.
- Estructurar scripts por módulo y reutilizar utilidades (`http-utils.js`, `modal-handler.js`).

## Flujo para Crear un Nuevo Módulo

1. Vista: Crear `views/<area>/<modulo>.php`, incluir header/footer y los scripts del módulo.
2. Controlador: Crear `controllers/<Modulo>Controller.php` con acciones (`list`, `create`, `update`, `delete`).
3. Modelo: Crear `models/<Modulo>Model.php` con consultas parametrizadas y helpers.
4. JS: Crear `assets/js/<modulo>.js` usando `standardFetch`, `ModalHandler` y DataTables si aplica.
5. CSS: Añadir estilos en `assets/css/` solo si son específicos del módulo.
6. Menú: Registrar el módulo en `includes/menu.php` y validar roles si corresponde.

## Entorno de Desarrollo

- Servidor local: PHP built-in (`php -S localhost:<puerto> -t <ruta>`).
- Acceso típico: `http://localhost:8010/views/auth/login.php` (ajustar puerto según entorno).
- Git: Ver `docs/COMMIT_STANDARDS.md` y `docs/GIT_QUICK_GUIDE.md` para convención de mensajes y flujo.

## Mensajería y Convenciones

- Frontend: `assets/js/messages.js` concentra textos y estilos comunes.
- Backend: `config/messages.php` define mensajes y códigos.
- Mantener consistencia entre mensajes de servidor y cliente.

## Notas Operativas

- No retirar dependencia de `X-Requested-With` hasta que el backend deje de verificarla explícitamente.
- Para modales: preferir estáticos en vistas nuevas; usar `ModalHandler` para confirmaciones y feedback.
- Para tablas: utilizar `datatables-init.js` y mantener jQuery fuera de módulos que no usen DataTables.
### Configuración de UI: color del menú

- La configuración de color del menú lateral se almacena en BD como `color_menu`.
- En tiempo de ejecución, se expone en `\$systemConfig['color_menu']` para vistas y plantillas.
- Se define `APP_COLOR_MENU` como helper cuando no se dispone de `\$systemConfig`.
- La constante antigua `APP_TOPBAR_THEME` fue removida; migra cualquier uso heredado.
## Estado del CORE y Límites de Arquitectura

El CORE define controladores, modelos, servicios comunes (bitácora, email), vistas base y activos (JS/CSS). En estado final:

- Controladores: capa HTTP, validación de método, serialización de respuestas (`BaseController`).
- Modelos: acceso a datos con MySQLi, validaciones (estatus, orden, relaciones), sin dependencias de módulos externos.
- Servicios: `BitacoraServicio`, `EmailService`, `SMTPMailer` encapsulan funcionalidades transversales.
- Configuración: `config/config.php` resuelve variables de entorno y configuración desde `core_configuracion_sistema`.

### Dependencias y Responsabilidades del CORE

- Persistencia: tablas `core_usuarios`, `core_roles`, `core_menus`, `core_rol_menu`, `bitacora_eventos`, `core_configuracion_sistema`.
- Auditoría: registro de eventos críticos con contexto mínimo requerido (usuario, rol, IP, agente, sesión, solicitud, método, ruta).
- Seguridad: verificación de sesión en los controladores que gestionan recursos protegidos; vistas de login y recuperación.
- UI: menú lateral dinámico desde `includes/menu.php` y tema/branding desde `getSystemConfig()`.

### Reglas de Modulación y Extensibilidad

- Cada módulo nuevo debe implementar su propio controlador y modelo sin modificar el CORE.
- Los menús nuevos se crean en `core_menus` y se asignan a roles vía `core_rol_menu`.
- Los estados deben usar `estatus` y respetar índices; evitar columnas obsoletas.
- El logging debe ser informativo, no sensible; usar `APP_DEBUG` para mayor detalle.

### Variables Reconfigurables

- Branding: `APP_NAME`, `APP_DESCRIPTION`, `APP_LOGO`, `APP_COLOR_MENU`, `APP_VERSION`.
- Sesiones: `SESSION_TIMEOUT_DEFAULT`.
- Debug: `APP_DEBUG` (solo en desarrollo).
- Notificaciones: `ADMIN_EMAIL`, `ADMIN_EMAIL_CC`.

Estas variables se materializan en `core_configuracion_sistema` y se consumen mediante `getSystemConfig()`.