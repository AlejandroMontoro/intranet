# Convenciones de API para Controladores (Core)

Este documento define convenciones comunes para las peticiones a controladores del proyecto Core.
Nota: adapta nombres y rutas al entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`). Usa `BASE_URL` en vistas/controladores para construir rutas.

## Cabeceras requeridas y recomendadas

- Requerida: `X-Requested-With: XMLHttpRequest` (el backend valida esta cabecera para peticiones AJAX).
- Recomendadas:
  - `Accept: application/json` (cuando esperas JSON).
  - `Content-Type: application/json` (si envías JSON en el cuerpo).
  - `Content-Type: application/x-www-form-urlencoded` (si usas `FormData`).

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

### Códigos HTTP
- `200 OK`: operación exitosa.
- `400 Bad Request`: parámetros inválidos o faltantes.
- `401 Unauthorized`: sesión no activa o token inválido.
- `403 Forbidden`: usuario sin permisos para la acción.
- `404 Not Found`: recurso o acción no disponible.
- `409 Conflict`: estado que impide completar la operación.
- `500 Internal Server Error`: error inesperado del servidor.

### Ejemplo de respuesta estándar
```json
{
  "success": true,
  "message": "Usuario creado",
  "data": { "id": 123 }
}
```

```json
{
  "success": false,
  "message": "El correo ya existe",
  "code": "EMAIL_IN_USE",
  "errors": { "email": "Duplicado" },
  "data": null
}
```

## Métodos HTTP

- Controladores aceptan métodos según operación:
  - Lectura: `GET`.
  - Creación/acciones simples: `POST`.
  - Actualización específica: `PUT`.
  - Eliminación: `DELETE`.

## Bitácora

- Acciones relevantes registran eventos con `BitacoraServicio` para auditoría.
- Estándar de auditoría:
  - Nombres: `MODULO_ACCION` (mayúsculas con guiones bajos).
  - Estados: `exito`, `denegado`, `error`.
  - Contexto mínimo: `tipo_recurso`, `id_recurso` (si aplica), `descripcion`.
  - Lecturas masivas: incluir `cantidad` cuando aplique.
  - Referencia: ver `docs/BITACORA_AUDITORIA.md` para la cobertura obligatoria por controlador.

## Uso desde el cliente (standardFetch)

- Preferir `standardFetch` (en `assets/js/http-utils.js`) para:
  - Añadir cabeceras requeridas (incl. `X-Requested-With`).
  - Normalizar `BASE_URL` y errores de red/parseo.

Ejemplo:
```javascript
import { standardFetch } from './assets/js/http-utils.js';

async function crearUsuario(payload) {
  const res = await standardFetch('/controllers/UsuarioController.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ accion: 'crear', ...payload })
  });
  if (!res.success) throw new Error(res.message);
  return res.data;
}
```