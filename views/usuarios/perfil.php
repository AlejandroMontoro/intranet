<?php
// Esta vista se carga dentro del contenedor principal menu.php
// Configuración del sistema (rutas basadas en __DIR__)
require_once __DIR__ . '/../../config/config.php';
// Utilidades de avatar: colores e iniciales
require_once __DIR__ . '/../../helpers/AvatarHelper.php';
// Render HTML de avatares locales
require_once __DIR__ . '/../../includes/AvatarRender.php';

// Verificar modo mantenimiento
checkMaintenanceMode();

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

$systemConfig = getSystemConfig();
$userData = $_SESSION['user_data'] ?? null;

if (!$userData) {
    echo '<div class="alert alert-danger">' . getMsg('views.usuarios.perfil.errorUserData') . '</div>';
    exit();
}
?>

<!-- Contenido de la página de perfil -->
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="page-header">
                <div class="page-header-left">
                    <h2 class="mb-0 me-2"><i class="bi bi-person-circle"></i> <?php echo getMsg('views.usuarios.perfil.pageTitle'); ?></h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalPerfil" title="<?php echo getMsg('configuracion.menus.info.title'); ?>">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                </div>
            </div>
            
            <p class="text-muted mb-4"><?php echo getMsg('views.usuarios.perfil.subheader'); ?></p>

            <div class="row">
                <!-- Información Personal -->
                <div class="col-lg-8">
                    <div class="card mb-3">
                        <div class="card-header d-flex justify-content-between align-items-center flex-wrap py-2">
                            <div class="d-flex align-items-center gap-2">
                                <h6 class="mb-0"><i class="bi bi-person-badge me-2"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.title'); ?></h6>
                                <small id="editBadge" class="text-info d-none">
                                    <?php echo getMsg('views.usuarios.perfil.personalInfo.editAlertHtml'); ?>
                                </small>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <div id="editActions" class="d-none d-flex gap-2">
                                    <button type="button" class="btn btn-success btn-sm" id="btnGuardarPerfil">
                                        <i class="bi bi-check-lg me-1"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.btnGuardar'); ?>
                                    </button>
                                    <button type="button" class="btn btn-secondary btn-sm" id="btnCancelarEdicion">
                                        <i class="bi bi-x-lg me-1"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.btnCancelar'); ?>
                                    </button>
                                </div>
                                <button type="button" class="btn btn-outline-primary btn-sm" id="btnEditarPerfil">
                                    <i class="bi bi-pencil me-1"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.btnEditar'); ?>
                                </button>
                            </div>
                        </div>
                        <div class="card-body py-3">
                            <form id="formPerfil">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label class="form-label small"><?php echo getMsg('views.usuarios.perfil.personalInfo.nombresLabel'); ?></label>
                                            <p class="form-control-plaintext fw-semibold small mb-0"><?php echo htmlspecialchars($userData['nombres'] ?? getMsg('common.noDisponible')); ?></p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label class="form-label small"><?php echo getMsg('views.usuarios.perfil.personalInfo.apellidosLabel'); ?></label>
                                            <p class="form-control-plaintext fw-semibold small mb-0"><?php echo htmlspecialchars($userData['apellidos'] ?? getMsg('common.noDisponible')); ?></p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label for="email" class="form-label small">
                                                <?php echo getMsg('views.usuarios.perfil.personalInfo.correoLabel'); ?> 
                                                <span class="text-primary">
                                                    <i class="bi bi-pencil-square fs-6"></i>
                                                    <small><?php echo getMsg('views.usuarios.perfil.personalInfo.correoEditableHint'); ?></small>
                                                </span>
                                            </label>
                                            <input type="email" class="form-control form-control-sm" id="email" name="email" 
                                                   value="<?php echo htmlspecialchars($userData['email'] ?? ''); ?>" readonly>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label class="form-label small"><?php echo getMsg('views.usuarios.perfil.personalInfo.rolLabel'); ?></label>
                                            <p class="form-control-plaintext fw-semibold small mb-0">
                                                <span class="badge bg-primary"><?php echo htmlspecialchars($userData['nombre_rol'] ?? getMsg('views.usuarios.perfil.personalInfo.rolNoAsignado')); ?></span>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label class="form-label small">
                                                <i class="bi bi-calendar-plus me-1"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.fechaRegistroLabel'); ?>
                                            </label>
                                            <p class="form-control-plaintext fw-semibold text-muted small mb-0">
                    <?php echo isset($userData['fecha_creacion']) ? date('Y-m-d H:i', strtotime($userData['fecha_creacion'])) : getMsg('common.noDisponible'); ?>
                                            </p>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label class="form-label small">
                                                <i class="bi bi-clock-history me-1"></i><?php echo getMsg('views.usuarios.perfil.personalInfo.ultimoAccesoLabel'); ?>
                                            </label>
                                            <p class="form-control-plaintext fw-semibold text-muted small mb-0">
                    <?php echo isset($userData['ultimo_login']) ? date('Y-m-d H:i', strtotime($userData['ultimo_login'])) : getMsg('common.noDisponible'); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <!-- Controles de edición moved al encabezado para evitar expansión -->
                            </form>
                        </div>
                    </div>

                    <!-- Cambio de Contraseña (movido a fila inferior para alinear con Actividad) -->
                </div>

                <!-- Panel Lateral -->
                <div class="col-lg-4">
                    <!-- Avatar y Resumen -->
                    <div class="card mb-3">
                        <div class="card-body text-center py-3">
                            <div class="mb-2">
                                <?php 
                                if (function_exists('renderUserAvatar')) {
                                    echo renderUserAvatar(80);
                                } else {
                                    // Fallback si la función no está disponible
                                    $iniciales = '';
                                    if (isset($userData['nombres']) && isset($userData['apellidos'])) {
                                        $iniciales = strtoupper(substr($userData['nombres'], 0, 1) . substr($userData['apellidos'], 0, 1));
                                    }
                                    echo '<div class="avatar-circle-large bg-primary text-white d-flex align-items-center justify-content-center mx-auto">' . $iniciales . '</div>';
                                }
                                ?>
                            </div>
                            <h6 class="card-title mb-1"><?php echo htmlspecialchars(($userData['nombres'] ?? '') . ' ' . ($userData['apellidos'] ?? '')); ?></h6>
                            <p class="text-muted small mb-2"><?php echo htmlspecialchars($userData['nombre_rol'] ?? getMsg('common.usuarioDefaultRole')); ?></p>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <small class="mb-0 fw-semibold"><?php echo getMsg('views.usuarios.perfil.sidebar.estatusLabel'); ?></small>
                                        <br><span class="badge bg-success"><?php echo getMsg('views.usuarios.perfil.sidebar.activoText'); ?></span>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <small class="mb-0 fw-semibold"><?php echo getMsg('views.usuarios.perfil.sidebar.idUsuarioLabel'); ?></small>
                                    <br><small class="text-muted"><?php echo htmlspecialchars($userData['id_usuario'] ?? 'N/A'); ?></small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Actividad Reciente (movida a fila inferior para alinear con Seguridad) -->

                </div>
            </div>

            <!-- Fila 2: Seguridad y Actividad Reciente alineadas -->
            <div class="row align-items-stretch">
                <div class="col-lg-8 d-flex">
                    <!-- Cambio de Contraseña -->
                    <div class="card mb-3 flex-fill" id="cardSeguridad">
                        <div class="card-header py-2">
                            <h6 class="mb-0"><i class="bi bi-shield-lock me-2"></i><?php echo getMsg('views.usuarios.perfil.seguridad.title'); ?></h6>
                        </div>
                        <div class="card-body py-3">
                            <form id="formPassword">
                                <div class="row">
                                    <div class="col-md-12">
                                        <div class="mb-2">
                                            <label for="passwordActual" class="form-label small"><?php echo getMsg('views.usuarios.perfil.seguridad.passwordActualLabel'); ?></label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control" id="passwordActual" name="passwordActual" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('passwordActual')">
                                                    <i class="bi bi-eye" id="iconPasswordActual"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label for="passwordNueva" class="form-label small"><?php echo getMsg('views.usuarios.perfil.seguridad.passwordNuevaLabel'); ?></label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control" id="passwordNueva" name="passwordNueva" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('passwordNueva')">
                                                    <i class="bi bi-eye" id="iconPasswordNueva"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-2">
                                            <label for="passwordConfirmar" class="form-label small"><?php echo getMsg('views.usuarios.perfil.seguridad.passwordConfirmarLabel'); ?></label>
                                            <div class="input-group input-group-sm">
                                                <input type="password" class="form-control" id="passwordConfirmar" name="passwordConfirmar" required>
                                                <button class="btn btn-outline-secondary" type="button" onclick="togglePassword('passwordConfirmar')">
                                                    <i class="bi bi-eye" id="iconPasswordConfirmar"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <button type="button" class="btn btn-warning btn-sm" id="btnCambiarPassword">
                                    <i class="bi bi-key me-1"></i><?php echo getMsg('views.usuarios.perfil.seguridad.btnCambiarPassword'); ?>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 d-flex">
                    <!-- Actividad Reciente -->
                    <div class="card mb-3 flex-fill" id="cardActividadReciente">
                        <div class="card-header py-2">
                            <small class="mb-0 fw-semibold"><i class="bi bi-clock-history me-1"></i><?php echo getMsg('views.usuarios.perfil.actividad.title'); ?></small>
                        </div>
                        <div class="card-body py-2 d-flex flex-column">
                            <div class="timeline flex-grow-1" id="actividadRecienteTimeline">
                                <div class="text-muted small"><?php echo getMsg('views.usuarios.perfil.actividad.loading'); ?></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Información -->
<div class="modal fade" id="infoModalPerfil" tabindex="-1">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i><?php echo getMsg('views.usuarios.perfil.info.title'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <?php echo getMsg('views.usuarios.perfil.info.contentHtml'); ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal"><?php echo getMsg('common.cerrar'); ?></button>
            </div>
        </div>
    </div>
</div>

<style>
.timeline {
    position: relative;
    /* Aumentar espacio a la izquierda para contener línea y marcador dentro del card */
    padding-left: 40px;
    padding-right: 12px; /* espacio para que el scrollbar no tape el contenido */
    /* Scroll interno del timeline para que el card no se extienda */
    flex: 1 1 auto;
    min-height: 0; /* necesario en contenedores flex para permitir overflow */
    max-height: 240px; /* límite visual para mantener la proporción */
    overflow-y: auto;
    -webkit-overflow-scrolling: touch; /* suaviza en móviles */
}

/* Asegurar que el body del card permita el scroll del hijo en flex */
#cardActividadReciente .card-body {
    min-height: 0;
}

.timeline-item {
    position: relative;
    /* Dejar espacio para el marcador sin usar offsets negativos */
    padding-left: 24px;
    margin-bottom: 12px;
}

.timeline-item:last-child {
    margin-bottom: 0;
}

.timeline-marker {
    position: absolute;
    /* Ubicar el marcador dentro del contenedor del item para evitar recortes */
    left: 0;
    top: 3px;
    width: 10px;
    height: 10px;
    border-radius: 50%;
    border: 2px solid #fff;
    box-shadow: 0 0 0 2px #dee2e6;
}

.timeline::before {
    content: '';
    position: absolute;
    /* Posicionar la línea dentro del contenedor evitando recortes por bordes del card */
    left: 14px;
    top: 0;
    bottom: 0;
    width: 2px;
    background: #dee2e6;
}

.timeline-content small {
    font-size: 0.75rem;
    line-height: 1.2;
    word-break: break-word; /* evitar cortes bruscos por ancho */
}

/* Ajuste responsive: menor altura en pantallas pequeñas */
@media (max-width: 576px) {
    .timeline {
        max-height: 170px;
    }
}

/* Scrollbar fino y discreto (WebKit) */
.timeline::-webkit-scrollbar {
    width: 6px;
}
.timeline::-webkit-scrollbar-track {
    background: transparent;
}
.timeline::-webkit-scrollbar-thumb {
    background-color: rgba(0,0,0,0.2);
    border-radius: 3px;
}
/* Scrollbar fino (Firefox) */
.timeline {
    scrollbar-width: thin; /* Firefox */
    scrollbar-color: rgba(0,0,0,0.2) transparent;
}
</style>

<!-- Modales Estáticos para Mensajes -->
<!-- Modal de Éxito -->
<div class="modal fade no-auto-reset" id="modalExitoPerfil" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title"><i class="bi bi-check-circle me-2"></i><?php echo getMsg('common.exitoTitle'); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeExitoPerfil" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-success" data-bs-dismiss="modal"><?php echo getMsg('common.aceptar'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Error -->
<div class="modal fade no-auto-reset" id="modalErrorPerfil" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i><?php echo getMsg('common.errorTitle'); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeErrorPerfil" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-danger" data-bs-dismiss="modal"><?php echo getMsg('common.aceptar'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Advertencia -->
<div class="modal fade no-auto-reset" id="modalWarningPerfil" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title"><i class="bi bi-exclamation-triangle me-2"></i><?php echo getMsg('common.advertenciaTitle'); ?></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeWarningPerfil" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-warning" data-bs-dismiss="modal"><?php echo getMsg('common.aceptar'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- Modal de Información -->
<div class="modal fade no-auto-reset" id="modalInfoPerfil" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i><?php echo getMsg('common.informacionTitle'); ?></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p id="mensajeInfoPerfil" class="mb-0"></p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-info" data-bs-dismiss="modal"><?php echo getMsg('common.aceptar'); ?></button>
            </div>
        </div>
    </div>
</div>

<!-- BASE_URL provisto por el contenedor includes/menu.php -->

<!-- Utilidades y helpers (incluye standardFetch, ModalHandler, etc.) -->
<script src="<?php echo BASE_URL; ?>assets/js/http-utils.js"></script>
<script src="<?php echo BASE_URL; ?>assets/js/modal-handler.js"></script>

<!-- Script específico de perfil -->
<script src="<?php echo BASE_URL; ?>assets/js/perfil.js?v=<?php echo time(); ?>"></script>
<!-- Script para modales de información -->