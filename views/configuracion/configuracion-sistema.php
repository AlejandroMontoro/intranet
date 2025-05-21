<?php
require_once '../../config/config.php';
?>

<h4 class="text-black mb-4">Configuración General del Sistema</h4>

<div class="card">
    <div class="card-body">
        <form id="formConfiguracionSistema" enctype="multipart/form-data">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <!-- Primera columna -->
                <div class="space-y-3">
                    <div class="form-group">
                        <label for="nombre_sistema" class="form-label">Nombre del sistema</label>
                        <input type="text" class="form-control" id="nombre_sistema" name="nombre_sistema"
                            placeholder="Ingrese el nombre" required>
                    </div>

                    <div class="form-group">
                        <label for="version_sistema" class="form-label">Versión</label>
                        <input type="text" class="form-control" id="version_sistema" name="version_sistema"
                            placeholder="Ej: 1.0.0">
                    </div>

                    <div class="form-group">
                        <label for="session_timeout_minutos" class="form-label">Tiempo de sesión (minutos)</label>
                        <input type="number" class="form-control" id="session_timeout_minutos"
                            name="session_timeout_minutos" min="1" placeholder="30">
                    </div>

                    <div class="form-group">
                        <label for="modo_mantenimiento" class="form-label">Modo mantenimiento</label>
                        <select class="form-select" id="modo_mantenimiento" name="modo_mantenimiento">
                            <option value="0">Desactivado</option>
                            <option value="1">Activado</option>
                        </select>
                    </div>
                </div>

                <!-- Segunda columna -->
                <div class="space-y-3">
                    <div class="form-group">
                        <label class="form-label">Logo del sistema</label>
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <img src="<?php echo BASE_URL . 'assets/img/' . APP_LOGO; ?>" alt="Logo"
                                    style="max-height: 50px; width: auto;">
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" class="form-control form-control-sm"
                                    id="logo_sistema" name="logo_sistema"
                                    accept="image/png, image/jpeg" required>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Campos de ancho completo -->
                <div class="md:col-span-2 space-y-3">
                    <div class="form-group">
                        <label for="descripcion_sistema" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion_sistema" name="descripcion_sistema"
                            rows="2" placeholder="Descripción del sistema"></textarea>
                    </div>

                    <div class="form-group">
                        <label for="mensaje_mantenimiento" class="form-label">Mensaje de mantenimiento</label>
                        <textarea class="form-control" id="mensaje_mantenimiento" name="mensaje_mantenimiento"
                            rows="2" placeholder="Mensaje para usuarios"></textarea>
                    </div>
                </div>
            </div>

            <div class="mt-4 pt-3 border-top text-end">
                <button type="reset" class="btn btn-outline-secondary btn-sm me-2">
                    Restablecer
                </button>
                <button type="submit" class="btn btn-primary btn-sm">
                    Guardar configuración
                </button>
            </div>
        </form>
    </div>
</div>

<script src="../assets/js/configuracion-sistema.js"></script>