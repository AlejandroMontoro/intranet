<?php
require_once '../../config/config.php';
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
    <title><?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?> - Login</title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="../../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="../../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    
    <!-- Bootstrap 5 CSS -->
    <link href="../../assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="../../assets/libs/bootstrap-icons/bootstrap-icons.css">
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/auth.css">
    <link rel="stylesheet" href="../../assets/css/modals.css">
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? 'logo_ses.png'); ?>" alt="SES Logo">
            <h2><?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?></h2>
            <p><?php echo $systemConfig['descripcion_sistema'] ?? 'Sistema de Gestión Empresarial'; ?><br>Ver.<?php echo $systemConfig['version_sistema'] ?? '1.0.0'; ?></p>
        </div>

        <!-- Área para mostrar errores de login -->
        <div id="loginError" class="alert alert-danger" style="display: none;" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <span id="loginErrorMessage"></span>
        </div>

        <!-- Mensaje de modo mantenimiento -->
        <?php if (isset($_GET['maintenance']) && $_GET['maintenance'] == '1'): ?>
        <div class="alert alert-warning" role="alert">
            <i class="bi bi-tools me-2"></i>
            <strong>Sistema en Mantenimiento:</strong> Tu sesión ha sido cerrada porque el sistema está en modo mantenimiento. Solo los administradores pueden acceder durante este período.
        </div>
        <?php endif; ?>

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

            <button type="submit" class="btn btn-login mb-3" id="loginButton">
                <span id="loginText">Iniciar sesión</span>
                <span class="spinner-border spinner-border-sm" id="loginSpinner" role="status" aria-hidden="true" style="display: none;"></span>
            </button>

            <div class="login-footer">
                <p>¿No tienes una cuenta? <a href="#" data-bs-toggle="modal" data-bs-target="#adminModal">Contacta al administrador</a></p>
            </div>
        </form>
    </div>

    <!-- Modal del Administrador -->
    <div class="modal fade modal-admin" id="adminModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="adminModalLabel">Contacto del Administrador</h5>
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
    <script src="../../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- Modal Handler -->
    <script src="../../assets/js/modal-handler.js"></script>
    
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            const loginText = document.getElementById('loginText');
            const loginSpinner = document.getElementById('loginSpinner');
            const loginError = document.getElementById('loginError');
            const loginErrorMessage = document.getElementById('loginErrorMessage');
            
            // Función para mostrar errores
            function showError(message) {
                loginErrorMessage.textContent = message;
                loginError.style.display = 'block';
                // Scroll suave hacia el error
                loginError.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
            
            // Función para ocultar errores
            function hideError() {
                loginError.style.display = 'none';
            }
            
            // Verificar si hay un error en la URL y mostrarlo
            <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                showError('Usuario o contraseña incorrectos.');
            <?php elseif (isset($_GET['server_error']) && $_GET['server_error'] == 1): ?>
                showError('Error interno del servidor. Inténtelo de nuevo más tarde.');
            <?php endif; ?>
            
            // Manejar el envío del formulario con AJAX
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Ocultar errores previos
                hideError();
                
                // Mostrar spinner y deshabilitar botón
                loginButton.disabled = true;
                loginText.style.display = 'none';
                loginSpinner.style.display = 'inline-block';
                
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
                        showError(data.message || 'Error al iniciar sesión');
                        
                        // Restaurar botón
                        loginButton.disabled = false;
                        loginText.style.display = 'inline-block';
                        loginSpinner.style.display = 'none';
                    }
                })
                .catch(error => {
                    // Ocultar spinner y habilitar botón
                    loginButton.disabled = false;
                    loginText.style.display = 'inline-block';
                    loginSpinner.style.display = 'none';
                    
                    // Mostrar error en el formulario
                    showError('Error al procesar la solicitud. Inténtelo de nuevo.');
                    console.error('Error:', error);
                });
            });
        });
    </script>
</body>

</html>