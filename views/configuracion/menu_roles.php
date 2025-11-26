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
            <h2 class="mb-0 me-2"><i class="bi bi-diagram-3"></i> <?php echo getMsg('configuracion.menu_roles.pageTitle'); ?></h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalRoleMenus" title="<?php echo getMsg('configuracion.menu_roles.info.title'); ?>">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button type="button" class="btn btn-primary" onclick="abrirModalAsignacion()">
                <i class="bi bi-plus-circle"></i> <?php echo getMsg('configuracion.menu_roles.newButton'); ?>
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4"><?php echo getMsg('configuracion.menu_roles.subheader'); ?></p>

    <!-- Controles -->
    <div class="mb-3 d-flex justify-content-end align-items-center gap-2">
        <select class="form-select form-select-sm w-auto" id="filtroRol" onchange="aplicarFiltros()">
            <option value=""><?php echo getMsg('configuracion.menu_roles.filters.rolTodos'); ?></option>
        </select>
        <select class="form-select form-select-sm w-auto" id="filtroMenu" onchange="aplicarFiltros()">
            <option value=""><?php echo getMsg('configuracion.menu_roles.filters.menuTodos'); ?></option>
        </select>
        <button type="button" class="btn btn-outline-secondary btn-sm" onclick="limpiarFiltros()">
            <i class="bi bi-x-circle"></i>
        </button>
    </div>

    <!-- Lista de asignaciones -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0"><?php echo getMsg('configuracion.menu_roles.listTitle'); ?></h5>
        </div>
        <div class="card-body">
            <!-- Tabla de asignaciones -->
            <div id="tablaAsignaciones">
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden"><?php echo getMsg('configuracion.menu_roles.loadingAria'); ?></span>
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
                <h5 class="modal-title"><?php echo getMsg('configuracion.menu_roles.modalAsignacion.titleNew'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formAsignacion" onsubmit="guardarAsignacion(event)">
                <div class="modal-body">
                    <div id="alertAsignacion" class="alert d-none" role="alert"></div>
                    
                    <div class="mb-3">
                        <label for="selectRol" class="form-label"><?php echo getMsg('configuracion.menu_roles.modalAsignacion.labelRol'); ?></label>
                        <select class="form-select" id="selectRol" name="rol_id" required onchange="actualizarVistaPrevia(this)">
                            <option value=""><?php echo getMsg('configuracion.menu_roles.modalAsignacion.selectRolPlaceholder'); ?></option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="selectMenu" class="form-label"><?php echo getMsg('configuracion.menu_roles.modalAsignacion.labelMenu'); ?></label>
                        <select class="form-select menu-select" id="selectMenu" name="menu_id" required onchange="actualizarVistaPrevia(this)">
                            <option value=""><?php echo getMsg('configuracion.menu_roles.modalAsignacion.selectMenuPlaceholder'); ?></option>
                        </select>
                        <div class="form-text"><?php echo getMsg('configuracion.menu_roles.modalAsignacion.formTextSubmenus'); ?></div>
                    </div>
                    
                    <div id="vistaPrevia" class="alert alert-info d-none fade-in">
                        <h6><?php echo getMsg('configuracion.menu_roles.modalAsignacion.previewTitle'); ?></h6>
                        <p id="previewText" class="mb-0"></p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('configuracion.menu_roles.modalAsignacion.btnCancelar'); ?>
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i><?php echo getMsg('configuracion.menu_roles.modalAsignacion.btnGuardar'); ?>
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
                    <?php echo getMsg('configuracion.menu_roles.modalEliminar.title'); ?>
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <p class="mb-2"><?php echo getMsg('configuracion.menu_roles.modalEliminar.question'); ?></p>
                <small class="text-muted"><?php echo getMsg('configuracion.menu_roles.modalEliminar.warning'); ?></small>
            </div>
            <div class="modal-footer justify-content-center border-0 pt-0">
                <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i><?php echo getMsg('configuracion.menu_roles.modalEliminar.btnCancelar'); ?>
                </button>
                <button type="button" class="btn btn-warning btn-sm px-4" onclick="confirmarEliminacion()">
                    <i class="bi bi-check-circle me-1"></i><?php echo getMsg('configuracion.menu_roles.modalEliminar.btnAceptar'); ?>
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
                    <i class="bi bi-info-circle me-2"></i><?php echo getMsg('configuracion.menu_roles.info.title'); ?>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <?php echo getMsg('configuracion.menu_roles.info.contentHtml'); ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i><?php echo getMsg('configuracion.menu_roles.info.btnEntendido'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/js/menu-roles.js"></script>
<!-- Script para modales de información -->