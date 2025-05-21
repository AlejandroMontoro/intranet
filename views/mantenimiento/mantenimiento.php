<?php 
require_once $_SERVER['DOCUMENT_ROOT'] . '/ses-nomina/config/config.php';
?>

<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<style>
    html, body {
        margin: 0;
        padding: 0;
        height: 100%;
        font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        overflow: hidden;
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
</style>

<div class="maintenance-wrapper">
    <div class="maintenance-container">
        <img src="<?php echo BASE_URL . 'assets/img/' . APP_LOGO; ?>" alt="<?php echo APP_NAME; ?>" class="logo">
        <div class="maintenance-icon">
            <i class="fas fa-tools"></i>
        </div>
        <h1 class="maintenance-title">Sitio en Mantenimiento</h1>
        <div class="maintenance-message">
            <?php
            if (!empty(MAINTENANCE_MESSAGE)) {
                echo nl2br(htmlspecialchars(MAINTENANCE_MESSAGE));
            } else {
                echo "Estamos realizando mejoras en el sistema. Por favor, vuelva más tarde.";
            }
            ?>
        </div>
        <div class="timer">
            Estamos trabajando para restablecer el servicio pronto. Gracias por su comprensión.
        </div>
        <div class="version">
            <?php echo APP_NAME; ?> – Versión <?php echo APP_VERSION; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
