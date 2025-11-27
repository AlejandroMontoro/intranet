<?php
// Vista: Bitácora de usuarios
require_once __DIR__ . '/../../config/config.php';

// Verificar modo mantenimiento
checkMaintenanceMode();

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

$systemConfig = getSystemConfig();
?>

<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-3">
                <div class="page-header-left d-flex align-items-center gap-2">
                    <h2 class="mb-0"><i class="bi bi-journal-text"></i> <?php echo getMsg('views.usuarios.bitacora.pageTitle'); ?></h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalBitacora" title="<?php echo getMsg('views.usuarios.bitacora.info.title'); ?>">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                </div>
            </div>

            <p class="text-muted"><?php echo getMsg('views.usuarios.bitacora.subheader'); ?></p>

            <!-- Filtros (panel compacto visible) -->
            <div class="card card-compact mb-2">
                <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 d-flex align-items-center gap-2"><?php echo getMsg('views.usuarios.bitacora.filtersTitle'); ?> <span id="bitacoraFiltrosActivos" class="badge bg-secondary" style="display:none">0</span></h6>
                    </div>
                <div class="card-body py-2 px-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroUsuario" class="form-label"><?php echo getMsg('views.usuarios.bitacora.filters.usuario'); ?></label>
                            <input type="number" min="1" class="form-control form-control-sm" id="filtroUsuario" placeholder="<?php echo getMsg('views.usuarios.bitacora.filters.usuarioPlaceholder'); ?>" title="<?php echo getMsg('views.usuarios.bitacora.filters.usuarioTitle'); ?>">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroEstado" class="form-label"><?php echo getMsg('views.usuarios.bitacora.filters.estado'); ?></label>
                            <select class="form-select form-select-sm" id="filtroEstado">
                                <option value=""><?php echo getMsg('views.usuarios.bitacora.filters.estadoTodos'); ?></option>
                                <option value="exito"><?php echo getMsg('views.usuarios.bitacora.filters.estadoExito'); ?></option>
                                <option value="error"><?php echo getMsg('views.usuarios.bitacora.filters.estadoError'); ?></option>
                                <option value="denegado"><?php echo getMsg('views.usuarios.bitacora.filters.estadoDenegado'); ?></option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroFechaInicio" class="form-label"><?php echo getMsg('views.usuarios.bitacora.filters.fechaInicio'); ?></label>
                            <input type="datetime-local" class="form-control form-control-sm" id="filtroFechaInicio">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroFechaFin" class="form-label"><?php echo getMsg('views.usuarios.bitacora.filters.fechaFin'); ?></label>
                            <input type="datetime-local" class="form-control form-control-sm" id="filtroFechaFin">
                        </div>
                        <div class="col-12 d-flex gap-2 justify-content-start">
                            <button class="btn btn-primary btn-sm" id="btnAplicarFiltros"><i class="bi bi-funnel me-1"></i><?php echo getMsg('views.usuarios.bitacora.filters.btnAplicar'); ?></button>
                            <button class="btn btn-outline-secondary btn-sm" id="btnLimpiarFiltros"><i class="bi bi-eraser me-1"></i><?php echo getMsg('views.usuarios.bitacora.filters.btnLimpiar'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla Bitácora -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0"><?php echo getMsg('views.usuarios.bitacora.tablaTitle'); ?></h5>
                </div>
                <div class="card-body">
                    <div id="tablaBitacoraUsuarios">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden"><?php echo getMsg('views.usuarios.bitacora.loadingAria'); ?></span>
                            </div>
                            <p class="mt-2 text-muted"><?php echo getMsg('views.usuarios.bitacora.loadingEventsText'); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

    <!-- Modal de Información Bitácora -->
    <div class="modal fade" id="infoModalBitacora" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalBitacoraLabel">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="infoModalBitacoraLabel">
                        <i class="bi bi-info-circle me-2"></i><?php echo getMsg('views.usuarios.bitacora.info.title'); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php echo getMsg('views.usuarios.bitacora.info.contentHtml'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('views.usuarios.bitacora.info.btnEntendido'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

<script src="<?php echo BASE_URL; ?>assets/js/bitacora-usuarios.js<?php echo (defined('APP_DEBUG') && APP_DEBUG) ? ('?v=' . time()) : ''; ?>"></script>