<?php
session_start();
// Carga de configuración con ruta estable basada en __DIR__
require_once __DIR__ . '/../../config/config.php';

// Verificar modo mantenimiento
checkMaintenanceMode();

// Verificar autenticación
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

$systemConfig = getSystemConfig();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Empresas - <?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?></title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="../../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="../../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    
    <link href="../../assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../../assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../../assets/css/variables.css">
</head>
<body>
    <div class="container-fluid mt-4">
        <div class="row">
            <div class="col-12">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2><i class="bi bi-buildings"></i> Gestión de Empresas</h2>
                    <button class="btn btn-primary">
                        <i class="bi bi-plus-circle"></i> Nueva Empresa
                    </button>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Lista de Empresas</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Módulo en Desarrollo</strong><br>
                            Esta sección está en proceso de desarrollo. Próximamente podrás gestionar las empresas del sistema.
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-primary">
                                    <div class="card-body text-center">
                                        <i class="bi bi-building display-4 text-primary"></i>
                                        <h5 class="card-title mt-2">Registro de Empresas</h5>
                                        <p class="card-text">Registra y gestiona la información básica de las empresas.</p>
                                        <button class="btn btn-outline-primary" disabled>Próximamente</button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-success">
                                    <div class="card-body text-center">
                                        <i class="bi bi-file-earmark-text display-4 text-success"></i>
                                        <h5 class="card-title mt-2">Datos Fiscales</h5>
                                        <p class="card-text">Administra la información fiscal y legal de cada empresa.</p>
                                        <button class="btn btn-outline-success" disabled>Próximamente</button>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-6 col-lg-4 mb-3">
                                <div class="card border-warning">
                                    <div class="card-body text-center">
                                        <i class="bi bi-gear display-4 text-warning"></i>
                                        <h5 class="card-title mt-2">Configuración</h5>
                                        <p class="card-text">Configura parámetros específicos por empresa.</p>
                                        <button class="btn btn-outline-warning" disabled>Próximamente</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>