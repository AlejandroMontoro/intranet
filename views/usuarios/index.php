<?php
// Esta vista se carga dentro del contenedor principal menu.php
// Carga de configuración con ruta estable basada en __DIR__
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

<!-- Contenido de la página de usuarios -->
<div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="page-header">
                    <div class="page-header-left">
                        <h2 class="mb-0 me-2"><i class="bi bi-person-plus"></i> Gestión de Usuarios</h2>
                        <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalUsers" title="¿Qué puedes hacer aquí?">
                            <i class="bi bi-info-circle fs-5"></i>
                        </button>
                        <button type="button" class="btn btn-primary" onclick="nuevoUsuario()">
                            <i class="bi bi-person-plus me-2"></i>Nuevo Usuario
                        </button>
                    </div>
                </div>
                
                <p class="text-muted mb-4">Administra los usuarios del sistema, controla sus accesos y mantén actualizada la información de cada miembro del equipo.</p>

                <!-- Lista de usuarios -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lista de Usuarios</h5>
                    </div>
                    <div class="card-body">
                        <!-- Contenedor para la tabla de usuarios -->
                        <div id="tablaUsuarios">
                            <!-- La tabla se cargará dinámicamente via JavaScript -->
                            <div class="text-center py-4">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                                <p class="mt-2 text-muted">Cargando usuarios...</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Nuevo/Editar Usuario -->
    <div class="modal fade" id="modalUsuario" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalUsuarioTitle" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalUsuarioTitle">
                        <i class="bi bi-person-plus me-2"></i>Nuevo Usuario
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form id="formUsuario">
                    <div class="modal-body">
                        <input type="hidden" id="usuarioId" name="id">
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuarioIdInput" class="form-label">ID Usuario <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="usuarioIdInput" name="id_usuario" required minlength="3" maxlength="20" pattern="[a-zA-Z0-9_]+">
                                    <div class="form-text">Identificador único del usuario (mínimo 3 caracteres, solo letras, números y guión bajo)</div>
                                    <div class="invalid-feedback">El ID de usuario es obligatorio (3-20 caracteres, solo letras, números y guión bajo)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuarioEmail" class="form-label">Email <span class="text-danger">*</span></label>
                                    <input type="email" class="form-control" id="usuarioEmail" name="email" required maxlength="100">
                                    <div class="invalid-feedback">El email es obligatorio y debe tener un formato válido</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuarioNombres" class="form-label">Nombres <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="usuarioNombres" name="nombres" required minlength="2" maxlength="50" pattern="[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+">
                                    <div class="invalid-feedback">Los nombres son obligatorios (mínimo 2 caracteres, solo letras)</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuarioApellidos" class="form-label">Apellidos <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="usuarioApellidos" name="apellidos" required minlength="2" maxlength="50" pattern="[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+">
                                    <div class="invalid-feedback">Los apellidos son obligatorios (mínimo 2 caracteres, solo letras)</div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6" id="passwordGroup">
                                <div class="mb-3">
                                    <label for="usuarioPassword" class="form-label">Contraseña <span class="text-danger">*</span></label>
                                    <input type="password" class="form-control" id="usuarioPassword" name="password" required maxlength="255">
                                    <div class="invalid-feedback">La contraseña es obligatoria</div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="usuarioEstatus" class="form-label">Estatus</label>
                                    <select class="form-select" id="usuarioEstatus" name="estatus">
                                        <option value="A">Activo</option>
                                        <option value="D">Desactivado</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Sección de cambio de contraseña (solo para edición) -->
                        <div id="passwordChangeSection" class="row d-none">
                            <div class="col-12">
                                <div class="card border-warning mb-3">
                                    <div class="card-header bg-warning bg-opacity-10">
                                        <h6 class="card-title mb-0">
                                            <i class="bi bi-key me-2"></i>Cambiar Contraseña
                                        </h6>
                                    </div>
                                    <div class="card-body">
                                        <div class="form-check mb-3">
                                            <input class="form-check-input" type="checkbox" id="cambiarPassword">
                                            <label class="form-check-label" for="cambiarPassword">
                                                Cambiar contraseña del usuario
                                            </label>
                                        </div>
                                        <div id="nuevaPasswordGroup" class="d-none">
                                            <div class="mb-3">
                                                <label for="nuevaPassword" class="form-label">Nueva Contraseña</label>
                                                <input type="password" class="form-control" id="nuevaPassword" name="nueva_password" maxlength="255">
                                                <div class="form-text">Deja en blanco si no deseas cambiar la contraseña</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Rol del Usuario</label>
                            <div id="usuarioRoles" class="border rounded p-3 max-h-200 overflow-y-auto">
                                <!-- Los roles se cargarán dinámicamente -->
                                <div class="text-center text-muted">
                                    <div class="spinner-border spinner-border-sm" role="status">
                                        <span class="visually-hidden">Cargando roles...</span>
                                    </div>
                                    <p class="mt-2 mb-0">Cargando roles disponibles...</p>
                                </div>
                            </div>
                            <div class="form-text">Selecciona un único rol para el usuario</div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm px-4">
                            <i class="bi bi-save me-1"></i>Guardar Usuario
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>



    <!-- Modal de Información -->
    <div class="modal fade" id="infoModalUsers" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalUsersLabel">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="infoModalUsersLabel">
                        <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-info mb-3"><i class="bi bi-person-plus me-2"></i>Funcionalidades disponibles:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear y gestionar cuentas de usuario del sistema</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Asignar roles a cada usuario y sus menús de acceso</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Monitorear la actividad y último acceso de los usuarios</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Activar o desactivar cuentas según sea necesario</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Filtrar y buscar usuarios por diferentes criterios</li>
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

    <!-- Modal Ver Detalles Usuario -->
    <div class="modal fade" id="modalVerUsuario" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalVerUsuarioTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content border-0 shadow-lg">
                <div class="modal-header bg-gradient bg-info text-white border-0">
                    <h5 class="modal-title fw-bold" id="modalVerUsuarioLabel">
                        <i class="bi bi-person-circle me-2"></i>Detalles del Usuario
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <!-- Sección del perfil -->
                    <div class="row mb-4">
                        <div class="col-md-4">
                            <div class="text-center p-3 bg-light rounded-3">
                                <div id="avatarDetalle" class="avatar-circle-large mx-auto mb-3 shadow-sm"></div>
                                <h5 id="nombreCompletoDetalle" class="mb-2 text-dark"></h5>
                                <p id="emailDetalle" class="text-muted mb-3 small">
                                    <i class="bi bi-envelope me-1"></i><span></span>
                                </p>
                                <div class="d-flex justify-content-center">
                                    <span id="estadoDetalle" class="badge fs-6 px-3 py-2"></span>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-8">
                            <!-- Información del usuario -->
                            <div class="card border-0 bg-light h-100">
                                <div class="card-body">
                                    <h6 class="card-title text-primary mb-3">
                                        <i class="bi bi-info-circle me-2"></i>Información del Usuario
                                    </h6>
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-hash text-muted me-2"></i>
                                                <small class="text-muted fw-bold">ID de Usuario</small>
                                            </div>
                                            <p id="idUsuarioDetalle" class="mb-0 fw-semibold"></p>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-calendar-plus text-muted me-2"></i>
                                                <small class="text-muted fw-bold">Fecha de Registro</small>
                                            </div>
                                            <p id="fechaRegistroDetalle" class="mb-0 fw-semibold"></p>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-clock-history text-muted me-2"></i>
                                                <small class="text-muted fw-bold">Último Acceso</small>
                                            </div>
                                            <p id="ultimoAccesoDetalle" class="mb-0 fw-semibold"></p>
                                        </div>
                                        <div class="col-sm-6">
                                            <div class="d-flex align-items-center mb-2">
                                                <i class="bi bi-activity text-muted me-2"></i>
                                                <small class="text-muted fw-bold">Estatus</small>
                                            </div>
                                            <p id="estadoTextoDetalle" class="mb-0 fw-semibold"></p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Sección de roles -->
                    <div class="card border-0 bg-light">
                        <div class="card-body">
                            <h6 class="card-title text-primary mb-3">
                                <i class="bi bi-shield-check me-2"></i>Roles Asignados
                            </h6>
                            <div id="rolesDetalle" class="d-flex flex-wrap gap-2"></div>
                        </div>
                    </div>

                    <!-- Sección de permisos por rol eliminada -->

                    
                </div>
                <div class="modal-footer border-0 bg-light">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cerrar
                    </button>
                    <button type="button" class="btn btn-primary btn-sm px-4" onclick="editarUsuarioDesdeDetalle()">
                        <i class="bi bi-pencil-square me-1"></i>Editar Usuario
                    </button>
                </div>
            </div>
        </div>
    </div>

<style>
.avatar-circle-large {
    width: 80px !important;
    height: 80px !important;
    border-radius: 50% !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 2rem !important;
    font-weight: bold !important;
    color: white !important;
    text-transform: uppercase !important;
    text-align: center !important;
    line-height: 80px !important;
    font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif !important;
    margin: 0 auto !important;
    padding: 0 !important;
    box-sizing: border-box !important;
    vertical-align: middle !important;
    text-indent: 0 !important;
    letter-spacing: 0 !important;
}
</style>

<script>
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>

<!-- Script específico de usuarios -->
<script src="<?php echo BASE_URL; ?>assets/js/usuarios.js?v=<?php echo time(); ?>"></script>
<!-- Script para modales de información -->