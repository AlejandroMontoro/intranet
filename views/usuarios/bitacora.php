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
                    <h2 class="mb-0"><i class="bi bi-journal-text"></i> Bitácora de Usuarios</h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalBitacora" title="Información">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                </div>
            </div>

            <p class="text-muted">Registro de actividades y eventos del sistema.</p>

            <!-- Filtros (panel compacto visible) -->
            <div class="card card-compact mb-2">
                <div class="card-header py-2 px-3 d-flex align-items-center justify-content-between">
                    <h6 class="mb-0 d-flex align-items-center gap-2">Filtros <span id="bitacoraFiltrosActivos" class="badge bg-secondary" style="display:none">0</span></h6>
                    </div>
                <div class="card-body py-2 px-3">
                    <div class="row g-2 align-items-end">
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroUsuario" class="form-label">Usuario (ID)</label>
                            <input type="number" min="1" class="form-control form-control-sm" id="filtroUsuario" placeholder="ID de Usuario" title="Ingrese el ID del usuario">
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
                            <label for="filtroFechaInicio" class="form-label">Fecha Inicio</label>
                            <input type="datetime-local" class="form-control form-control-sm" id="filtroFechaInicio">
                        </div>
                        <div class="col-md-3 col-sm-6">
                            <label for="filtroFechaFin" class="form-label">Fecha Fin</label>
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
                        <i class="bi bi-info-circle me-2"></i>Información
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>Utiliza los filtros para buscar eventos específicos en la bitácora de usuarios.</p>
                    <ul>
                        <li><strong>Usuario (ID):</strong> Busca por el identificador numérico del usuario.</li>
                        <li><strong>Estado:</strong> Filtra por éxito, error o acceso denegado.</li>
                        <li><strong>Fechas:</strong> Define un rango de fechas para la búsqueda.</li>
                    </ul>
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
        // Configuración específica para la bitácora
    </script>
<script src="<?php echo BASE_URL; ?>assets/js/bitacora-usuarios.js<?php echo (defined('APP_DEBUG') && APP_DEBUG) ? ('?v=' . time()) : ''; ?>"></script>