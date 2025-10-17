<?php
require_once '../../config/config.php';
checkMaintenanceMode();
?>

<!-- menus.php -->
<div class="container-fluid mt-4">
    <div class="page-header">
        <div class="page-header-left">
            <h2 class="mb-0 me-2"><i class="bi bi-gear"></i> Gestión de Menús</h2>
            <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalMenus" title="¿Qué puedes hacer aquí?">
                <i class="bi bi-info-circle fs-5"></i>
            </button>
            <button class="btn btn-primary" onclick="abrirModal()">
                <i class="bi bi-plus-circle"></i> Nuevo Menú
            </button>
        </div>
    </div>
    
    <p class="text-muted mb-4">Administra la estructura de navegación del sistema. Crea, edita y organiza los menús y submenús que verán los usuarios.</p>

    <!-- Lista de menús -->
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Menús del Sistema</h5>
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
    <div class="modal-dialog">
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
                        <label for="tipoMenu" class="form-label">Tipo</label>
                        <select class="form-select" id="tipoMenu" name="tipo" required onchange="actualizarVistaPreviaMenu()">
                            <option value="">Seleccionar tipo...</option>
                            <option value="principal">Principal</option>
                            <option value="submenu">Submenú</option>
                        </select>
                    </div>
                    <div class="mb-3" id="grupoPadreMenu">
                        <label for="menuPadre" class="form-label">Menú Padre</label>
                        <select class="form-select" id="menuPadre" name="menu_padre_id" onchange="actualizarVistaPreviaMenu()">
                            <option value="">Sin menú padre</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="ordenMenu" class="form-label">Orden <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="ordenMenu" name="orden" min="1" max="999" value="1" required oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback">El orden es obligatorio (entre 1 y 999)</div>
                    </div>
                    <div class="mb-3">
                        <label for="urlMenu" class="form-label">URL</label>
                        <input type="text" class="form-control" id="urlMenu" name="url" placeholder="Ej: views/usuarios/index.php" maxlength="255" oninput="actualizarVistaPreviaMenu()">
                        <div class="invalid-feedback">La URL no puede exceder 255 caracteres</div>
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
                            <small class="text-muted">Vista previa: </small>
                            <span id="previewIcono"></span>
                        </div>
                        
                        <!-- Selector de iconos -->
                        <div id="selectorIconos" class="mt-3 d-none">
                            <div class="border rounded p-3" style="max-height: 300px; overflow-y: auto;">
                                <h6 class="mb-3">Iconos comunes:</h6>
                                <div class="row g-2" id="gridIconos">
                                    <!-- Los iconos se generan dinámicamente -->
                                </div>
                            </div>
                        </div>
                    </div>
                    <div id="vistaPreviaMenu" class="d-none">
                        <div class="card">
                            <div class="card-header bg-primary text-white py-2">
                                <h6 class="mb-0"><i class="bi bi-eye me-2"></i>Vista previa</h6>
                            </div>
                            <div class="card-body p-3">
                                <div class="bg-light border rounded p-3" style="background-color: #f8f9fa !important;">
                                    <small class="text-muted d-block mb-2">Cómo se verá en el menú lateral:</small>
                                    <div id="menuPreviewContainer" style="background: #343a40; border-radius: 8px; padding: 12px;">
                                        <div id="menuPreviewItem" class="nav-link text-white d-flex align-items-center" style="padding: 8px 12px; border-radius: 6px; background: rgba(255,255,255,0.1);">
                                            <i id="previewIcon" class="bi bi-circle me-2" style="font-size: 16px;"></i>
                                            <span id="previewText" style="font-size: 14px;">Nombre del menú</span>
                                            <span id="previewSubmenuIndicator" class="ms-auto d-none">
                                                <i class="bi bi-chevron-down" style="font-size: 12px;"></i>
                                            </span>
                                        </div>
                                        <div id="previewSubmenuContainer" class="d-none mt-2 ms-3">
                                            <div class="text-white-50" style="font-size: 12px; padding: 4px 12px;">
                                                <i class="bi bi-arrow-return-right me-2"></i>
                                                <span>Submenú de: <span id="previewParentName">Menú padre</span></span>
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
                        <i class="bi bi-save me-1"></i>Guardar Menú
                    </button>
                </div>
            </form>
            <!-- Contenido cargado dinámicamente -->
        </div>
    </div>
</div>

<script>
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>

<!-- Modal de Información -->
<div class="modal fade" id="infoModalMenus" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalMenusLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalMenusLabel">
                    <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-info mb-3"><i class="bi bi-list-ul me-2"></i>Funcionalidades disponibles:</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear nuevos menús principales y submenús</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Definir iconos y URLs para cada opción de menú</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Establecer el orden de aparición de los elementos</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Organizar la estructura jerárquica de navegación</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Editar o eliminar menús existentes</li>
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

<script>
    // Variable global para BASE_URL
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>
<script src="<?php echo BASE_URL; ?>assets/js/menus.js"></script>
<!-- Script para modales de información -->
