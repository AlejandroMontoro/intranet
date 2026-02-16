<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
?>

<!-- styles moved to assets/css/ui-utilities.css -->

<!-- menu_roles.php -->
<div class="container-fluid mt-4">
    <div class="page-header">
        <div class="page-header-left">
            <h2 class="mb-0 me-2"><i class="bi bi-diagram-3"></i> Asignación de Menús a Roles</h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalRoleMenus" title="Información">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button type="button" class="btn btn-primary" onclick="abrirModalAsignacion()">
                <i class="bi bi-plus-circle"></i> Nueva Asignación
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4">Gestiona los accesos de cada rol a los menús del sistema.</p>

    <!-- Controles -->
    <div class="mb-3 d-flex justify-content-end align-items-center gap-2">
        <select class="form-select form-select-sm w-auto" id="filtroRol" onchange="aplicarFiltros()">
            <option value="">Todos los roles</option>
        </select>
        <select class="form-select form-select-sm w-auto" id="filtroMenu" onchange="aplicarFiltros()">
            <option value="">Todos los menús</option>
        </select>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="limpiarFiltros()">
            <i class="bi bi-x-circle"></i>
        </button>
    </div>

    <!-- Lista de asignaciones -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Asignaciones Existentes</h5>
        </div>
        <div class="card-body">
            <!-- Tabla de asignaciones -->
            <div id="tablaAsignaciones">
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal para nueva asignación -->
<div class="modal fade" id="modalAsignacion" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalAsignacionTitle" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content" id="modalContent">
            <div class="modal-header">
                <h5 class="modal-title">Nueva Asignación</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAsignacion" onsubmit="guardarAsignacion(event)">
                <div class="modal-body">
                    <div id="alertAsignacion" class="alert d-none" role="alert"></div>
                    
                    <div class="mb-3">
                        <label for="selectRol" class="form-label">Rol</label>
                        <select class="form-select" id="selectRol" name="rol_id" required onchange="actualizarVistaPrevia(this)">
                            <option value="">Seleccionar rol...</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="selectMenu" class="form-label">Menú</label>
                        <select class="form-select menu-select" id="selectMenu" name="menu_id" required onchange="actualizarVistaPrevia(this)">
                            <option value="">Seleccionar menú...</option>
                        </select>
                        <div class="form-text">Los submenús se muestran con "└─" precedidos del menú padre</div>
                    </div>
                    
                    <div id="vistaPrevia" class="alert alert-info d-none fade-in">
                        <h6>Vista previa de la asignación:</h6>
                        <p id="previewText" class="mb-0"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i>Guardar Asignación
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal de confirmación de eliminación -->
<div class="modal fade" id="modalEliminar" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Eliminar Asignación
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-2">¿Estás seguro de eliminar esta asignación?</p>
                <small class="text-muted">El rol perderá el acceso a este menú inmediatamente.</small>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0">
                <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-warning btn-sm px-4" onclick="confirmarEliminacion()">
                    <i class="bi bi-check-circle me-1"></i>Eliminar
                </button>
            </div>
        </div>
    </div>
</div>

<!-- BASE_URL provisto por el contenedor includes/menu.php -->

<!-- Modal de Información -->
<div class="modal fade" id="infoModalRoleMenus" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalRoleMenusLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalRoleMenusLabel">
                    <i class="bi bi-info-circle me-2"></i>Información
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <p>En esta sección puede asignar qué menús son visibles para cada rol.</p>
                        <ul>
                            <li>Seleccione un rol y un menú para crear una nueva asignación.</li>
                            <li>Utilice los filtros para buscar asignaciones específicas.</li>
                            <li>Puede eliminar asignaciones existentes.</li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Entendido
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/menu-roles.js"></script>
<!-- Script para modales de información -->