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
                    <h2 class="mb-0 me-2"><i class="bi bi-shield-check"></i> <?php echo getMsg('views.usuarios.roles.pageTitle'); ?></h2>
                    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalRoles" title="<?php echo getMsg('views.usuarios.roles.modal.info.title'); ?>">
                        <i class="bi bi-info-circle fs-5"></i>
                    </button>
                    <button class="btn btn-primary" onclick="nuevoRol()">
                        <i class="bi bi-plus-circle"></i> <?php echo getMsg('views.usuarios.roles.newButton'); ?>
                    </button>
                </div>
            </div>
            
            <p class="text-muted mb-4"><?php echo getMsg('views.usuarios.roles.subheader'); ?></p>

                <!-- Lista de roles -->
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0"><?php echo getMsg('views.usuarios.roles.listTitle'); ?></h5>
                    </div>
                    <div class="card-body">
                        <div id="tablaRoles">
                            <div class="text-center my-5">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden"><?php echo getMsg('views.usuarios.roles.loadingAria'); ?></span>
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
                    <h5 class="modal-title" id="modalRolTitle"><?php echo getMsg('views.usuarios.roles.modal.rol.titleNew'); ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form id="formRol">
                    <div class="modal-body">
                        <input type="hidden" id="rolId" name="id">
                        
                        <div class="mb-3">
                            <label for="rolNombre" class="form-label"><?php echo getMsg('views.usuarios.roles.modal.rol.labelNombre'); ?> <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rolNombre" name="nombre" required minlength="3" maxlength="50" pattern="[a-zA-ZáéíóúÁÉÍÓÚñÑ\s]+">
                            <div class="invalid-feedback"><?php echo getMsg('views.usuarios.roles.modal.rol.invalidNombre'); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="rolDescripcion" class="form-label"><?php echo getMsg('views.usuarios.roles.modal.rol.labelDescripcion'); ?></label>
                            <textarea class="form-control" id="rolDescripcion" name="descripcion" rows="3" maxlength="255"></textarea>
                            <div class="invalid-feedback"><?php echo getMsg('views.usuarios.roles.modal.rol.invalidDescripcion'); ?></div>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="rolActivo" name="activo" checked>
                                <label class="form-check-label" for="rolActivo">
                                    <?php echo getMsg('views.usuarios.roles.modal.rol.labelActivo'); ?>
                                </label>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                            <i class="bi bi-x-circle me-1"></i><?php echo getMsg('views.usuarios.roles.modal.rol.btnCancelar'); ?>
                        </button>
                        <button type="submit" class="btn btn-primary btn-sm px-4" id="btnGuardarRol">
                            <i class="bi bi-save me-1"></i><?php echo getMsg('views.usuarios.roles.modal.rol.btnGuardar'); ?>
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
                        <i class="bi bi-exclamation-triangle"></i> <?php echo getMsg('views.usuarios.roles.modal.eliminar.title'); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p><?php echo getMsg('views.usuarios.roles.modal.eliminar.bodyPrefix'); ?> <strong id="nombreRolEliminar"></strong>?</p>
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle"></i>
                        <?php echo getMsg('views.usuarios.roles.modal.eliminar.warning'); ?>
                    </div>
                    <input type="hidden" id="idRolEliminar">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4 me-2" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('views.usuarios.roles.modal.eliminar.btnCancelar'); ?>
                    </button>
                    <button type="button" class="btn btn-danger btn-sm px-4" id="btnConfirmarEliminar">
                        <i class="bi bi-trash me-1"></i><?php echo getMsg('views.usuarios.roles.modal.eliminar.btnEliminar'); ?>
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
                        <i class="bi bi-people"></i> <?php echo getMsg('views.usuarios.roles.modal.usuariosRol.title'); ?> <span id="nombreRolUsuarios"></span>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" style="max-height: 70vh; overflow: auto;">
                    <table id="tablaUsuariosRol" class="table table-striped table-hover table-bordered w-100">
                        <thead class="table-light">
                            <tr>
                                <th><?php echo getMsg('views.usuarios.roles.modal.usuariosRol.colNombre'); ?></th>
                                <th><?php echo getMsg('views.usuarios.roles.modal.usuariosRol.colCorreo'); ?></th>
                                <th><?php echo getMsg('views.usuarios.roles.modal.usuariosRol.colEstatus'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <!-- Filas generadas dinámicamente -->
                        </tbody>
                    </table>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('views.usuarios.roles.modal.usuariosRol.btnCerrar'); ?>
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
                        <i class="bi bi-info-circle me-2"></i><?php echo getMsg('views.usuarios.roles.modal.info.title'); ?>
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <?php echo getMsg('views.usuarios.roles.modal.info.contentHtml'); ?>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i><?php echo getMsg('views.usuarios.roles.modal.info.btnEntendido'); ?>
                    </button>
                </div>
            </div>
        </div>
    </div>

<!-- BASE_URL provisto por el contenedor includes/menu.php -->

<!-- Script específico de roles -->
<script src="<?php echo BASE_URL; ?>assets/js/roles.js"></script>
<!-- Script para modales de información -->