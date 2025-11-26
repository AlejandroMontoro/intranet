<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
?>

<!-- menus.php -->
<div class="container-fluid mt-4">
    <div class="page-header">
        <div class="page-header-left">
            <h2 class="mb-0 me-2"><i class="bi bi-gear"></i> <?php echo getMsg('configuracion.menus.pageTitle'); ?></h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalMenus" title="<?php echo getMsg('configuracion.menus.info.title'); ?>">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button class="btn btn-primary" onclick="abrirModal()">
                <i class="bi bi-plus-circle"></i> <?php echo getMsg('configuracion.menus.newButton'); ?>
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4"><?php echo getMsg('configuracion.menus.subheader'); ?></p>

    <!-- Lista de menús -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0"><?php echo getMsg('configuracion.menus.listTitle'); ?></h5>
        </div>
        <div class="card-body">
            <div id="tablaMenus">
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden"><?php echo getMsg('configuracion.menus.loadingAria'); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal -->
<div class="modal fade" id="modalMenu" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalMenuTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content" id="modalContent">
            <div class="modal-header">
                <h5 class="modal-title"><?php echo getMsg('configuracion.menus.modal.titleNew'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formMenu" onsubmit="guardarMenu(event)">
                <div class="modal-body">
                    <div id="alertMenu" class="alert d-none" role="alert"></div>
                    <div class="mb-3">
                        <label for="nombreMenu" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelNombreMenu'); ?></label>
                        <input type="text" class="form-control" id="nombreMenu" name="nombre" required maxlength="50" oninput="actualizarVistaPreviaMenu()">
                    </div>
                    <div class="mb-3">
                        <label for="tipoMenu" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelTipo'); ?></label>
                        <select class="form-select" id="tipoMenu" name="tipo" required onchange="toggleMenuPadre(); actualizarVistaPreviaMenu()">
                            <option value=""><?php echo getMsg('configuracion.menus.modal.tipoSeleccionar'); ?></option>
                            <option value="principal"><?php echo getMsg('configuracion.menus.modal.tipoPrincipal'); ?></option>
                            <option value="submenu"><?php echo getMsg('configuracion.menus.modal.tipoSubmenu'); ?></option>
                        </select>
                    </div>
                    <div class="mb-3" id="grupoPadreMenu">
                        <label for="menuPadre" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelMenuPadre'); ?></label>
                        <select class="form-select" id="menuPadre" name="menu_padre_id" data-current-parent="" onchange="validarMenuPadre(); actualizarVistaPreviaMenu()">
                            <option value=""><?php echo getMsg('configuracion.menus.modal.menuPadreSin'); ?></option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ordenMenu" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelOrden'); ?> <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="ordenMenu" name="orden" min="1" max="999" value="1" required oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback"><?php echo getMsg('configuracion.menus.modal.invalidOrden'); ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="urlMenu" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelUrl'); ?></label>
                        <input type="text" class="form-control" id="urlMenu" name="url" placeholder="<?php echo getMsg('configuracion.menus.modal.urlPlaceholder'); ?>" maxlength="255" oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback"><?php echo getMsg('configuracion.menus.modal.invalidUrl'); ?></div>
                    </div>
                    <div class="mb-3">
                        <label for="iconoMenu" class="form-label"><?php echo getMsg('configuracion.menus.modal.labelIcono'); ?></label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="iconoMenu" name="icono" placeholder="Ej: bi bi-house" maxlength="50" oninput="actualizarVistaPreviaMenu()">
                            <button type="button" class="btn btn-outline-secondary" onclick="mostrarSelectorIconos()">
                                <i class="bi bi-grid-3x3-gap"></i> <?php echo getMsg('configuracion.menus.modal.btnSeleccionarIcono'); ?>
                            </button>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted"><?php echo getMsg('configuracion.menus.modal.preview.title'); ?>: </small>
                            <span id="previewIcono"></span>
                        </div>
                        
                        <!-- Selector de iconos -->
                        <div id="selectorIconos" class="mt-3 d-none">
                            <div class="border rounded p-3 max-h-300 overflow-auto">
                                <h6 class="mb-3"><?php echo getMsg('configuracion.menus.modal.selectorIconosTitle'); ?></h6>
                                <div class="row g-2" id="gridIconos">
                                    <!-- Los iconos se generan dinámicamente -->
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="vistaPreviaMenu" class="d-none">
                        <div class="card">
                            <div class="card-header bg-primary text-white py-2">
                                <h6 class="mb-0"><i class="bi bi-eye me-2"></i><?php echo getMsg('configuracion.menus.modal.preview.title'); ?></h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="bg-light border rounded p-3">
                                    <small class="text-muted d-block mb-2"><?php echo getMsg('configuracion.menus.modal.preview.howItLooks'); ?></small>
                                    <div id="menuPreviewContainer" class="menu-preview-container">
                                        <div id="menuPreviewItem" class="menu-preview-item nav-link text-white d-flex align-items-center">
                                            <i id="previewIcon" class="bi bi-circle me-2"></i>
                                            <span id="previewText" class="small"><?php echo getMsg('configuracion.menus.modal.preview.nombreDefault'); ?></span>
                                            <span id="previewSubmenuIndicator" class="ms-auto d-none">
                                                <i class="bi bi-chevron-down fs-6"></i>
                                            </span>
                                         </div>
                                         <div id="previewSubmenuContainer" class="d-none mt-2 ms-3">
                                            <div class="text-white-50 fs-6 py-1 px-3">
                                                 <i class="bi bi-arrow-return-right me-2"></i>
                                                 <span><?php echo getMsg('configuracion.menus.modal.preview.submenuDePrefix'); ?> <span id="previewParentName"><?php echo getMsg('configuracion.menus.modal.preview.submenuPadreDefault'); ?></span></span>
                                             </div>
                                         </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('configuracion.menus.modal.btnCancelar'); ?>
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i><?php echo getMsg('configuracion.menus.modal.btnGuardar'); ?>
                    </button>
                </div>
            </form>
            <!-- Contenido cargado dinámicamente -->
        </div>
    </div>
</div>

<!-- BASE_URL provisto por el contenedor includes/menu.php -->

<!-- Modal de Información -->
<div class="modal fade" id="infoModalMenus" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalMenusLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalMenusLabel">
                    <i class="bi bi-info-circle me-2"></i><?php echo getMsg('configuracion.menus.info.title'); ?>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <?php echo getMsg('configuracion.menus.info.contentHtml'); ?>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                    <i class="bi bi-x-circle me-1"></i><?php echo getMsg('configuracion.menus.info.btnEntendido'); ?>
                </button>
            </div>
        </div>
    </div>
</div>

<!-- BASE_URL provisto por el contenedor includes/menu.php -->
<script src="<?php echo BASE_URL; ?>assets/js/menus.js"></script>
<!-- Script para modales de información -->
