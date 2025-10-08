<?php
require_once '../config/config.php';
checkMaintenanceMode();
?>

<!-- Contenido principal del dashboard - PLANTILLA VACÍA -->
<div class="main-content">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-md-12">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h4 class="page-title">Dashboard</h4>
                        <p class="text-muted">Panel de control - Plantilla Base</p>
                    </div>
                    <div>
                        <!-- Botón de actualizar deshabilitado en plantilla base -->
                        <button class="btn btn-outline-secondary btn-sm" disabled>
                            <i class="bi bi-arrow-clockwise me-1"></i>Actualizar
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Área de contenido personalizable -->
        <div class="row">
            <div class="col-md-12">
                <div class="card">
                    <div class="card-body text-center py-5">
                        <i class="bi bi-layout-text-window-reverse text-muted" style="font-size: 4rem;"></i>
                        <h5 class="text-muted mt-3 mb-2">Dashboard Vacío</h5>
                        <p class="text-muted">
                            Esta es una plantilla base del dashboard.<br>
                            Personaliza este contenido según las necesidades de tu sistema.
                        </p>
                        <hr class="my-4">
                        <small class="text-muted">
                            <strong>Instrucciones:</strong><br>
                            1. Modifica este archivo para agregar tu contenido<br>
                            2. Actualiza el archivo dashboard.js para la funcionalidad<br>
                            3. Agrega las tarjetas, gráficos o tablas que necesites
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Scripts básicos del dashboard -->
<script>
    // Definir BASE_URL para las llamadas AJAX
    window.BASE_URL = '<?php echo BASE_URL; ?>';
    
    // Mensaje de consola para confirmar que el dashboard está cargado
    console.log('📋 Dashboard vacío cargado correctamente');
    console.log('🔧 Listo para personalizar según las necesidades del sistema');
</script>
<script src="../assets/js/dashboard.js"></script>