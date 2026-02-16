<?php 
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';
$systemConfig = getSystemConfig();
?>

<?php
// Determinar la ruta base para los assets
$base_path = '';
if (strpos($_SERVER['REQUEST_URI'], '/views/') !== false) {
    $base_path = '../../';
} else {
    $base_path = './';
}
?>
<link href="<?php echo BASE_URL; ?>assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/libs/bootstrap-icons/bootstrap-icons.css">

<style>
    html, body {
        margin: 0;
        padding: 0;
        height: 100%;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    }

    .maintenance-wrapper {
        display: flex;
        justify-content: center;
        align-items: flex-start; /* Ya no centrado vertical */
        height: 100vh;
        padding-top: 8vh; /* Empuja hacia abajo */
        box-sizing: border-box;
    }

    .maintenance-container {
        max-width: 550px;
        width: 100%;
        background-color: #ffffff;
        border: 1px solid #dee2e6;
        border-radius: 16px;
        padding: 2.5rem 2rem;
        box-shadow: 0 6px 25px rgba(0, 0, 0, 0.05);
        text-align: center;
    }

    .logo {
        max-height: 70px;
        margin-bottom: 1.5rem;
    }

    .maintenance-icon {
        font-size: 3.5rem;
        color: #f4c10f; /* Dorado brillante */
        margin-bottom: 1rem;
    }

    .maintenance-title {
        font-size: 1.8rem;
        color: #343a40;
        margin-bottom: 1rem;
        font-weight: 600;
    }

    .maintenance-message {
        color: #495057;
        font-size: 1rem;
        line-height: 1.6;
        margin-bottom: 2rem;
    }

    .timer {
        font-size: 0.95rem;
        color: #6c757d;
        border-top: 1px solid #e9ecef;
        padding-top: 1.25rem;
        margin-top: 1.25rem;
    }

    .version {
        font-size: 0.8rem;
        color: #adb5bd;
        margin-top: 1rem;
    }

    .admin-access {
        margin-top: 1.5rem;
        padding-top: 1rem;
        border-top: 1px solid #e9ecef;
    }

    .admin-link {
        display: inline-flex;
        align-items: center;
        gap: 0.5rem;
        color: #0d6efd;
        text-decoration: none;
        font-size: 0.9rem;
        padding: 0.5rem 1rem;
        border: 1px solid #0d6efd;
        border-radius: 6px;
        transition: all 0.2s ease;
    }

    .admin-link:hover {
        background-color: #0d6efd;
        color: white;
        text-decoration: none;
    }
</style>

<div class="maintenance-wrapper overflow-hidden">
    <div class="maintenance-container">
        <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? 'logo.png'); ?>" alt="<?php echo $systemConfig['nombre_sistema'] ?? 'Intranet'; ?>" class="logo img-fluid" style="height: auto; max-height: 128px; width: auto;">
        <div class="maintenance-icon">
            <i class="bi bi-tools"></i>
        </div>
        <h1 class="maintenance-title">Sitio en Mantenimiento</h1>
        <div class="maintenance-message">
            <?php
            $mensajeMantenimiento = $systemConfig['mensaje_mantenimiento'] ?? 'Por definir';
            if (!empty($mensajeMantenimiento) && $mensajeMantenimiento !== 'Por definir') {
                echo nl2br(htmlspecialchars($mensajeMantenimiento));
            } else {
                echo 'Por definir';
            }
            ?>
        </div>
        <div class="timer">
            Estamos trabajando para restablecer el servicio pronto. Gracias por su comprensión.
        </div>
        
        <div class="admin-access">
            <a href="<?php echo BASE_URL; ?>views/auth/login.php" class="admin-link">
                <i class="bi bi-arrow-left"></i>
                Regresar al login
            </a>
        </div>
        
        <div class="version">
            <?php echo $systemConfig['nombre_sistema'] ?? 'Intranet'; ?> – Versión <?php echo $systemConfig['version_sistema'] ?? (defined('APP_VERSION') ? APP_VERSION : '1.0.0'); ?>
        </div>
    </div>
</div>

<script src="<?php echo BASE_URL; ?>assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
<script>
// Limpieza defensiva en la página de mantenimiento por si llega con backdrops activos
document.addEventListener('DOMContentLoaded', function(){
    try {
        document.body.classList.remove('modal-open');
        document.querySelectorAll('.modal-backdrop').forEach(function(el){ el.remove(); });
        document.querySelectorAll('.modal.show').forEach(function(m){
            try {
                var inst = (window.bootstrap && typeof window.bootstrap.Modal === 'function')
                    ? window.bootstrap.Modal.getInstance(m) : null;
                if (inst) inst.hide();
            } catch (_) {}
            m.classList.remove('show');
            m.setAttribute('aria-hidden', 'true');
        });
    } catch (_) {}
});
</script>
