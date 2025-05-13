<?php
session_start();
require_once '../config/config.php';

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}


?>

<!-- Contenido principal del dashboard -->
<div class="main-content">
    <div class="container-fluid">
        <div class="row mb-4">
            <div class="col-md-12">
                <h4 class="page-title">Dashboard</h4>
                <p class="text-muted">Bienvenido al Sistema de Nómina y Timbrado CFDI</p>
            </div>
        </div>

        <!-- Tarjetas de resumen -->
        <div class="row mb-4">
            <!-- Empresas -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-muted mb-0">Empresas</h6>
                                <h3 class="mt-2 mb-0">12</h3>
                                <p class="text-success mb-0"><i class="bi bi-arrow-up"></i> 4 nuevas</p>
                            </div>
                            <div class="dashboard-icon bg-primary">
                                <i class="bi bi-building"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer py-2">
                        <a href="../views/empresas/index.php" class="text-primary">Ver detalles <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- Empleados -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-muted mb-0">Empleados</h6>
                                <h3 class="mt-2 mb-0">248</h3>
                                <p class="text-success mb-0"><i class="bi bi-arrow-up"></i> 12 nuevos</p>
                            </div>
                            <div class="dashboard-icon bg-success">
                                <i class="bi bi-people-fill"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer py-2">
                        <a href="../views/empleados/index.php" class="text-success">Ver detalles <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- Nóminas -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-muted mb-0">Nóminas</h6>
                                <h3 class="mt-2 mb-0">56</h3>
                                <p class="text-warning mb-0"><i class="bi bi-arrow-down"></i> 3 pendientes</p>
                            </div>
                            <div class="dashboard-icon bg-warning">
                                <i class="bi bi-file-earmark-text"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer py-2">
                        <a href="../views/nominas/index.php" class="text-warning">Ver detalles <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>

            <!-- CFDI -->
            <div class="col-md-3 col-sm-6 mb-3">
                <div class="card dashboard-card">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <h6 class="card-title text-muted mb-0">CFDI Timbrados</h6>
                                <h3 class="mt-2 mb-0">124</h3>
                                <p class="text-info mb-0"><i class="bi bi-check-circle"></i> 100% completados</p>
                            </div>
                            <div class="dashboard-icon bg-info">
                                <i class="bi bi-receipt"></i>
                            </div>
                        </div>
                    </div>
                    <div class="card-footer py-2">
                        <a href="../views/timbrado/index.php" class="text-info">Ver detalles <i class="bi bi-arrow-right"></i></a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Gráficos y tablas -->
        <div class="row">
            <!-- Gráfico de nóminas -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Nóminas por periodo</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="nominasChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Gráfico de empleados -->
            <div class="col-md-6 mb-4">
                <div class="card">
                    <div class="card-header">
                        <h5 class="card-title">Empleados por empresa</h5>
                    </div>
                    <div class="card-body">
                        <div class="chart-container" style="height: 300px;">
                            <canvas id="empleadosChart"></canvas>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Actividad reciente -->
        <div class="row">
            <div class="col-md-12 mb-4">
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="card-title">Actividad reciente</h5>
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button" id="dropdownMenuButton" data-bs-toggle="dropdown" aria-expanded="false">
                                Filtrar
                            </button>
                            <ul class="dropdown-menu" aria-labelledby="dropdownMenuButton">
                                <li><a class="dropdown-item" href="#">Todos</a></li>
                                <li><a class="dropdown-item" href="#">Nóminas</a></li>
                                <li><a class="dropdown-item" href="#">Timbrados</a></li>
                                <li><a class="dropdown-item" href="#">Empleados</a></li>
                            </ul>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th>Fecha</th>
                                        <th>Usuario</th>
                                        <th>Acción</th>
                                        <th>Detalles</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>2023-05-15 10:30</td>
                                        <td>admin</td>
                                        <td><span class="badge bg-success">Timbrado</span></td>
                                        <td>Timbrado de nómina quincenal - Mayo 2023</td>
                                    </tr>
                                    <tr>
                                        <td>2023-05-14 15:45</td>
                                        <td>alejandro.montoro</td>
                                        <td><span class="badge bg-primary">Empresa</span></td>
                                        <td>Actualización de datos fiscales - Empresa ABC</td>
                                    </tr>
                                    <tr>
                                        <td>2023-05-14 11:20</td>
                                        <td>maria.lopez</td>
                                        <td><span class="badge bg-info">Empleado</span></td>
                                        <td>Alta de nuevo empleado - Juan Pérez</td>
                                    </tr>
                                    <tr>
                                        <td>2023-05-13 09:15</td>
                                        <td>admin</td>
                                        <td><span class="badge bg-warning">Nómina</span></td>
                                        <td>Creación de periodo de nómina - Mayo 2023</td>
                                    </tr>
                                    <tr>
                                        <td>2023-05-12 16:30</td>
                                        <td>alejandro.montoro</td>
                                        <td><span class="badge bg-danger">Cancelación</span></td>
                                        <td>Cancelación de CFDI - Folio 12345</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer text-center">
                        <a href="../views/actividad/index.php" class="btn btn-sm btn-outline-primary">Ver todo el historial</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>

    
    // Configuración de gráficos
    document.addEventListener('DOMContentLoaded', function() {
        // Gráfico de nóminas por periodo
        const nominasCtx = document.getElementById('nominasChart').getContext('2d');
        const nominasChart = new Chart(nominasCtx, {
            type: 'bar',
            data: {
                labels: ['Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo'],
                datasets: [{
                    label: 'Nóminas procesadas',
                    data: [12, 19, 15, 17, 14],
                    backgroundColor: 'rgba(46, 105, 248, 0.7)',
                    borderColor: 'rgba(46, 105, 248, 1)',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true
                    }
                }
            }
        });

        // Gráfico de empleados por empresa
        const empleadosCtx = document.getElementById('empleadosChart').getContext('2d');
        const empleadosChart = new Chart(empleadosCtx, {
            type: 'doughnut',
            data: {
                labels: ['Empresa A', 'Empresa B', 'Empresa C', 'Empresa D', 'Otras'],
                datasets: [{
                    data: [65, 45, 35, 28, 75],
                    backgroundColor: [
                        'rgba(46, 105, 248, 0.7)',
                        'rgba(40, 167, 69, 0.7)',
                        'rgba(255, 193, 7, 0.7)',
                        'rgba(23, 162, 184, 0.7)',
                        'rgba(108, 117, 125, 0.7)'
                    ],
                    borderColor: [
                        'rgba(46, 105, 248, 1)',
                        'rgba(40, 167, 69, 1)',
                        'rgba(255, 193, 7, 1)',
                        'rgba(23, 162, 184, 1)',
                        'rgba(108, 117, 125, 1)'
                    ],
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'right',
                    }
                }
            }
        });
    });
</script>
