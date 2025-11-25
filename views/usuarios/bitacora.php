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
                    <h2 class="mb-0"><i class="bi bi-journal-text"></i> Bitácora de usuarios</h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalBitacora" title="¿Qué puedes hacer aquí?">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                </div>
            </div>

            <p class="text-muted">Consulta eventos de auditoría asociados a usuarios, autenticación, sesiones y perfil. Filtra por usuario, estado y fechas.</p>

            <!-- Filtros (panel compacto visible) -->
            <div class="card card-compact mb-2">
                <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 d-flex align-items-center gap-2">Filtros <span id="bitacoraFiltrosActivos" class="badge bg-secondary" style="display:none">0</span></h6>
                    </div>
                <div class="card-body py-2 px-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroUsuario" class="form-label">Usuario (ID)</label>
                            <input type="number" min="1" class="form-control form-control-sm" id="filtroUsuario" placeholder="Ej: 12" title="Puedes ingresar el ID exacto del usuario">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroEstado" class="form-label">Estado</label>
                            <select class="form-select form-select-sm" id="filtroEstado">
                                <option value="">Todos</option>
                                <option value="exito">Éxito</option>
                                <option value="error">Error</option>
                                <option value="denegado">Denegado</option>
                            </select>
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroFechaInicio" class="form-label">Fecha inicio</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="filtroFechaInicio">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroFechaFin" class="form-label">Fecha fin</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="filtroFechaFin">
                        </div>
                        <div class="col-12 d-flex gap-2 justify-content-start">
                            <button class="btn btn-primary btn-sm" id="btnAplicarFiltros"><i class="bi bi-funnel me-1"></i>Aplicar</button>
                            <button class="btn btn-outline-secondary btn-sm" id="btnLimpiarFiltros"><i class="bi bi-eraser me-1"></i>Limpiar</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabla Bitácora -->
            <div class="card">
                <div class="card-header">
                    <h5 class="card-title mb-0">Eventos</h5>
                </div>
                <div class="card-body">
                    <div id="tablaBitacoraUsuarios">
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">Cargando...</span>
                            </div>
                            <p class="mt-2 text-muted">Cargando eventos...</p>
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
                        <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-info mb-3"><i class="bi bi-journal-text me-2"></i>Funcionalidades disponibles:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Buscar rápido con la barra de búsqueda de la tabla</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar por <strong>Usuario (ID)</strong>, <strong>Estado</strong> y <strong>rango de fechas</strong></li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Exportar resultados a <strong>CSV</strong> y <strong>Copiar</strong></li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Ordenar por columnas y paginar los resultados</li>
                            </ul>
                            <p class="text-muted small mb-0">Consejo: al escribir el ID de usuario, el filtro se aplica automáticamente.</p>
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

<script src="<?php echo BASE_URL; ?>assets/js/bitacora-usuarios.js?v=<?php echo time(); ?>"></script>