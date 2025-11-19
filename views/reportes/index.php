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
    <title>Reportes - <?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?></title>
    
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
                    <h2><i class="bi bi-graph-up"></i> Centro de Reportes</h2>
                    <div class="btn-group">
                        <button class="btn btn-outline-primary">
                            <i class="bi bi-funnel"></i> Filtros
                        </button>
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-people display-4 text-primary"></i>
                                <h5 class="card-title mt-2">Empleados</h5>
                                <p class="card-text">Reportes de personal</p>
                                <button class="btn btn-outline-primary" disabled>Próximamente</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-cash-stack display-4 text-success"></i>
                                <h5 class="card-title mt-2">Nóminas</h5>
                                <p class="card-text">Reportes de nómina</p>
                                <button class="btn btn-outline-success" disabled>Próximamente</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-file-earmark-check display-4 text-warning"></i>
                                <h5 class="card-title mt-2">CFDI</h5>
                                <p class="card-text">Reportes fiscales</p>
                                <button class="btn btn-outline-warning" disabled>Próximamente</button>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-3">
                        <div class="card text-center">
                            <div class="card-body">
                                <i class="bi bi-bar-chart display-4 text-info"></i>
                                <h5 class="card-title mt-2">Estadísticas</h5>
                                <p class="card-text">Análisis y métricas</p>
                                <button class="btn btn-outline-info" disabled>Próximamente</button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title mb-0">Reportes Disponibles</h5>
                    </div>
                    <div class="card-body">
                        <div class="alert alert-info">
                            <i class="bi bi-info-circle"></i>
                            <strong>Módulo en Desarrollo</strong><br>
                            El sistema de reportes está en proceso de desarrollo. Próximamente podrás generar reportes detallados de nóminas, empleados y estadísticas.
                        </div>
                        
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Tipo de Reporte</th>
                                        <th>Descripción</th>
                                        <th>Formato</th>
                                        <th>Estado</th>
                                        <th>Acciones</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td><i class="bi bi-people"></i> Listado de Empleados</td>
                                        <td>Reporte completo de empleados activos</td>
                                        <td><span class="badge bg-primary">PDF</span> <span class="badge bg-success">Excel</span></td>
                                        <td><span class="badge bg-warning">En desarrollo</span></td>
                                        <td><button class="btn btn-sm btn-outline-primary" disabled>Generar</button></td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-cash-stack"></i> Resumen de Nómina</td>
                                        <td>Resumen mensual de nóminas procesadas</td>
                                        <td><span class="badge bg-primary">PDF</span> <span class="badge bg-success">Excel</span></td>
                                        <td><span class="badge bg-warning">En desarrollo</span></td>
                                        <td><button class="btn btn-sm btn-outline-primary" disabled>Generar</button></td>
                                    </tr>
                                    <tr>
                                        <td><i class="bi bi-file-earmark-check"></i> Timbrados CFDI</td>
                                        <td>Reporte de comprobantes fiscales generados</td>
                                        <td><span class="badge bg-primary">PDF</span> <span class="badge bg-success">Excel</span></td>
                                        <td><span class="badge bg-warning">En desarrollo</span></td>
                                        <td><button class="btn btn-sm btn-outline-primary" disabled>Generar</button></td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
</body>
</html>