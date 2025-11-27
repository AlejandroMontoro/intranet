<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
checkMaintenanceMode();
$systemConfig = getSystemConfig();
?>

<div class="container-fluid mt-4">
<div class="d-flex align-items-center mb-3">
    <h2 class="mb-0 me-2"><i class="bi bi-gear"></i> Datos Generales del Sistema</h2>
    <button type="button" class="btn btn-link p-0 text-info" data-bs-toggle="modal" data-bs-target="#infoModalConfig" title="¿Qué puedes hacer aquí?">
        <i class="bi bi-info-circle fs-5"></i>
    </button>
</div>

<p class="text-muted mb-2">Personaliza los aspectos fundamentales del sistema como nombre, versión, logo y configuraciones de seguridad.</p>

<!-- Ajustes generales -->

<div class="card">
    <div class="card-body py-2">
        <form id="formConfiguracionSistema" enctype="multipart/form-data">
            <div class="row">
                <!-- Columna 1 -->
                <div class="col-md-6">
                    <div class="mb-2">
                        <label for="nombre_sistema" class="form-label">Nombre del sistema <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="nombre_sistema" name="nombre_sistema"
                            placeholder="Ingrese el nombre" required minlength="3" maxlength="100">
                        <div class="invalid-feedback">El nombre del sistema es obligatorio (mínimo 3 caracteres)</div>
                        <div class="form-text small text-muted">Campo mínimo para activar el dashboard principal.</div>
                    </div>

                    <div class="mb-2">
                        <label for="version_sistema" class="form-label">Versión <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="version_sistema" name="version_sistema"
                            placeholder="Ej: 1.0.0" required pattern="^\d+\.\d+\.\d+$">
                        <div class="invalid-feedback">La versión es obligatoria (formato: X.Y.Z)</div>
                    </div>

                    <div class="mb-2">
                        <label for="session_timeout_minutos" class="form-label">Tiempo de sesión (minutos) <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="session_timeout_minutos"
                            name="session_timeout_minutos" min="5" max="1440" placeholder="30" required>
                        <div class="invalid-feedback">El tiempo de sesión es obligatorio (entre 5 y 1440 minutos)</div>
                    </div>

                    <div class="mb-2">
                        <label for="descripcion_sistema" class="form-label">Descripción</label>
                        <textarea class="form-control" id="descripcion_sistema" name="descripcion_sistema"
                            rows="2" placeholder="Descripción del sistema"></textarea>
                        <div class="form-text small text-muted">También requerido para activar el dashboard principal.</div>
                    </div>
                </div>

                <!-- Columna 2 -->
                <div class="col-md-6">
                    <div class="mb-2">
                        <label for="color_menu" class="form-label">Color del menú lateral</label>
                        <div class="d-flex align-items-center gap-2">
                        <select class="form-select" id="color_menu" name="color_menu">
                            <optgroup label="Core">
                                <option value="default">Predeterminado</option>
                                <option value="dark">Oscuro</option>
                                <option value="primary">Azul (Primary)</option>
                                <option value="indigo">Morado (Indigo)</option>
                                <option value="success">Verde (Success)</option>
                                <option value="navy">Azul marino (Navy)</option>
                                <option value="secondary">Gris (Secondary)</option>
                                <option value="danger">Rojo (Danger)</option>
                                <option value="orange">Naranja</option>
                                <option value="charcoal">Charcoal — Carbón</option>
                                <option value="jet">Jet — Negro profundo</option>
                            </optgroup>
                            <optgroup label="Marca">
                                <option value="serdina-gold">Serdina — Dorado</option>
                                <option value="rc-red">RC — Rojo</option>
                                <option value="rc-blue">RC — Azul</option>
                                <option value="kwx-red">KWX — Rojo</option>
                                <option value="cordina-red">Cordina — Rojo</option>
                                <option value="cordina-green">Cordina — Verde</option>
                                <option value="oceano-blue">Hersasa — Océano</option>
                                <option value="gray-98">98 — Gris</option>
                            </optgroup>
                            <!-- Listado individual sin combinaciones -->
                        </select>
                        <span id="sidebarThemePreview" class="theme-swatch" aria-label="Vista previa" title="Vista previa"></span>
                        </div>
                        <div class="form-text small">Se aplica solo al menú lateral; la barra superior permanece igual.</div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label">Logo del sistema</label>
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? APP_LOGO); ?>" alt="Logo"
                                    id="preview-logo" class="max-h-60 max-w-120 h-auto obj-contain" style="max-height:48px; max-width:96px;">
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" class="form-control form-control-sm"
                                    id="logo_sistema" name="logo_sistema"
                                    accept="image/png, image/jpeg">
                            </div>
                        </div>
                    </div>

                    <!-- Mantenimiento -->
                    <div class="card border-warning mb-2">
                        <div class="card-header bg-warning bg-opacity-10 py-2">
                            <small class="mb-0 text-warning fw-semibold"><i class="bi bi-tools me-1"></i>Configuración de Mantenimiento</small>
                        </div>
                        <div class="card-body py-2">
                            <div class="mb-2">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="modo_mantenimiento" name="modo_mantenimiento" value="1">
                                    <label class="form-check-label" for="modo_mantenimiento">
                                        <small class="fw-semibold">Activar modo mantenimiento</small>
                                    </label>
                                </div>
                                <div class="form-text small">Al activar este modo, solo los administradores podrán acceder al sistema</div>
                                
                            </div>

                            <div class="mb-0">
                                <label for="mensaje_mantenimiento" class="form-label small">Mensaje de mantenimiento</label>
                                <textarea class="form-control form-control-sm" id="mensaje_mantenimiento" name="mensaje_mantenimiento"
                                    rows="2" placeholder="Mensaje que verán los usuarios durante el mantenimiento"></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Correos -->
                <div class="col-12">
                    <div class="card mt-2">
                        <div class="card-header bg-light">
                            <h6 class="mb-0"><i class="bi bi-envelope me-2"></i>Configuración de Correos</h6>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <label for="email_administrador" class="form-label">Email del Administrador</label>
                                        <input type="email" class="form-control" id="email_administrador" name="email_administrador"
                                            placeholder="admin@empresa.com">
                                        <div class="form-text">Email principal para notificaciones del sistema</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="mb-2">
                                        <label for="email_cc" class="form-label">Emails de Copia (CC)</label>
                                        <input type="text" class="form-control" id="email_cc" name="email_cc"
                                            placeholder="email1@empresa.com, email2@empresa.com">
                                        <div class="form-text">Emails adicionales separados por comas</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-2 pt-2 border-top text-end">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-check-circle me-1"></i>Guardar configuración
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Modal de Información -->
<div class="modal fade" id="infoModalConfig" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="infoModalConfigLabel">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="infoModalConfigLabel">
                    <i class="bi bi-info-circle me-2"></i>¿Qué puedes hacer aquí?
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row">
                    <div class="col-12">
                        <h6 class="text-info mb-3"><i class="bi bi-gear me-2"></i>Funcionalidades disponibles:</h6>
                        <ul class="list-unstyled">
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Modificar el nombre y versión del sistema</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Actualizar el logo y descripción de la aplicación</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Configurar el tiempo de sesión de usuarios</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Activar o desactivar el modo mantenimiento</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Configurar emails para notificaciones del sistema</li>
                            <li class="mb-2"><i class="bi bi-check-circle text-success me-2"></i>Personalizar la apariencia general del sistema</li>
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

</div>
<!-- BASE_URL provisto por el contenedor includes/menu.php -->
<script src="<?php echo BASE_URL; ?>assets/js/configuracionSistema.js"></script>

<!-- Modales dinámicos (ModalHandler) -->