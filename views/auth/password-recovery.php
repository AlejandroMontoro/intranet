<?php
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
$systemConfig = getSystemConfig();

// Verificar modo mantenimiento
checkMaintenanceMode();
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?> - Recuperar Contraseña</title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    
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
    <div class="recovery-container">
        <div class="recovery-header">
            <img class="max-w-120 h-auto" src="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_sistema.png'; ?>" alt="<?php echo $systemConfig['nombre_sistema'] ?? 'Sistema'; ?> Logo">
            <h2>Recuperar Contraseña</h2>
            <p>Ingresa tu número de usuario registrado</p>
        </div>

        <div class="instructions">
            <i class="bi bi-info-circle"></i> En breve recibirás en tu correo electrónico registrado los nuevos datos de acceso. Por favor revisa tu bandeja de entrada y, si no lo encuentras, la carpeta de spam.
        </div>

        <form id="recoveryForm" action="../../controllers/RecoveryController.php" method="post">
            <div class="input-group-custom">
                <i class="bi bi-person-fill input-icon"></i>
                <input type="text" class="form-control" id="usuario_id" name="usuario_id" placeholder=" " required maxlength="20" pattern="[0-9]+" title="Solo se permiten números">
                <label for="usuario_id">Número de Usuario</label>
                <div class="invalid-feedback">El número de usuario es obligatorio y debe contener solo números</div>
            </div>

            <button type="submit" class="btn btn-primary w-100" id="recoveryButton">
                <span id="recoveryText">Enviar credenciales</span>
                <span class="spinner-border spinner-border-sm" id="recoverySpinner" role="status" aria-hidden="true"></span>
            </button>
        </form>

        <div class="back-to-login">
            <a href="login.php"><i class="bi bi-arrow-left"></i> Volver al inicio de sesión</a>
        </div>
    </div>

    <!-- Bootstrap 5 JS Bundle with Popper -->
    <script src="<?php echo BASE_URL; ?>assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- Modal Handler -->
    <script src="<?php echo BASE_URL; ?>assets/js/modal-handler.js"></script>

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