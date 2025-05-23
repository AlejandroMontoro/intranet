<?php
require_once '../../config/config.php';
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME ?> - Recuperar Contraseña</title>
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
    <div class="recovery-container">
        <div class="recovery-header">
            <img src="data:image/svg+xml;base64,PHN2ZyB4bWxucz0iaHR0cDovL3d3dy53My5vcmcvMjAwMC9zdmciIHZpZXdCb3g9IjAgMCAxMjAgMTIwIj48cmVjdCB3aWR0aD0iMTIwIiBoZWlnaHQ9IjEyMCIgZmlsbD0iIzJlNjlmOCIgcng9IjgiLz48dGV4dCB4PSI1MCUiIHk9IjUwJSIgZm9udC1mYW1pbHk9IkFyaWFsLCBzYW5zLXNlcmlmIiBmb250LXNpemU9IjQ4IiBmb250LXdlaWdodD0iYm9sZCIgZmlsbD0id2hpdGUiIHRleHQtYW5jaG9yPSJtaWRkbGUiIGRvbWluYW50LWJhc2VsaW5lPSJtaWRkbGUiPlNFUzwvdGV4dD48L3N2Zz4=" alt="SES Logo">
            <h2>Recuperar Contraseña</h2>
            <p>Ingresa tu correo electrónico registrado</p>
        </div>

        <div class="instructions">
            <i class="bi bi-info-circle"></i> En breve recibirás en tu correo electrónico los nuevos datos de acceso. Por favor revisa tu bandeja de entrada y, si no lo encuentras, la carpeta de spam.
        </div>

        <form id="recoveryForm" action="../../controllers/RecoveryController.php" method="post">
            <div class="input-group-custom">
                <i class="bi bi-envelope-fill input-icon"></i>
                <input type="email" class="form-control" id="email" name="email" placeholder=" " required>
                <label for="email">Correo electrónico</label>
            </div>

            <button type="submit" class="btn btn-recovery" id="recoveryButton">
                <span id="recoveryText">Enviar credenciales</span>
                <span class="spinner-border spinner-border-sm" id="recoverySpinner" role="status" aria-hidden="true"></span>
            </button>
        </form>

        <div class="back-to-login">
            <a href="login.php"><i class="bi bi-arrow-left"></i> Volver al inicio de sesión</a>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <!-- Modal Handler -->
    <script src="../../assets/js/modal-handler.js"></script>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Mostrar mensaje de éxito si viene de envío exitoso
            <?php if (isset($_GET['sent']) && $_GET['sent'] == 1): ?>
                ModalHandler.success('Se han enviado las nuevas credenciales a tu correo electrónico.');
            <?php endif; ?>
            
            // Manejar el envío del formulario con AJAX
            const recoveryForm = document.getElementById('recoveryForm');
            const recoveryButton = document.getElementById('recoveryButton');
            const recoveryText = document.getElementById('recoveryText');
            const recoverySpinner = document.getElementById('recoverySpinner');
            
            recoveryForm.addEventListener('submit', function(e) {
                e.preventDefault();
                
                // Mostrar spinner y deshabilitar botón
                recoveryButton.disabled = true;
                recoveryText.style.display = 'none';
                recoverySpinner.style.display = 'inline-block';
                
                // Crear objeto FormData con los datos del formulario
                const formData = new FormData(recoveryForm);
                
                // Enviar petición AJAX
                fetch(recoveryForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                .then(response => response.json())
                .then(data => {
                    // Ocultar spinner y habilitar botón
                    recoveryButton.disabled = false;
                    recoveryText.style.display = 'inline-block';
                    recoverySpinner.style.display = 'none';
                    
                    if (data.success) {
                        // Mostrar modal de éxito
                        ModalHandler.success(data.message, function() {
                            if (data.redirect) {
                                window.location.href = data.redirect;
                            }
                        });
                    } else {
                        // Mostrar modal de error
                        ModalHandler.error(data.message);
                    }
                })
                .catch(error => {
                    // Ocultar spinner y habilitar botón
                    recoveryButton.disabled = false;
                    recoveryText.style.display = 'inline-block';
                    recoverySpinner.style.display = 'none';
                    
                    // Mostrar modal de error
                    ModalHandler.error('Error al procesar la solicitud. Inténtelo de nuevo.');
                    console.error('Error:', error);
                });
            });
        });
    </script>
</body>

</html>