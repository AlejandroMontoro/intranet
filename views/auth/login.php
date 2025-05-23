<?php
require_once '../../config/config.php';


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
    <title><?php echo APP_NAME ?> - Login</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../../assets/css/variables.css">
    <link rel="stylesheet" href="../../assets/css/auth.css">
    <link rel="stylesheet" href="../../assets/css/modals.css">
</head>

<body>
    <div class="login-container">
        <div class="login-header">
            <img src="<?php echo BASE_URL . 'assets/img/' . APP_LOGO; ?>" alt="SES Logo">
            <h2><?php echo APP_NAME ?></h2>
            <p><?php echo APP_DESCRIPTION ?><br>Ver.<?php echo APP_VERSION ?></p>
            <!-- Los mensajes de error ahora se mostrarán en un modal -->
        </div>

        <form id="loginForm" action="../../controllers/AuthController.php" method="post">
            <div class="input-group-custom">
                <i class="bi bi-person-fill input-icon"></i>
                <input type="text" class="form-control" id="username" name="usuario" placeholder=" " required>
                <label for="username">Usuario</label>
            </div>

            <div class="input-group-custom">
                <i class="bi bi-lock-fill input-icon"></i>
                <input type="password" class="form-control" id="password" name="password" placeholder=" " required>
                <label for="password">Contraseña</label>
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
    <div class="modal fade modal-admin" id="adminModal" tabindex="-1" aria-labelledby="adminModalLabel" aria-hidden="true">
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
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Cerrar</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Modal Handler -->
    <script src="../../assets/js/modal-handler.js"></script>
    
    <script>
        // Verificar si hay un error de autenticación y mostrar el modal
        document.addEventListener('DOMContentLoaded', function() {
            <?php if (isset($_GET['error']) && $_GET['error'] == 1): ?>
                ModalHandler.error('Usuario o contraseña incorrectos.');//Correcto
            <?php endif; ?>
            
            // Manejar el envío del formulario con AJAX
            const loginForm = document.getElementById('loginForm');
            const loginButton = document.getElementById('loginButton');
            const loginText = document.getElementById('loginText');
            const loginSpinner = document.getElementById('loginSpinner');
            
            loginForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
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
                        window.location.href = data.redirect;
                    } 
                })
                .catch(error => {
                    // Ocultar spinner y habilitar botón
                    loginButton.disabled = false;
                    loginText.style.display = 'inline-block';
                    loginSpinner.style.display = 'none';
                    
                    // Mostrar modal de error
                    ModalHandler.error('Error al procesar la solicitud. Inténtelo de nuevo.');
                    console.error('Error:', error);
                });
            });
        });
    </script>

    <script>
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            e.preventDefault();

            // Mostrar spinner y cambiar texto
            document.getElementById('loginText').style.display = 'none';
            document.getElementById('loginSpinner').style.display = 'inline-block';
            document.getElementById('loginButton').disabled = true;

            // Enviar el formulario después de mostrar el spinner
            setTimeout(() => {
                this.submit();
            }, 500);
        });
    </script>
</body>

</html>