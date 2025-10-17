<?php
require_once '../../config/config.php';
checkMaintenanceMode();
?>

<style>
    .menu-select option[data-tipo="submenu"] {
        padding-left: 20px;
        font-style: italic;
        color: #6c757d;
    }
    
    .menu-select option[data-tipo="menu"] {
        font-weight: bold;
        color: #212529;
    }
    
    #vistaPrevia {
        animation: fadeIn 0.3s ease-in;
    }
    
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-10px); }
        to { opacity: 1; transform: translateY(0); }
    }
</style>

<!-- menu_roles.php -->
<div class="container-fluid mt-4">
    <div class="page-header">
        <div class="page-header-left">
            <h2 class="mb-0 me-2"><i class="bi bi-diagram-3"></i> Gestión de Roles y Menús</h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalRoleMenus" title="¿Qué puedes hacer aquí?">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button type="button" class="btn btn-primary" onclick="abrirModalAsignacion()">
                <i class="bi bi-plus-circle"></i> Nueva Asignación
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4">Administra las asignaciones de menús a roles del sistema. Controla qué opciones del menú pueden ver y acceder los diferentes roles de usuarios.</p>

    <!-- Controles -->
    <div class="mb-3 d-flex justify-content-end align-items-center gap-2">
        <select class="form-select form-select-sm" style="width: auto;" id="filtroRol" onchange="aplicarFiltros()">
            <option value="">Todos los roles</option>
        </select>
        <select class="form-select form-select-sm" style="width: auto;" id="filtroMenu" onchange="aplicarFiltros()">
            <option value="">Todos los menús</option>
        </select>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="limpiarFiltros()">
            <i class="bi bi-x-circle"></i>
        </button>
    </div>

    <!-- Lista de asignaciones -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Asignaciones de Roles y Menús</h5>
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
                    
                    <div id="vistaPrevia" class="alert alert-info d-none">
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
    <div class="modal-dialog modal-dialog-centered" style="max-width: 400px;">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    Confirmar Eliminación
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-2">¿Estás seguro de que deseas eliminar esta asignación?</p>
                <small class="text-muted">Esta acción no se puede deshacer.</small>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0">
                <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i>Cancelar
                </button>
                <button type="button" class="btn btn-warning btn-sm px-4" onclick="confirmarEliminacion()">
                    <i class="bi bi-check-circle me-1"></i>Aceptar
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // Variable global para BASE_URL
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>

<!-- Modal de Información -->
<div class="modal fade" id="infoModalRoleMenus" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalRoleMenusLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalRoleMenusLabel">
                    <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-info mb-3"><i class="bi bi-diagram-3 me-2"></i>Funcionalidades disponibles:</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Asignar menús específicos a roles de usuario</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Controlar el acceso a diferentes secciones del sistema</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Visualizar todas las asignaciones actuales</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Eliminar asignaciones cuando sea necesario</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar asignaciones por rol o menú</li>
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