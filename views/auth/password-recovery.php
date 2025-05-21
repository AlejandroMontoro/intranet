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

    <script>
        document.getElementById('recoveryForm').addEventListener('submit', function(e) {
            e.preventDefault();

            // Mostrar spinner y cambiar texto
            document.getElementById('recoveryText').style.display = 'none';
            document.getElementById('recoverySpinner').style.display = 'inline-block';
            document.getElementById('recoveryButton').disabled = true;

            // Simular envío (remplazar con llamada real)
            setTimeout(function() {
                // Aquí iría la lógica de recuperación
                alert('Se han enviado las nuevas credenciales a tu correo electrónico');

                // Restaurar botón (en caso de error)
                // document.getElementById('recoveryText').style.display = 'inline-block';
                // document.getElementById('recoverySpinner').style.display = 'none';
                // document.getElementById('recoveryButton').disabled = false;
            }, 1500);
        });
    </script>
</body>

</html>