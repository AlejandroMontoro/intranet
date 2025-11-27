# Guía de Extensión del CORE

Esta guía explica cómo crear módulos adicionales sobre el CORE sin modificarlo, qué variables pueden redefinirse y cómo mantener la estabilidad y extensibilidad.

## Principios

- El CORE no se modifica; los módulos se agregan de forma aditiva.
- El branding y ajustes de UI se realizan vía `core_configuracion_sistema`.
- La auditoría es obligatoria en operaciones críticas.

## Pasos para crear un módulo

1. Controlador en `controllers/` que extienda `BaseController`.
2. Modelo en `models/` con validaciones y acceso a datos.
3. Vistas en `views/<modulo>/` con JS en `assets/js/<modulo>.js`.
4. Registro de menús en `core_menus` y asignación a roles en `core_rol_menu`.
5. Auditoría con `BitacoraServicio::registrarEvento(accion, estado, contexto)`.

## Variables reconfigurables

- `APP_NAME`, `APP_DESCRIPTION`, `APP_VERSION`.
- `APP_LOGO`, `APP_COLOR_MENU`.
- `SESSION_TIMEOUT_DEFAULT`, `APP_DEBUG`.
- `ADMIN_EMAIL`, `ADMIN_EMAIL_CC`.

Estas variables se consolidan en `core_configuracion_sistema` (registro id=1) y se consumen con `getSystemConfig()`.

## Estándares

- Estados: utilizar `estatus` con índices; evitar `activo`.
- Menús: `orden` único por nivel y jerarquía con `menu_padre_id`.
- Seguridad: controladores con validación de método y sesión activa.
- Logging: evitar secretos; granularidad controlada por `APP_DEBUG`.

## Ejemplo de módulo

```
controllers/InventarioController.php
models/InventarioModel.php
views/inventario/index.php
assets/js/inventario.js
```

- Menú: crear entrada principal `Inventario` y submenús (`Productos`, `Movimientos`).
- Roles: asignar los menús al rol correspondiente (`core_rol_menu`).
- Auditoría: registrar `INVENTARIO_LISTAR`, `INVENTARIO_CREAR`, `INVENTARIO_ACTUALIZAR`, `INVENTARIO_ELIMINAR` con estados.

## Producción

- `APP_DEBUG=false`, `display_errors=0`.
- `core_configuracion_sistema` inicializado.
- Bitácora operativa.