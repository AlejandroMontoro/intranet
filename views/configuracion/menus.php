<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
?>

<!-- menus.php -->
<div class="container-fluid mt-4">
    <div class="page-header">
        <div class="page-header-left">
            <h2 class="mb-0 me-2"><i class="bi bi-gear"></i> Gestión de Menús</h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalMenus" title="Información de la página">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button class="btn btn-primary" onclick="abrirModal()">
                <i class="bi bi-plus-circle"></i> Nuevo Menú
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4">Configura la estructura del menú del sistema</p>

    <!-- Lista de menús -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Lista de Menús</h5>
        </div>
        <div class="card-body">
            <div id="tablaMenus">
                <div class="text-center my-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Cargando...</span>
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
                <h5 class="modal-title">Nuevo Menú</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="formMenu" onsubmit="guardarMenu(event)">
                <div class="modal-body">
                    <div id="alertMenu" class="alert d-none" role="alert"></div>
                    <div class="mb-3">
                        <label for="nombreMenu" class="form-label">Nombre del Menú</label>
                        <input type="text" class="form-control" id="nombreMenu" name="nombre" required maxlength="50" oninput="actualizarVistaPreviaMenu()">
                    </div>
                    <div class="mb-3">
                        <label for="tipoMenu" class="form-label">Tipo de Menú</label>
                        <select class="form-select" id="tipoMenu" name="tipo" required onchange="toggleMenuPadre(); actualizarVistaPreviaMenu()">
                            <option value="">-- Seleccionar Tipo --</option>
                            <option value="principal">Menú Principal</option>
                            <option value="submenu">Submenú</option>
                        </select>
                    </div>
                    <div class="mb-3" id="grupoPadreMenu">
                        <label for="menuPadre" class="form-label">Menú Padre</label>
                        <select class="form-select" id="menuPadre" name="menu_padre_id" data-current-parent="" onchange="validarMenuPadre(); actualizarVistaPreviaMenu()">
                            <option value="">Sin menú padre</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ordenMenu" class="form-label">Orden <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="ordenMenu" name="orden" min="1" max="999" value="1" required oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback">El orden debe ser un número mayor a 0</div>
                    </div>
                    <div class="mb-3">
                        <label for="urlMenu" class="form-label">URL</label>
                        <input type="text" class="form-control" id="urlMenu" name="url" placeholder="views/carpeta/archivo.php" maxlength="255" oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback">La URL no es válida</div>
                    </div>
                    <div class="mb-3">
                        <label for="iconoMenu" class="form-label">Icono</label>
                        <div class="input-group">
                            <input type="text" class="form-control" id="iconoMenu" name="icono" placeholder="Ej: bi bi-house" maxlength="50" oninput="actualizarVistaPreviaMenu()">
                            <button type="button" class="btn btn-outline-secondary" onclick="mostrarSelectorIconos()">
                                <i class="bi bi-grid-3x3-gap"></i> Seleccionar
                            </button>
                        </div>
                        <div class="mt-2">
                            <small class="text-muted">Vista Previa: </small>
                            <span id="previewIcono"></span>
                        </div>
                        
                        <!-- Selector de iconos -->
                        <div id="selectorIconos" class="mt-3 d-none">
                            <div class="border rounded p-3 max-h-300 overflow-auto">
                                <h6 class="mb-3">Seleccionar Icono</h6>
                                <div class="row g-2" id="gridIconos">
                                    <!-- Los iconos se generan dinámicamente -->
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="vistaPreviaMenu" class="d-none">
                        <div class="card">
                            <div class="card-header bg-primary text-white py-2">
                                <h6 class="mb-0"><i class="bi bi-eye me-2"></i>Vista Previa</h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="bg-light border rounded p-3">
                                    <small class="text-muted d-block mb-2">Así se verá en el menú:</small>
                                    <div id="menuPreviewContainer" class="menu-preview-container">
                                        <div id="menuPreviewItem" class="menu-preview-item nav-link text-white d-flex align-items-center">
                                            <i id="previewIcon" class="bi bi-circle me-2"></i>
                                            <span id="previewText" class="small">Nombre del menú</span>
                                            <span id="previewSubmenuIndicator" class="ms-auto d-none">
                                                <i class="bi bi-chevron-down fs-6"></i>
                                            </span>
                                         </div>
                                         <div id="previewSubmenuContainer" class="d-none mt-2 ms-3">
                                            <div class="text-white-50 fs-6 py-1 px-3">
                                                 <i class="bi bi-arrow-return-right me-2"></i>
                                                 <span>Submenú de: <span id="previewParentName">Menú Padre</span></span>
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
                        <i class="bi bi-x-circle me-1"></i>Cancelar
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4">
                        <i class="bi bi-save me-1"></i>Guardar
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
                    <i class="bi bi-info-circle me-2"></i>Información de la página
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <p>Aquí puedes configurar los menús que aparecen en la barra lateral del sistema. Puedes crear menús principales y submenús, asignarles iconos y definir su orden.</p>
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

<!-- BASE_URL provisto por el contenedor includes/menu.php -->
<script src="<?php echo BASE_URL; ?>assets/js/menus.js"></script>
<!-- Script para modales de información -->
