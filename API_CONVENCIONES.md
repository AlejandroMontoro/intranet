# Convenciones de API para Controladores

Este documento define convenciones comunes para las peticiones a controladores del proyecto.

## Parámetro de acción (canónico)

- El parámetro estándar y único es `accion`.
- Envío permitido por `GET`, `POST` (form-data) o en el `body` JSON.
- Ejemplos:
  - `GET /controllers/RolController.php?accion=listar`
  - `POST /controllers/UsuarioController.php` con `FormData: accion=crear`
  - `PUT /controllers/RolMenuController.php` con `JSON: { "accion": "update-assignment" }`

## Autenticación requerida

- Todos los controladores que gestionan recursos protegidos requieren sesión activa.
- Se usa el helper `requireAuthentication()` del `BaseController` para validar y responder estandarizado:
  - Error de autenticación: `401` con `{"success":false,"message":"No autorizado","code":"NOT_AUTHORIZED"}`.

## Respuestas JSON

- Éxito:
  - `{"success":true,"message":null|"...","data":null|[...]}`
- Error:
  - `{"success":false,"message":"...","data":null,"code":"...","errors":null|{...}}`

## Métodos HTTP

- Controladores aceptan métodos según operación:
  - Lectura: `GET`.
  - Creación/acciones simples: `POST`.
  - Actualización específica: `PUT`.
  - Eliminación: `DELETE`.

## Bitácora

- Acciones relevantes registran eventos con `BitacoraServicio` para auditoría.