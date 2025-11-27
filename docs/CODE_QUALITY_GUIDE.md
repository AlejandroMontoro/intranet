# Guía Global de Calidad de Código (Core)

Esta guía establece estándares de calidad para el backend (PHP), frontend (JS/CSS), manejo de sesiones, seguridad y configuración. Aplica a todo el repositorio.
Nota: adapta nombres y rutas según tu entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`) y los nombres visibles del sistema deben configurarse (p.ej. `MAIL_FROM_NAME`).

## Principios Generales
- Código claro, legible y mínimo: evitar complejidad innecesaria.
- Separación de responsabilidades (MVC): controladores orquestan, modelos consultan, vistas muestran.
- Seguridad por defecto: prepared statements, sanitización/escape, headers de seguridad.
- Configuración por entorno: nunca hardcodear rutas absolutas; usar `BASE_URL` o `BASE_URL_PATH`.
- Consistencia en nombres y estilos: camelCase en JS, snake_case o lowerCamel en PHP (según archivo).
- Logs útiles y sin secretos: usar `error_log()` con descripciones; no registrar credenciales.

## Backend (PHP)
- Controladores:
  - Solo orquestan flujo: validar entrada, llamar modelos, manejar respuestas.
  - Evitar lógica de negocio compleja; moverla a modelos/servicios.
  - Para redirecciones, usar `BASE_URL` desde `config.php` o `redirect()`.
  - Respuestas AJAX: usar los helpers `sendSuccessResponse`/`sendErrorResponse` del `BaseController`.
- Modelos:
  - Obligatorio usar prepared statements (`$conn->prepare`, `$stmt->bind_param`) en todas las consultas.
  - Validar y sanitizar inputs; nunca interpolar variables en SQL.
  - Encapsular reglas de negocio y operaciones de datos.
  - Manejar transacciones cuando aplique; hacer `commit/rollback` y limpiar caches de sesión si corresponde.
- Vistas:
  - No incluir lógica de backend ni SQL.
  - Usar `BASE_URL` para recursos y rutas.
  - Minimizar PHP en plantillas; solo lectura de datos ya preparados.
  - Textos de UI desde controladores: usar `getMsg('generales.*', 'fallback')` u otras claves de módulo para centralizar.
- Configuración y entorno:
  - Cargar variables desde `.env` (vía `config/config.php`).
  - Mantener `BASE_URL_PATH` alineado a la carpeta del proyecto bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`).
  - No versionar secretos; usar `.env` y ejemplos en `.env.example`.
- Sesiones:
  - Iniciar sesión solo si no está iniciada: `if (session_status() === PHP_SESSION_NONE) session_start();`.
  - Usar `isAuthenticated()`, `checkSessionTimeout()` y `getUsuario()` de `config.php`.
  - Actualizar `$_SESSION['last_activity']` en acciones relevantes y en `keep_alive.php`.
- Seguridad:
  - Escape sistemático en HTML: `htmlspecialchars`.
  - Habilitar los headers de `setSecurityHeaders()` (ya aplicados en `config.php`).
  - Validar tamaños, tipos y formatos; evitar subir archivos sin validaciones.

## Front Controller (`index.php`)
- Responsabilidades:
  - Cargar configuración y verificar modo mantenimiento.
  - Redirigir según sesión: login, menú o mantenimiento.
  - No debe contener lógica de negocio.
- Rutas y redirecciones:
  - Usar `BASE_URL` para construir destinos.

## Frontend (JavaScript)
- Modularización:
  - Dividir por contexto (usuarios, roles, menús, perfil, configuración).
  - Centralizar inicialización de DataTables (`assets/js/datatables-init.js`).
  - Configurar `window.BASE_URL` en vistas antes de cargar scripts.
- AJAX y fetch:
  - Usar `fetch` con `credentials: 'same-origin'` cuando aplique.
  - Manejar estados y errores: notificar al usuario mediante `ModalHandler`.
  - Textos de UI: no hardcodear; usar `window.MESSAGES` para etiquetas de botones y títulos.
- Reutilización:
  - Evitar duplicación de funciones; extraer helpers comunes.
  - Usar `SessionManager` para verificación y mantenimiento de sesión.

## Estándares de CSS y UI
- Prohibir estilos inline en producción; preferir clases reutilizables.
- Ubicar estilos en `assets/css/*` y variables en `variables.css`.
- Componentizar estilos recurrentes (modales, headers, tarjetas, tablas).
- Mantener consistencia en espaciados, tamaños y tipografías.

## Configuración `.env`
- Claves relevantes:
  - `APP_ENV`, `APP_DEBUG`, `SESSION_TIMEOUT_DEFAULT`.
  - `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`, `DB_CHARSET`.
  - `BASE_URL_PATH` (ej. `/ses-nomina` o `/ses-core`).
- Buenas prácticas:
  - No versionar secretos; usar `.env.example`.
  - Mantener coherencia con el doc-root (Apache/Nginx o servidor embebido).

## Seguridad y compliance
- Datos sensibles: nunca exponer en repositorio; no registrar contraseñas ni tokens.
- Rate limiting y auditoría: registrar eventos críticos (login, recuperación, cambios).
- Modo mantenimiento: restringir acceso a no admin; cerrar sesiones no admin al activarlo.

### Bitácora de eventos (auditoría)
- Uso estándar: `BitacoraServicio::registrarEvento(accion, estado, ctx)`.
- Estados permitidos: `exito`, `denegado`, `error`.
- Contexto mínimo recomendado:
  - `tipo_recurso` (ej. `usuario`, `menu`, `rol_menu`, `perfil`, `config`, `recovery`, `sesion`, `sistema`, `autenticacion`).
  - `id_recurso` (ID del recurso afectado cuando aplique).
  - `descripcion` clara y breve.
  - El servicio completa automáticamente: `id_usuario`, `id_rol` (si existe en sesión), `direccion_ip`, `agente_usuario`, `id_sesion`, `id_solicitud`, `origen`, `metodo_http`, `ruta`.
- Normalización defensiva (modelo):
  - `tipo_recurso` vacío/"0"/numérico → `NULL`; válido en minúsculas y recortado.
  - `id_rol`/`id_recurso` → enteros si numéricos, en otro caso `NULL`.
  - `descripcion` vacía → `NULL`.
- No registrar datos sensibles (contraseñas, tokens, secretos).
 

#### Cobertura obligatoria de movimientos críticos
- Autenticación: login (éxito/denegado/error) y logout.
- Recuperación: solicitud, validaciones, cambio de contraseña, envío de email.
- Usuarios: crear/actualizar/eliminar/cambiar estado y consultar (listar/obtener).
- Roles: crear/actualizar/eliminar/cambiar estado/cancelar y consultar.
- Asignaciones rol–menú: asignar/remover/actualizar y consultar.
- Menús: crear/actualizar/eliminar y consultar.
- Perfil: actualizar datos, cambiar contraseña, descargar datos y consultar actividad.
- Configuración: consultar/actualizar, mantenimiento y subida de logo.
- Dashboard: estadísticas, actividad y gráficos; denegaciones de petición inválida.

Nombre de evento: `MODULO_ACCION` (todo caps); estados: `exito|denegado|error`.

## Calidad, Revisiones y Herramientas
- Revisiones de código: checklist mínimo
  - ¿Controlador valida entradas y usa modelos?
  - ¿Modelo usa prepared statements y retorna datos consistentes?
  - ¿Vista no contiene lógica ni SQL?
  - ¿Se usan `BASE_URL`/`redirect()` en lugar de rutas hardcodeadas?
  - ¿Se maneja correctamente la sesión y expiración?
  - ¿Se sanitizan y escapan datos en HTML?
  - ¿Se evitan estilos inline repetidos?
- Herramientas sugeridas (opcional)
  - PHP: PHP CodeSniffer (PSR-12), PHPStan (nivel 1–4) para análisis estático.
  - JS: ESLint + Prettier (convenciones y formato); opcional.
  - UI: Storybook o documentación de componentes (manual si no hay tooling).

## Mantenimiento y Archivos Históricos
- `migration_archive/`: scripts de migración y pruebas históricas; no deben ser llamados desde producción.
- `assets/js` huérfanos: mantener inventario; eliminar si no hay referencias en vistas.

## Ejemplos de patrones correctos
- Redirección robusta:
  ```php
  require_once __DIR__ . '/../config/config.php';
  header('Location: ' . BASE_URL . 'views/auth/login.php');
  ```
- Timeout consistente:
  ```php
  $config = getSystemConfig();
  $minutes = $config['session_timeout_minutos'] ?? SESSION_TIMEOUT_DEFAULT;
  $seconds = intval($minutes) * 60;
  $inactive = time() - ($_SESSION['last_activity'] ?? time());
  if ($inactive >= $seconds) { /* expirar */ }
  ```

## Roadmap de Mejora Continua
- Refactor de vistas para eliminar estilos inline y centralizar componentes.
- Homogeneizar redirects en controladores: de rutas fijas a `BASE_URL`.
- Añadir test funcionales mínimos para controladores críticos (login, recuperación, menús).
- Documentar endpoints AJAX y contratos de respuesta.

---
Última actualización: auditoría de eventos y normalización de bitácora.