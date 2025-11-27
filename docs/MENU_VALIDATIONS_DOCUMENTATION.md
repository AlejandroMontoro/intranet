# Documentación de Validaciones y Auditoría — Gestión de Menús (Core)

Nota: adapta nombres y rutas al entorno. `BASE_URL_PATH` debe coincidir con la carpeta bajo `htdocs` (ej. `/ses-nomina` o `/ses-core`). Evita referencias de dominio específicas si este repositorio se usa como core.

Este documento describe las validaciones funcionales aplicadas en el módulo de Menús, junto con la auditoría (Bitácora de eventos) incorporada en las acciones principales.

## Alcance
- Controlador: `controllers/GestionMenusController.php`
- Modelo: `models/MenuModel.php`
- Vistas: `views/configuracion/menus.php`
- JS: `assets/js/menus.js`
- Auditoría: `helpers/BitacoraServicio.php` + `models/BitacoraModel.php`

## Acciones y Flujo
- `obtener` (GET/POST): lista todos los menús o uno específico.
- `crear` (POST): valida y crea un menú.
- `actualizar` (POST): valida y actualiza un menú.
- `eliminar` (POST): elimina un menú existente.

Cada acción envía respuesta estandarizada (`success`, `message`, `code`, `data` cuando aplica) y registra eventos en Bitácora.

## Validaciones Clave
- Campos requeridos: `nombre`, `tipo` (valores: `principal` | `submenu`).
- Consistencia: cuando `tipo='submenu'` debe existir `menu_padre` válido.
- Orden: el campo `orden` debe ser numérico positivo; evitar duplicados por jerarquía.
- Icono: texto opcional, se usa para vista previa; no afecta lógica del backend.
- Eliminación: sólo procede si el menú existe; el modelo verifica afectación real.

## Auditoría (Bitácora de eventos)
- Método: `BitacoraServicio::registrarEvento(accion, estado_evento, contexto)`.
- Estados: `exito`, `denegado`, `error`.
- `tipo_recurso`: siempre `menu` para acciones de este módulo.
- `id_recurso`: ID del menú afectado (cuando aplica).
- `descripcion`: breve y clara del resultado o motivo.
- Contexto autocompletado por el servicio/modelo: `id_usuario`, `id_rol` (si está en sesión), `direccion_ip`, `agente_usuario`, `id_sesion`, `id_solicitud`, `origen`, `metodo_http`, `ruta`.

### Acciones típicas
- `MENU_CREAR`: éxito/denegado/error
  - Ejemplo éxito: `{tipo_recurso:'menu', id_recurso:<id>, descripcion:'Menú creado correctamente'}`
  - Denegado/error: `descripcion` con mensaje del backend, sin datos sensibles.
- `MENU_ACTUALIZAR`: éxito/denegado/error
  - `id_recurso` igual al menú actualizado.
- `MENU_ELIMINAR`: éxito/denegado/error
  - `id_recurso` igual al menú eliminado.
- `MENU_OBTENER`: éxito/error (consulta)
  - `id_recurso` puede estar ausente si es listado general.

### Normalización defensiva aplicada
- `tipo_recurso`: vacío/"0"/numérico → se guarda como `NULL`; válido en minúsculas.
- `id_rol` e `id_recurso`: si no son numéricos → `NULL`; si son numéricos → entero.
- `descripcion`: recortada; si vacía → `NULL`.
- En login exitoso se persiste `$_SESSION['rol_id']` para completar `id_rol` en la bitácora.

## Ejemplos de Registro
```php
// Crear menú — éxito
$this->bitacora->registrarEvento('MENU_CREAR', 'exito', [
  'tipo_recurso' => 'menu',
  'id_recurso'   => $nuevoMenuId,
  'descripcion'  => "Menú '{$nombre}' creado"
]);

// Crear menú — denegado (validación)
$this->bitacora->registrarEvento('MENU_CREAR', 'denegado', [
  'tipo_recurso' => 'menu',
  'descripcion'  => $result['message']
]);

// Eliminar menú — error (DB)
$this->bitacora->registrarEvento('MENU_ELIMINAR', 'error', [
  'tipo_recurso' => 'menu',
  'id_recurso'   => $id,
  'descripcion'  => 'Error al eliminar el menú'
]);
```

## Privacidad y Seguridad
- No registrar contraseñas, tokens, ni datos sensibles en `descripcion`.
- Escapar/limitar nombres en mensajes si provienen de entradas de usuario.
- Los detalles técnicos de errores de DB se encapsulan; se evita filtrar stacktraces.

## Verificación rápida en BD
```sql
SELECT accion, estado_evento, tipo_recurso, id_recurso, id_usuario, id_rol, descripcion, fecha_hora
FROM bitacora_eventos
WHERE tipo_recurso='menu'
ORDER BY fecha_hora DESC
LIMIT 20;
```

## Cambios recientes
- Integración de Bitácora consolidada en `GestionMenusController` para crear/actualizar/eliminar/obtener.
- Normalización defensiva en `BitacoraModel::registrarEvento()` para `tipo_recurso`, `id_rol`, `id_recurso`, `descripcion`.
- Persistencia de `rol_id` en sesión durante login exitoso para auditorías consistentes.

## Contenidos obsoletos eliminados
- Referencias a flujos antiguos sin bitácora fueron removidas en documentos relacionados.
- El `README.md` ya no menciona `migration_archive/` y agrega sección de Bitácora.

## Referencias
- Guía de calidad: `docs/CODE_QUALITY_GUIDE.md` → sección "Bitácora de eventos".