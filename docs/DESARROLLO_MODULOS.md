# Guía de Desarrollo de Nuevos Módulos

Este documento es un paso a paso práctico para crear módulos nuevos de forma consistente, rápida y mantenible.

## Objetivos de Diseño
- Seguir MVC: controlador claro, modelo responsable, vista simple.
- Usar `standardFetch` para peticiones (BASE_URL + manejo de errores).
- Preferir modales estáticos; usar `ModalHandler` para feedback y confirmaciones.
- Textos UI centralizados: en PHP usar `getMsg('...')` y en JS usar `window.MESSAGES`; no hardcodear etiquetas.
- Limitar jQuery al uso de DataTables.

## Estructura esperada
- Vista: `views/<area>/<modulo>.php`
- Controlador: `controllers/<Modulo>Controller.php`
- Modelo: `models/<Modulo>Model.php`
- JS: `assets/js/<modulo>.js`
- CSS opcional: `assets/css/<modulo>.css`

## Checklist de creación
1. Crear la vista bajo el layout unificado servido por `includes/menu.php`.
   No usar `partials/header.php` ni `partials/footer.php`, ya que el layout y
   los recursos globales (CSS/JS) se inyectan desde `includes/menu.php`.
2. Definir el controlador con acciones `listar|crear|actualizar|eliminar` según aplique.
3. Implementar el modelo con consultas preparadas y validación mínima.
4. Escribir JS del módulo usando `standardFetch` y `ModalHandler`.
5. Agregar la opción en `includes/menu.php` (y validar roles si aplica).
6. Si hay tablas, inicializar DataTables desde `datatables-init.js`.
7. Añadir modales estáticos en la vista para formularios y detalles.
8. Registrar eventos críticos de auditoría en el controlador usando `BitacoraServicio`.
   - Nombres: `MODULO_ACCION`.
   - Estados: `exito`, `denegado`, `error`.
   - Contexto mínimo: `tipo_recurso`, `id_recurso` (si aplica), `descripcion`.
   - Cobertura: crear/actualizar/eliminar/cambiar estado y listar/obtener.

## Plantillas

### Vista base
```php
<!-- Las vistas no deben incluir header/footer manualmente. El layout unificado
     desde `includes/menu.php` gestiona estructura, estilos y scripts globales. -->
<div class="container-fluid mt-4">
  <div class="d-flex align-items-center mb-3">
    <h2 class="mb-0 me-2"><i class="bi bi-[icon]"></i> [Título Módulo]</h2>
    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModal[Modulo]">
      <i class="bi bi-info-circle fs-5"></i>
    </button>
  </div>
  <p class="text-muted mb-4">Descripción breve del módulo.</p>

  <!-- Tabla (opcional) -->
  <table id="tabla[Modulo]" class="table table-striped table-bordered w-100"></table>

  <!-- Modal de formulario (estático) -->
  <div class="modal fade" id="modal[Modulo]Form" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
      <div class="modal-content">
        <div class="modal-header bg-info text-white">
          <h5 class="modal-title"><i class="bi bi-[icon]"></i> [Acción]</h5>
          <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
        </div>
        <div class="modal-body">
          <form id="form[Modulo]">
            <!-- campos -->
          </form>
        </div>
        <div class="modal-footer">
          <!-- Evitar literales: tomar textos desde getMsg/MESSAGES -->
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
            <?php echo getMsg('generales.accionCancelar', 'Cancelar'); ?>
          </button>
          <button type="button" class="btn btn-primary" id="btn[Modulo]Guardar">
            <?php echo getMsg('views.[modulo].modal.btnGuardar', 'Guardar'); ?>
          </button>
        </div>
      </div>
    </div>
  </div>
</div>
<!-- Evitar incluir `partials/footer.php`. Mantén el contenido de la vista
     limitado a su propia UI y lógica específica. -->
```

### Controlador base
```php
<?php
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/[Modulo]Model.php';

class [Modulo]Controller extends BaseController {
  public function handle() {
    $accion = $_REQUEST['accion'] ?? null;
    $this->requireAuthentication();
    $this->requireAjax(); // valida X-Requested-With

    try {
      switch ($accion) {
        case 'listar': return $this->listar();
        case 'crear': return $this->crear();
        case 'actualizar': return $this->actualizar();
        case 'eliminar': return $this->eliminar();
        default: return $this->jsonError('Acción no soportada', 'ACTION_NOT_SUPPORTED', 400);
      }
    } catch (Throwable $e) {
      return $this->jsonError('Error inesperado', 'UNEXPECTED_ERROR', 500);
    }
  }
}
(new [Modulo]Controller())->handle();
```

### Modelo base
```php
<?php
class [Modulo]Model {
  private $db;
  public function __construct($db) { $this->db = $db; }
  // Implementar métodos: listar, crear, actualizar, eliminar
}
```

### JS del módulo
```javascript
import { standardFetch } from '/assets/js/http-utils.js';
import { ModalHandler } from '/assets/js/modal-handler.js';

const BASE = '/controllers/[Modulo]Controller.php';

async function listar() {
  return standardFetch(`${BASE}?accion=listar`, { method: 'GET' });
}

async function crear(payload) {
  return standardFetch(BASE, {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ accion: 'crear', ...payload })
  });
}

function initModales() {
  const modalEl = document.getElementById('modal[Modulo]Form');
  const modal = new bootstrap.Modal(modalEl);
  document.getElementById('btn[Modulo]Guardar').addEventListener('click', async () => {
    try {
      const payload = {}; // leer campos
      const res = await crear(payload);
      if (res.success) {
        ModalHandler.success('Guardado correctamente');
        modal.hide();
      } else {
        ModalHandler.error(res.message || 'Error en la operación');
      }
    } catch (err) {
      ModalHandler.error(err.message);
    }
  });
}

function initTabla() {
  const table = document.getElementById('tabla[Modulo]');
  // Si se usa DataTables, delegar a datatables-init.js
}

document.addEventListener('DOMContentLoaded', () => {
  initModales();
  initTabla();
});
```

## DataTables (opcional)
- Usar el helper en `assets/js/datatables-init.js`.
- Mantener consistencia en columnas, formatos y botones de exportación.

## Errores y feedback
- `ModalHandler.success|error|warning|info|confirm` para mensajes y confirmaciones uniformes.
- Fallback nativo si Bootstrap no está disponible (no rompe flujos).

## Buenas prácticas
- Validar inputs en controlador y modelo.
- Usar sentencias preparadas para SQL.
- Registrar eventos relevantes en bitácora.
- Evitar estilos inline; reutilizar clases de UI.

## Checklist de entrega
- [ ] Vista con layout estándar y modales estáticos.
- [ ] Controlador con acciones y validaciones (`requireAuthentication`, `requireAjax`).
- [ ] Modelo con consultas preparadas.
- [ ] JS usando `standardFetch` y `ModalHandler`.
- [ ] DataTables (si aplica) inicializado según estándares.
- [ ] Rol/permisos actualizados y menú registrado.
- [ ] Documentación mínima en el controlador/JS.
## Guía para crear nuevos módulos (sin modificar el CORE)

Sigue estos pasos para incorporar un módulo nuevo (ej.: Inventario, Ventas):

1. Controlador (`controllers/<Modulo>Controller.php`):
   - Extiende `BaseController` y usa `sendJsonResponse`/`sendErrorResponse`.
   - Valida método HTTP con `validateHttpMethod()`.
   - Integra auditoría con `BitacoraServicio::registrarEvento()` en operaciones CRUD críticas.

2. Modelo (`models/<Modulo>Model.php`):
   - Usa `getDbConnection()`.
   - Implementa validaciones de dominio y consistencia (`estatus`, relaciones, unicidad).
   - Retorna arreglos con `success`, `message`, `code`, `data`.

3. Vistas y Frontend:
   - Crea vistas en `views/<modulo>/`.
   - Implementa JS en `assets/js/<modulo>.js` con `standardFetch` para llamadas.
   - Usa mensajes centralizados en `config/messages.php` cuando aplique.

4. Menús y Roles:
   - Agrega menús en `core_menus` (principales o submenús con `menu_padre_id`).
   - Asigna menús a roles a través de `RolMenuController` o directamente en `core_rol_menu`.
   - Mantén el `orden` único por nivel (principal/submenú del mismo padre).

5. Configuración del Sistema:
   - El branding/tema se gestiona desde `core_configuracion_sistema` y `getSystemConfig()`.
   - No modifiques el CORE; usa variables reconfigurables para adaptar el sistema.

### Restricciones

- No alterar controladores o modelos del CORE; si se requiere, documentar y extender por composición/herencia controlada.
- No introducir dependencias directas a módulos externos desde el CORE.
- Mantener `APP_DEBUG=false` en producción y evitar logs sensibles.

### Variables reconfigurables

- `APP_NAME`, `APP_DESCRIPTION`, `APP_LOGO`, `APP_COLOR_MENU`, `APP_VERSION`.
- `SESSION_TIMEOUT_DEFAULT`, `APP_DEBUG`.
- `ADMIN_EMAIL`, `ADMIN_EMAIL_CC`.