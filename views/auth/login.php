<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/messages.php';
$systemConfig = getSystemConfig();

// Verificar modo mantenimiento
checkMaintenanceMode();

if (isset($_SESSION['user_id'])) {
    redirect('includes/menu.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSystemNameOrDefault(''); ?> - Login</title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo.png'; ?>">
    
    <!-- Bootstrap 5 CSS -->
    <link href="<?php echo BASE_URL; ?>assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/libs/bootstrap-icons/bootstrap-icons.css">
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/variables.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/auth.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modals.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/ui-utilities.css">
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? 'logo.png'); ?>" alt="Logo del Sistema">
            <h2 class="system-name-title"><?php echo getSystemNameOrDefault(''); ?></h2>
            <p><?php echo $systemConfig['descripcion_sistema'] ?? ''; ?><br>Ver.<?php echo $systemConfig['version_sistema'] ?? (defined('APP_VERSION') ? APP_VERSION : '1.0.0'); ?></p>
        </div>

        <!-- Mensajes por parámetros de URL (no-AJAX) -->
        <?php
            // Mostrar aviso de mantenimiento si está activo o llega el parámetro
            $maintenanceActive = ($systemConfig['modo_mantenimiento'] ?? '0') == '1';
            if ($maintenanceActive || (isset($_GET['maintenance']) && $_GET['maintenance'] == '1')) {
                $maintenanceMessage = trim($systemConfig['mensaje_mantenimiento'] ?? '');
                if ($maintenanceMessage === '') {
                    $maintenanceMessage = getMsg('auth.login.maintenanceDefault');
                }
                echo showMessage($maintenanceMessage, 'warning');
            }

            // Mostrar mensajes por errores en flujo no-AJAX
            if (isset($_GET['error']) && $_GET['error'] == '1') {
                echo showMessage(getMsg('auth.login.userPassInvalid'), 'error');
            }
            if (isset($_GET['server_error']) && $_GET['server_error'] == '1') {
                echo showMessage(getMsg('auth.login.serverError'), 'error');
            }
            if (isset($_GET['expired']) && $_GET['expired'] == '1') {
                echo showMessage(getMsg('auth.login.sessionExpired'), 'warning');
            }
        ?>

        <!-- Área para mostrar errores de login -->
        <div id="loginError" class="alert alert-danger d-none" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <span id="loginErrorMessage"></span>
        </div>

        <form id="loginForm" action="../../controllers/AuthController.php" method="post">
            <div class="input-group-custom">
                <i class="bi bi-person-fill input-icon"></i>
                <input type="text" class="form-control" id="username" name="usuario" placeholder=" " required maxlength="20" pattern="[a-zA-Z0-9_]+">
                <label for="username">Usuario</label>
                <div class="invalid-feedback">El usuario es obligatorio (máximo 20 caracteres, solo letras, números y guión bajo)</div>
            </div>

            <div class="input-group-custom">
                <i class="bi bi-lock-fill input-icon"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder=" " required maxlength="255">
                <label for="password">Contraseña</label>
                <div class="invalid-feedback">La contraseña es obligatoria</div>
            </div>

            <div class="forgot-password">
                <a href="password-recovery.php">¿Olvidaste tu contraseña?</a>
            </div>

            <button type="submit" class="btn btn-primary w-100 mb-3" id="loginButton">
                <span id="loginText">Iniciar sesión</span>
                <span class="spinner-border spinner-border-sm d-none" id="loginSpinner" role="status" aria-hidden="true"></span>
            </button>

            <div class="login-footer">
                <p>¿No tienes una cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#adminModal">Contacta al administrador</a></p>
            </div>
        </form>
    </div>

    <!-- Modal del Administrador -->
            <div class="modal fade" id="adminModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-semibold text-primary" id="adminModalLabel">Contacto del Administrador</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="admin-info">
                        <div class="admin-info-item">
                            <i class="bi bi-person-badge"></i>
                            <div>Isidro Alejandro Montoro Perez</div>
                        </div>
                        <div class="admin-info-item">
                            <i class="bi bi-envelope"></i>
                            <a href="mailto:alejandro.montoro@cordina.mx">alejandro.montoro@cordina.mx</a>
                        </div>
                        <div class="admin-info-item">
                            <i class="bi bi-telephone"></i>
                            <a href="tel:+5255-2595-3074">55-2595-3074</a>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary btn-sm px-4" data-bs-dismiss="modal">
                        <i class="bi bi-x-circle me-1"></i>Cerrar
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="<?php echo BASE_URL; ?>assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- Mensajes centralizados -->
    <script src="<?php echo BASE_URL; ?>assets/js/messages.js"></script>
    <!-- Modal Handler -->
    <script src="<?php echo BASE_URL; ?>assets/js/modal-handler.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Seguridad: limpiar cualquier backdrop de modal residual que bloquee la página
            try {
                document.body.classList.remove('modal-open');
                document.querySelectorAll('.modal-backdrop').forEach(el => el.remove());
                const openModals = document.querySelectorAll('.modal.show');
                openModals.forEach(m => {
                    const inst = window.bootstrap ? window.bootstrap.Modal.getInstance(m) : null;
                    if (inst) { try { inst.hide(); } catch (_) {} }
                });
                const adminModalEl = document.getElementById('adminModal');
                if (adminModalEl) {
                    const adminInst = window.bootstrap ? window.bootstrap.Modal.getInstance(adminModalEl) : null;
                    if (adminInst) { try { adminInst.hide(); } catch (_) {} }
                }
            } catch (_) {}

            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            const loginText = document.getElementById('loginText');
            const loginSpinner = document.getElementById('loginSpinner');
            const loginError = document.getElementById('loginError');
            const loginErrorMessage = document.getElementById('loginErrorMessage');
            
            // Función para mostrar errores (remueve d-none para que Bootstrap no lo oculte)
            function showError(message) {
                loginErrorMessage.textContent = message;
                loginError.classList.remove('d-none');
                // Scroll suave hacia el error
                loginError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            // Función para ocultar errores (vuelve a aplicar d-none)
            function hideError() {
                loginError.classList.add('d-none');
                loginErrorMessage.textContent = '';
            }
            
            // Mensajes GET se renderizan via showMessage (PHP). Aquí solo manejamos respuestas AJAX.
            
            // Manejar el envío del formulario con AJAX
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Ocultar errores previos
                hideError();
                
                // Mostrar spinner y deshabilitar botón
                loginButton.disabled = true;
                loginText.classList.add('d-none');
                loginSpinner.classList.remove('d-none');
                
                // Crear objeto FormData con los datos del formulario
                const formData = new FormData(loginForm);
                
                // Enviar petición AJAX
                fetch(loginForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        window.location.href = data.data.redirect;
                    } else {
                        // Mostrar error en el formulario
                        showError((data && data.message) ? data.message : MESSAGES.auth.login.error);
                        
                        // Restaurar botón
                        loginButton.disabled = false;
                        loginText.classList.remove('d-none');
                        loginSpinner.classList.add('d-none');
                    }
                })
                .catch(error => {
                    // Ocultar spinner y habilitar botón
                    loginButton.disabled = false;
                    loginText.classList.remove('d-none');
                    loginSpinner.classList.add('d-none');
                    
                    // Mostrar error en el formulario
                    showError(MESSAGES.auth.login.errorProcessing);
                    console.error('Error:', error);
                });
            });
        });
    </script>
</body>

</html>