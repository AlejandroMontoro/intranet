# Documentación del Proyecto (Core)

Este índice reúne toda la documentación por categorías para acelerar onboarding y desarrollo.
Nota: adapta nombres y rutas según tu entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`), y el nombre del sistema debe definirse en configuración (p.ej. `MAIL_FROM_NAME`).
Importante: esta documentación refleja exclusivamente el estado actual del CORE; no incluye documentos históricos ni migraciones ya no aplicables.

## Arquitectura y Base
- `ARCHITECTURA.md` — Visión general, estructura MVC, flujo de datos, convenciones.
- `CODE_QUALITY_GUIDE.md` — Guías de calidad y buenas prácticas.

## API y Backend
- `API_CONVENCIONES.md` — Convenciones de controladores, cabeceras (`X-Requested-With`), respuestas JSON.

## UI y Frontend
- `UI_STANDARDS.md` — Estándares visuales, modales estáticos, uso de `ModalHandler`, políticas de jQuery.
- `DESARROLLO_MODULOS.md` — Paso a paso para crear módulos (vista, controlador, modelo, JS, DataTables).
 - Textos de UI centralizados — usar `getMsg()` en backend y `window.MESSAGES` en frontend; no hardcodear etiquetas.

## Gestión y Seguridad
- `MENU_VALIDATIONS_DOCUMENTATION.md` — Validaciones de menú y roles.

## Git y Flujo de Trabajo
- `COMMIT_STANDARDS.md` — Convenciones de mensajes y categorías de commit.
- `GIT_QUICK_GUIDE.md` — Guía rápida de Git para el equipo.

## Onboarding Rápido
1. Lee `ARCHITECTURA.md` para entender el sistema y el flujo MVC.
2. Revisa `API_CONVENCIONES.md` y `UI_STANDARDS.md` para alinearte con backend y UI.
3. Usa `DESARROLLO_MODULOS.md` como guía al crear nuevos módulos.
4. Consulta `COMMIT_STANDARDS.md` y `GIT_QUICK_GUIDE.md` para el flujo de trabajo.

## Referencias Clave
- Fallback de modales: `UI_STANDARDS.md` + `assets/js/modal-handler.js` (comentario y uso).
- HTTP uniforme: `assets/js/http-utils.js` (`standardFetch` y `BASE_URL`).
- DataTables: `assets/js/datatables-init.js` y políticas de jQuery en `UI_STANDARDS.md`.
 - Mensajes centralizados: `config/messages.php` (backend) y `assets/js/messages.js` (frontend).