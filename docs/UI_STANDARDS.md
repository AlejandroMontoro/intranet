# Estándares de UI (Core)

## Políticas Clave (Frontend)
- jQuery: usar únicamente para DataTables; evitar jQuery en nuevos módulos.
- Modales: preferir modales estáticos en HTML; usar `ModalHandler` para mensajes efímeros y confirmaciones.
- Fallback: si Bootstrap no está disponible, `ModalHandler` usa `alert/confirm` nativos para asegurar compatibilidad.
- Textos centralizados: usar `window.MESSAGES` (frontend) y `getMsg()` (backend) para etiquetas y títulos en UI; evitar literales.
- Fetch: usar `standardFetch` para peticiones que requieren manejo uniforme de errores y `BASE_URL`; `fetch` directo en casos simples.

## Guía de Implementación para Nuevas Páginas

Esta guía establece los estándares visuales y de experiencia de usuario que deben aplicarse a todas las páginas del sistema Core.

## Estructura de Página Estándar

### 1. Container Principal
```html
<div class="container-fluid mt-4">
    <!-- Contenido de la página -->
</div>
```

### 2. Encabezado de Página
```html
<div class="d-flex align-items-center mb-3">
    <h2 class="mb-0 me-2">
        <i class="bi bi-[icono-apropiado]"></i> Título de la Página
    </h2>
    <button type="button" class="btn btn-link p-0 text-info" 
            data-bs-toggle="modal" data-bs-target="#infoModal[NombrePagina]" 
            title="¿Qué puedes hacer aquí?">
        <i class="bi bi-info-circle fs-5"></i>
    </button>
</div>
```

### 3. Descripción
```html
<p class="text-muted mb-4">
    Descripción clara y concisa de la funcionalidad de la página.
</p>
```

## 🔧 Espaciado Estándar

- **Título principal**: `mb-3` (margin-bottom: 1rem)
- **Descripción**: `mb-4` (margin-bottom: 1.5rem)
- **Container principal**: `mt-4` (margin-top: 1.5rem)

## 📱 Modal de Información

### Estructura del Modal
```html
<!-- Modal de Información -->
<div class="modal fade" id="infoModal[NombrePagina]" tabindex="-1" 
     aria-labelledby="infoModal[NombrePagina]Label" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModal[NombrePagina]Label">
                    <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                </h5>
                <button type="button" class="btn-close btn-close-white" 
                        data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-info mb-3">
                            <i class="bi bi-[icono-funcionalidad] me-2"></i>Funcionalidades disponibles:
                        </h6>
                        <ul class="list-unstyled">
                            <li class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                Descripción de funcionalidad 1
                            </li>
                            <li class="mb-2">
                                <i class="bi bi-check-circle text-success me-2"></i>
                                Descripción de funcionalidad 2
                            </li>
                            <!-- Más funcionalidades según sea necesario -->
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    Entendido
                </button>
            </div>
        </div>
    </div>
</div>
```

## 🎯 Convenciones de Nomenclatura

### IDs de Modales
- Formato: `infoModal[NombrePagina]`
- Ejemplos:
  - `infoModalUsers` (Gestión de Usuarios)
  - `infoModalMenus` (Gestión de Menús)
  - `infoModalConfig` (Configuración del Sistema)
  - `infoModalRoles` (Gestión de Roles)
  - `infoModalRoleMenus` (Gestión de Roles y Menús)

### Iconos Recomendados por Sección
- **Usuarios**: `bi-person-plus`, `bi-people`
- **Roles**: `bi-shield-lock`
- **Menús**: `bi-list-ul`, `bi-menu-button-wide`
- **Configuración**: `bi-gear`, `bi-sliders`
- **Reportes**: `bi-file-earmark-text`, `bi-graph-up`
- **Empresas**: `bi-building`
- **Funcionalidades**: `bi-check-circle` (para listas de características)

## ✅ Checklist para Nuevas Páginas

Antes de considerar completa una nueva página, verificar:

- [ ] Container principal usa `container-fluid mt-4`
- [ ] Título tiene estructura estándar con icono de información
- [ ] Espaciado correcto: título `mb-3`, descripción `mb-4`
- [ ] Modal de información implementado
- [ ] ID único para el modal
- [ ] Lista de funcionalidades con iconos de verificación
- [ ] Botón "Entendido" en el footer del modal
- [ ] Icono apropiado para la sección
- [ ] Descripción clara y concisa

## 🔄 Páginas Ya Actualizadas

Las siguientes páginas ya implementan estos estándares:

- ✅ Configuración General del Sistema
- ✅ Gestión de Menús
- ✅ Gestión de Roles
- ✅ Gestión de Usuarios
- ✅ Gestión de Roles y Menús

## 🎯 Estándares de Modales

### ✅ USAR: Modales Estáticos (Patrón Oficial)

**Estructura recomendada:**
```html
<!-- HTML estático en la vista -->
<div class="modal fade" id="miModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <!-- contenido del modal -->
        </div>
    </div>
</div>
```

```javascript
// JavaScript simple para mostrar
const modal = new bootstrap.Modal(document.getElementById('miModal'));
modal.show();
```

**Ventajas:**
- ✅ Mejor rendimiento
- ✅ Accesibilidad automática
- ✅ Consistencia con el sistema
- ✅ Menos complejidad
- ✅ Bootstrap maneja `aria-hidden` correctamente

### ❌ EVITAR: Modales Dinámicos

**Solo usar para casos muy específicos:**
- Mensajes de confirmación simples
- Alertas del sistema
- Cuando el contenido es completamente dinámico

**Nota:** Para nuevos desarrollos, usar modales estáticos con Bootstrap (`new bootstrap.Modal(element).show()`).

### Tipos de Modales Estándar

1. **Modal de Formulario**: Para crear/editar registros
2. **Modal de Información**: Para mostrar ayuda (`infoModal[Pagina]`)
3. **Modal de Confirmación**: Para acciones destructivas
4. **Modal de Visualización**: Para mostrar detalles

### 🔧 Implementación Paso a Paso

1. **Crear HTML estático** en la vista
2. **Usar IDs únicos** por página
3. **Implementar JavaScript simple** para mostrar/ocultar
4. **Seguir convenciones de naming**: `modal[Funcionalidad]`

### Plantillas de Modales Estándar

#### 🎯 Modal de Mensaje (Success/Error/Warning/Info)

```html
<!-- Modal de Éxito -->
<div class="modal fade no-auto-reset" id="modalExito[Pagina]" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i>Éxito</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeExito[Pagina]" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" data-bs-dismiss="modal">Aceptar</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Error -->
<div class="modal fade no-auto-reset" id="modalError[Pagina]" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i>Error</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeError[Pagina]" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal">Aceptar</button>
            </div>
        </div>
    </div>
</div>
```

#### 📝 Modal de Formulario

```html
<div class="modal fade" id="modal[Funcionalidad]" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-[icono] me-2"></i>[Título]</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="form[Funcionalidad]">
                    <!-- Contenido del formulario -->
                </form>
            </div>
            <div class="modal-footer">
                <!-- No literales: usar getMsg/MESSAGES para textos -->
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                  <?php echo getMsg('generales.accionCancelar', 'Cancelar'); ?>
                </button>
                <button type="button" class="btn btn-primary" id="btn[Accion]">
                    <i class="bi bi-[icono] me-1"></i><?php echo getMsg('views.[modulo].modal.btnGuardar', 'Guardar'); ?>
                </button>
            </div>
        </div>
    </div>
</div>
```

#### ⚠️ Modal de Confirmación

```html
<div class="modal fade" id="modalConfirmar[Accion]" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i><?php echo getMsg('common.advertenciaTitle', 'Advertencia'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeConfirmar[Accion]" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                  <?php echo getMsg('generales.accionCancelar', 'Cancelar'); ?>
                </button>
                <button type="button" class="btn btn-warning" id="btnConfirmar[Accion]">
                    <i class="bi bi-check me-1"></i><?php echo getMsg('generales.accionConfirmar', 'Confirmar'); ?>
                </button>
            </div>
        </div>
    </div>
</div>
```

#### JavaScript para Modales Estáticos

```javascript
/**
 * Función para mostrar mensajes usando modales estáticos
 * @param {string} mensaje - Mensaje a mostrar
 * @param {string} tipo - Tipo: 'success', 'error', 'warning', 'info'
 * @param {string} pagina - Sufijo de la página (ej: 'Perfil', 'Usuarios')
 */
function mostrarMensaje(mensaje, tipo = 'info', pagina = '') {
    const modalId = `modal${tipo.charAt(0).toUpperCase() + tipo.slice(1)}${pagina}`;
    const mensajeId = `mensaje${tipo.charAt(0).toUpperCase() + tipo.slice(1)}${pagina}`;
    
    const mensajeElement = document.getElementById(mensajeId);
    const modalElement = document.getElementById(modalId);
    
    if (mensajeElement && modalElement) {
        mensajeElement.textContent = mensaje;
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}

/**
 * Función para mostrar modal de formulario
 * @param {string} modalId - ID del modal
 */
function mostrarModal(modalId) {
    const modalElement = document.getElementById(modalId);
    if (modalElement) {
        const modal = new bootstrap.Modal(modalElement);
        modal.show();
    }
}
```

## 📝 Notas Adicionales

1. **Consistencia**: Mantener siempre el mismo patrón visual
2. **Accesibilidad**: Usar atributos `aria-label` y `title` apropiados
3. **Responsividad**: Los modales usan `modal-lg` para mejor legibilidad
4. **Iconografía**: Usar Bootstrap Icons de manera consistente
5. **Colores**: Header del modal siempre `bg-info text-white`
6. **Utilidades Bootstrap**: Preferir utilidades nativas (`d-none`, `h-auto`, etc.) en lugar de redefinirlas
7. **Evitar sobrescrituras globales**: No redefinir `.bg-*` globales; para encabezados de modales usar `.modal-header.bg-*`
8. **Modales**: **SIEMPRE usar modales estáticos** para nuevos desarrollos

---

**Última actualización**: Enero 2025  
**Versión**: 1.1 - Estándares de Modales

## 🧰 Utilidades CSS (UI Utilities)

Para asegurar consistencia y evitar estilos inline, usa las utilidades CSS provistas en `assets/css/ui-utilities.css` junto con utilidades nativas de Bootstrap.

### Tamaños y ajuste
Conjunto aprobado de utilidades en `assets/css/ui-utilities.css` (evitar crear nuevas sin necesidad):
- `max-h-50`, `max-h-60`, `max-h-200`, `max-h-300`: alturas máximas
- `max-w-120`, `max-w-200`: anchos máximos
- `h-auto` (Bootstrap): altura automática
- `obj-contain`: `object-fit: contain` (ideal para logos/imágenes)

Ejemplo — Logo del sistema:
```html
<!-- Antes -->
<img src="..." style="max-height: 50px; max-width: 200px; width: auto; height: auto; object-fit: contain;">

<!-- Después -->
<img src="..." class="max-h-50 max-w-200 h-auto obj-contain">
```

### Visibilidad y display
- `d-none`: ocultar elementos
- `d-inline-block`: mostrar como inline-block (útil para badges o cabeceras estilizadas)

Ejemplo — Mensaje recordatorio:
```html
<!-- Antes -->
<p style="display: none;">Recuerda realizar mantenimiento...</p>

<!-- Después -->
<p class="d-none">Recuerda realizar mantenimiento...</p>
```

### Tipografía
- Usa utilidades nativas de Bootstrap: `small` para texto menor y `fs-*` (escala 1–6) para tamaños tipográficos.
- Colores: `text-dark`, `text-white`, `text-warning`, `text-danger`

### Layout y espaciado
- Contenedores y cajas: `bg-light`, `rounded-3`, `p-3`, `mt-4`, `mb-4`
- Flexbox: `d-flex`, `gap-2`, `align-items-center`, `justify-content-center`
- Alineación de texto: `text-center`

### Elementos de estado/leyenda
- Tamaños fijos: `square-15` (cuadrados de 15px)
- Estados/etiquetas: `bg-warning`, `bg-danger`
- Gradientes: `bg-gradient-blue` (cabeceras destacadas)

Ejemplo — Leyendas de calendario:
```html
<div class="d-flex align-items-center mb-1">
  <span class="square-15 bg-warning rounded-1 me-2"></span>
  <span class="small">Evento programado</span>
</div>
```

## ✅ Buenas prácticas
- Evita estilos inline en vistas; usa utilidades y clases Bootstrap.
- Antes de crear utilidades custom, usa las nativas (`fs-*`, `small`, `py-*`, `px-*`, `overflow-auto`, `bg-*`). Solo añade utilidades en `assets/css/ui-utilities.css` si Bootstrap no las cubre y no duplican funcionalidades.
- Prefiere `small`/`fs-*` para tamaños tipográficos en lugar de clases personalizadas.
- Para imágenes/logos, usa siempre `obj-contain` y limita tamaño con `max-h-*` y `max-w-*`.
- Mantén consistencia visual entre vistas refactorizadas y nuevas.

### Auditoría de acciones (Bitácora)
- No mostrar datos sensibles en mensajes UI (contraseñas, tokens, secretos).
- Alinear mensajes de éxito/error con los eventos registrados en Bitácora.
- Para Menús, las acciones `crear/actualizar/eliminar/obtener` se auditan con `tipo_recurso='menu'`.
- Referencias: ver `README.md` (sección Auditoría) y `docs/CODE_QUALITY_GUIDE.md`.
## Estándares de inclusión de scripts y modularización (Configuración)

- Scripts por vista:
  - `views/configuracion/menus.php` incluye `assets/js/menus.js`.
  - `views/configuracion/menu_roles.php` incluye `assets/js/menu-roles.js`.
  - Comunes globales desde `includes/menu.php`: `assets/js/session-manager.js`, `assets/js/modal-handler.js`, `assets/js/datatables-init.js`.

- Dependencias y colisiones:
  - No se cargan `menus.js` y `menu-roles.js` simultáneamente en una misma página.
  - `actualizarVistaPrevia()` se usa en `menu_roles.php` y su implementación vive en `assets/js/menu-roles.js`.
  - En `assets/js/menus.js`, `actualizarVistaPrevia()` fue removida; usar `actualizarVistaPreviaIcono()` para la vista previa de iconos.

- Recomendación de modularización:
  - No modularizar por ahora para evitar complejidad innecesaria; cada archivo atiende su vista.
  - Modularizar solo si aparecen helpers duplicados con necesidad real de reutilización (p. ej. extraer a `assets/js/ui-preview-utils.js`).
  - Si en el futuro se cargan ambos scripts en una misma vista, usar namespacing para evitar colisiones (`window.Menus`, `window.MenuRoles`) sin modificar atributos `onchange/onclick` del HTML.

- Criterios de decisión:
  - Reutilización comprobada en 2+ módulos antes de extraer utilidades.
  - Mantener compatibilidad con eventos inline del HTML si se mueven funciones.
  - Priorizar claridad y mantenimiento sobre abstracciones prematuras.
## Color del menú lateral

- Fuente de verdad: `\$systemConfig['color_menu']`.
- Constante de conveniencia: `APP_COLOR_MENU` para contextos sin `\$systemConfig` (bootstrap temprano, scripts puntuales).
- No usar `APP_TOPBAR_THEME`; quedó deprecada tras la migración a `color_menu`.
- Los valores permitidos se validan en `controllers/ConfiguracionSistemaController.php`. Usa solo opciones soportadas por el tema del sidebar.