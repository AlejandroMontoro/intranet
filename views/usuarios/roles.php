<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
?>

<!-- roles.php -->
<div class="container-fluid mt-4">
    <div class="row">
        <div class="col-12">
            <div class="page-header">
                <div class="page-header-left">
                    <h2 class="mb-0 me-2"><i class="bi bi-shield-check"></i> Gestión de Roles</h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalRoles" title="¿Qué puedes hacer aquí?">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                    <button class="btn btn-primary" onclick="nuevoRol()">
                        <i class="bi bi-plus-circle"></i> Nuevo Rol
                    </button>
                </div>
            </div>
            
            <p class="text-muted mb-4">Administra los roles del sistema y controla los menús de acceso de los usuarios.</p>

                <!-- Lista de roles -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Roles del Sistema</h5>
                    </div>
                    <div class="card-body">
                        <div id="tablaRoles">
                            <div class="text-center my-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Cargando...</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>


            </div>
        </div>
    </div>

    <!-- Modal para nuevo/editar rol -->
    <div class="modal fade" id="modalRol" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalRolTitle" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalRolTitle">Nuevo Rol</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formRol">
                    <div class="modal-body">
                        <input type="hidden" id="rolId" name="id">
                        
                        <div class="mb-3">
                            <label for="rolNombre" class="form-label">Nombre del Rol <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rolNombre" name="nombre" required minlength="3" maxlength="50" pattern="[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+">
                            <div class="invalid-feedback">El nombre del rol es obligatorio (3-50 caracteres, solo letras)</div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="rolDescripcion" class="form-label">Descripción</label>
                            <textarea class="form-control" id="rolDescripcion" name="descripcion" rows="3" maxlength="255"></textarea>
                            <div class="invalid-feedback">La descripción no puede exceder 255 caracteres</div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="rolActivo" name="activo" checked>
                                <label class="form-check-label" for="rolActivo">
                                    Rol activo
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i>Cancelar
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm px-4" id="btnGuardarRol">
                            <i class="bi bi-save me-1"></i>Guardar
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Modal de confirmación para eliminar -->
    <div class="modal fade" id="modalEliminarRol" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalEliminarRolTitle" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="modalEliminarRolTitle">
                        <i class="bi bi-exclamation-triangle"></i> Confirmar Eliminación
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>¿Está seguro que desea eliminar el rol <strong id="nombreRolEliminar"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        Esta acción no se puede deshacer. Los usuarios asignados a este rol perderán acceso a sus menús.
                    </div>
                    <input type="hidden" id="idRolEliminar">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cancelar
                    </button>
                    <button type="button" class="btn btn-danger btn-sm px-4" id="btnConfirmarEliminar">
                        <i class="bi bi-trash me-1"></i>Eliminar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para ver usuarios del rol -->
    <div class="modal fade" id="modalUsuariosRol" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="modalUsuariosRolTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="modalUsuariosRolTitle">
                        <i class="bi bi-people"></i> Usuarios del Rol: <span id="nombreRolUsuarios"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow: auto;">
                    <table id="tablaUsuariosRol" class="table table-striped table-hover table-bordered w-100">
                        <thead class="table-light">
                            <tr>
                                <th>Nombre</th>
                                <th>Correo</th>
                                <th>Estatus</th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Filas generadas dinámicamente -->
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal de Información -->
    <div class="modal fade" id="infoModalRoles" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalRolesLabel">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="infoModalRolesLabel">
                        <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row">
                        <div class="col-12">
                            <h6 class="text-info mb-3"><i class="bi bi-shield-lock me-2"></i>Funcionalidades disponibles:</h6>
                            <ul class="list-unstyled">
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Visualizar todos los roles del sistema y sus características</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Consultar estadísticas de usuarios asignados por rol</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Revisar los menús asignados a cada rol</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Analizar la distribución de roles en el sistema</li>
                                <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Crear nuevos roles con menús personalizados</li>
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
    window.BASE_URL = '<?php echo BASE_URL; ?>';
</script>

<!-- Script específico de roles -->
<script src="<?php echo BASE_URL; ?>assets/js/roles.js"></script>
<!-- Script para modales de información -->