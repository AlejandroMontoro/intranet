<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>SES Nómina</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <!-- Estilos personalizados -->
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/ajax-loader.css">
</head>

<body>
    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h5>SES Nómina</h5>
            <div class="brand-subtitle">Sistema de Timbrado</div>
        </div>

        <div class="sidebar-menu-container">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="../views/dashboard.php">
                            <i class="bi bi-house-door"></i> Inicio
                        </a>
                    </li>

                    <!-- Menú Configuración (colapsable) -->
                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#configMenu">
                            <i class="bi bi-sliders"></i> Configuración
                            <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="configMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="views/config/general.php">
                                        <i class="bi bi-gear"></i> Datos generales del sistema
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/config/menus.php">
                                        <i class="bi bi-list-ul"></i> Gestión de Menús
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/config/menu_roles.php">
                                        <i class="bi bi-person-lock"></i> Asignación de menús por rol
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="views/empresas/index.php">
                            <i class="bi bi-building"></i> Empresas
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#usuariosMenu">
                            <i class="bi bi-people-fill"></i> Gestión de usuarios
                            <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="usuariosMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="views/usuarios/roles.php">
                                        <i class="bi bi-shield-lock"></i> Roles
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/usuarios/index.php">
                                        <i class="bi bi-person-plus"></i> Usuarios
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#timbradoMenu">
                            <i class="bi bi-file-earmark-check"></i> Timbrado CFDI
                            <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="timbradoMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="views/timbrado/metodos_pago.php">
                                        <i class="bi bi-credit-card"></i> Métodos de pago
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/timbrado/cadenas.php">
                                        <i class="bi bi-link-45deg"></i> Cadenas Timbrado
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/timbrado/timbrar.php">
                                        <i class="bi bi-send-check"></i> Timbrar
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="views/timbrado/cancelaciones.php">
                                        <i class="bi bi-x-circle"></i> Cancelaciones
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="views/reportes/index.php">
                            <i class="bi bi-graph-up"></i> Reportes
                        </a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div id="content">
        <!-- Topbar -->
        <nav id="topbar" class="navbar navbar-expand">
            <div class="container-fluid">
                <button id="sidebarToggle" class="btn btn-link text-dark">
                    <i class="bi bi-list"></i>
                </button>

                <div class="ms-auto d-flex align-items-center">
                    <div class="dropdown">
                        <a href="#" class="dropdown-toggle text-dark text-decoration-none d-flex align-items-center" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <img src="https://ui-avatars.com/api/?name=Admin&background=2e69f8&color=fff" alt="User" class="user-avatar">
                            <span>Administrador</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="views/usuarios/perfil.php"><i class="bi bi-person me-2"></i> Perfil</a></li>
                            <li><a class="dropdown-item" href="views/config/general.php"><i class="bi bi-gear me-2"></i> Configuración</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="controllers/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="container-fluid">
                <h4 class="page-title">Bienvenido al Sistema de Nómina</h4>
                <!-- El contenido específico de cada página irá aquí -->
            </div>
        </div>
    </div>

    <script>
        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('content').classList.toggle('expanded');
        });

        // Para dispositivos móviles
        function handleResize() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('collapsed');
                document.getElementById('content').classList.add('expanded');
            } else {
                document.getElementById('sidebar').classList.remove('collapsed');
                document.getElementById('content').classList.remove('expanded');
            }
        }

        // Ejecutar al cargar y al cambiar tamaño
        window.addEventListener('load', handleResize);
        window.addEventListener('resize', handleResize);
    </script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <script src="../assets/js/ajax-loader.js"></script>
</body>

</html>