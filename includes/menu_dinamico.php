<?php
session_start();
require_once __DIR__ . '/../config/config.php';
$systemConfig = getSystemConfig();
require_once __DIR__ . '/../models/MenuModel.php';
require_once __DIR__ . '/avatar-render.php';

// Verificar modo mantenimiento
checkMaintenanceMode();

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

// Obtener el rol del usuario desde la sesión
$rolId = $_SESSION['user_data']['rol_id'] ?? null;

// Crear instancia del modelo de menús
$menuModel = new MenuModel();
$menus = array();

if ($rolId) {
    try {
        $menus = $menuModel->getMenusByRole($rolId);
    } catch (Exception $e) {
        error_log("Error al obtener menús: " . $e->getMessage());
        $menus = array();
    }
}

// Organizar menús en estructura jerárquica
$menusPrincipales = array();
$submenus = array();

foreach ($menus as $menu) {
    if ($menu['menu_padre_id'] === null || $menu['menu_padre_id'] == 0) {
        $menusPrincipales[] = $menu;
    } else {
        if (!isset($submenus[$menu['menu_padre_id']])) {
            $submenus[$menu['menu_padre_id']] = array();
        }
        $submenus[$menu['menu_padre_id']][] = $menu;
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?></title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="../assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo_ses.png'; ?>">
    
    <link href="../assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="../assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/modals.css">
    <link rel="stylesheet" href="../assets/css/avatar-fallback.css">
    <link rel="stylesheet" href="../assets/css/form-switches.css">
    <link rel="stylesheet" href="../assets/css/datatables-custom.css">
    <link rel="stylesheet" href="../assets/css/ui-utilities.css">
</head>

<body data-session-timeout="<?php echo ($systemConfig['session_timeout_minutos'] ?? 30) * 60; ?>">

    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h5><?php echo $systemConfig['nombre_sistema'] ?? 'SES Core'; ?></h5>
            <div class="brand-subtitle"><?php echo $systemConfig['descripcion_sistema'] ?? 'Sistema de Gestión Empresarial'; ?><br>Ver.<?php echo $systemConfig['version_sistema'] ?? '1.0.0'; ?></div>
        </div>

        <div class="sidebar-menu-container">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <?php foreach ($menusPrincipales as $menu): ?>
                        <li class="nav-item">
                            <?php if (isset($submenus[$menu['id']]) && count($submenus[$menu['id']]) > 0): ?>
                                <!-- Menú con submenús -->
                                <a class="nav-link" data-bs-toggle="collapse" href="#menu<?php echo $menu['id']; ?>">
                                    <i class="<?php echo htmlspecialchars($menu['icono']); ?>"></i> 
                                    <?php echo htmlspecialchars($menu['nombre_menu']); ?> 
                                    <i class="bi bi-chevron-down"></i>
                                </a>
                                <div class="submenu collapse" id="menu<?php echo $menu['id']; ?>">
                                    <ul class="nav flex-column">
                                        <?php foreach ($submenus[$menu['id']] as $submenu): ?>
                                            <li class="nav-item">
                                                <a class="nav-link" href="#" data-url="<?php echo htmlspecialchars($submenu['data_url']); ?>">
                                                    <i class="<?php echo htmlspecialchars($submenu['icono']); ?>"></i> 
                                                    <?php echo htmlspecialchars($submenu['nombre_menu']); ?>
                                                </a>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php else: ?>
                                <!-- Menú simple -->
                                <a class="nav-link <?php echo $menu['id'] == 1 ? 'active' : ''; ?>" href="#" data-url="<?php echo htmlspecialchars($menu['data_url']); ?>">
                                    <i class="<?php echo htmlspecialchars($menu['icono']); ?>"></i> 
                                    <?php echo htmlspecialchars($menu['nombre_menu']); ?>
                                </a>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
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

                <!-- Logo del sistema centrado -->
                <div class="d-flex justify-content-center align-items-center flex-grow-1">
                    <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? APP_LOGO); ?>" 
                     alt="<?php echo $systemConfig['nombre_sistema'] ?? 'SES Nómina'; ?>" 
                     class="max-h-50 max-w-200 h-auto obj-contain">
                </div>

                <div class="ms-auto d-flex align-items-center">
                    <div class="dropdown">
                        <a href="#" class="dropdown-toggle text-dark text-decoration-none d-flex align-items-center" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                            <?php echo renderUserAvatar(); ?>
                            <div class="ms-2 d-none d-md-block">
                                <div class="fw-semibold small">
                                    <?php 
                                    $userData = $_SESSION['user_data'] ?? null;
                                    if ($userData && isset($userData['nombres'])) {
                                        echo htmlspecialchars($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
                                    } else {
                                        echo 'Usuario';
                                    }
                                    ?>
                                </div>
                                <div class="text-muted small">
                                    <?php echo defined('ROL_NOMBRE') ? ROL_NOMBRE : 'Sin rol'; ?>
                                </div>
                            </div>
                            <span class="d-md-none"><?php echo defined('ROL_NOMBRE') ? ROL_NOMBRE : 'Usuario'; ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow" aria-labelledby="userDropdown">
                            <li class="dropdown-header">
                                <div class="d-flex align-items-center">
                                    <?php echo renderUserAvatar(); ?>
                                    <div class="ms-2">
                                        <div class="fw-semibold small">
                                            <?php 
                                            if ($userData && isset($userData['nombres'])) {
                                                echo htmlspecialchars($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
                                            } else {
                                                echo 'Usuario';
                                            }
                                            ?>
                                        </div>
                                        <div class="text-muted small">
                                            <?php 
                                            if ($userData && isset($userData['email'])) {
                                                echo htmlspecialchars($userData['email']);
                                            }
                                            ?>
                                        </div>
                                    </div>
                                </div>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="#" data-url="../views/usuarios/perfil.php"><i class="bi bi-person me-2"></i> Mi Perfil</a></li>
                            <li><a class="dropdown-item" href="#" onclick="mostrarInfoSistema()"><i class="bi bi-info-circle me-2"></i> Información del Sistema</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item text-danger" href="../controllers/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión</a></li>
                        </ul>
                    </div>
                </div>
            </div>
        </nav>

        <!-- Main Content -->
        <div class="main-content">
            <div class="container-fluid">
                <!-- Contenido dinámico -->
            </div>
        </div>
    </div>
    <div class="modal fade" data-bs-backdrop="static" data-bs-keyboard="false" id="sessionModal" tabindex="-1" aria-labelledby="sessionModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-warning">
                <div class="modal-header bg-warning text-dark">
                    <h5 class="modal-title" id="sessionModalLabel">Sesión a punto de expirar</h5>
                </div>
                <div class="modal-body">
                    Tu sesión está a punto de expirar por inactividad.<br>
                    ¿Deseas extender tu sesión?
                </div>
                <div class="modal-footer">
                    <button type="button" id="keepSessionAlive" class="btn btn-success" data-bs-dismiss="modal">Seguir conectado</button>
                    <a href="../controllers/logout.php" class="btn btn-danger">Salir</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const contenedor = document.querySelector('.main-content .container-fluid');

            function cargarVista(url) {
                fetch(url)
                    .then(res => {
                        if (!res.ok) throw new Error('No se pudo cargar la vista: ' + url);
                        return res.text();
                    })
                    .then(html => {
                        contenedor.innerHTML = html;
                        ejecutarScriptsDesdeContenido(contenedor);
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        contenedor.innerHTML = '<div class="alert alert-danger">Error al cargar la vista: ' + url + '</div>';
                    });
            }

            function ejecutarScriptsDesdeContenido(contenedor) {
                const scripts = contenedor.querySelectorAll('script');
                scripts.forEach(script => {
                    const nuevoScript = document.createElement('script');
                    if (script.src) {
                        nuevoScript.src = script.src;
                    } else {
                        nuevoScript.textContent = script.textContent;
                    }
                    document.head.appendChild(nuevoScript);
                });
            }

            // Manejar clics en enlaces del menú
            document.addEventListener('click', function(e) {
                const enlace = e.target.closest('[data-url]');
                if (enlace) {
                    e.preventDefault();
                    const url = enlace.getAttribute('data-url');
                    if (url && url !== '#') {
                        cargarVista(url);
                        
                        // Actualizar estado activo
                        document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                        enlace.classList.add('active');
                    }
                }
            });

            // Cargar vista inicial
            cargarVista('../views/dashboard.php');
        });

        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.body.classList.toggle('sidebar-collapsed');
        });

        // Función para mostrar información del sistema
        function mostrarInfoSistema() {
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header bg-info text-white">
                            <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                            <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="row g-3">
                                <div class="col-12">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-gear text-primary me-2"></i>
                                        <strong>Sistema de Nómina</strong>
                                    </div>
                                    <small class="text-muted">Versión 1.0.0</small>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-person-badge text-success me-2"></i>
                                        <strong>Usuario Actual</strong>
                                    </div>
                                    <small class="text-muted"><?php echo htmlspecialchars(($_SESSION['user_data']['nombres'] ?? '') . ' ' . ($_SESSION['user_data']['apellidos'] ?? '')); ?></small>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-shield-check text-warning me-2"></i>
                                        <strong>Rol</strong>
                                    </div>
                                    <small class="text-muted"><?php echo defined('ROL_NOMBRE') ? ROL_NOMBRE : 'Sin rol'; ?></small>
                                </div>
                                <div class="col-12">
                                    <div class="d-flex align-items-center mb-2">
                                        <i class="bi bi-clock text-info me-2"></i>
                                        <strong>Sesión iniciada</strong>
                                    </div>
                                    <small class="text-muted">${new Date().toLocaleString('es-ES')}</small>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cerrar</button>
                        </div>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            
            // Crear instancia del modal con backdrop estático
            const bsModal = new bootstrap.Modal(modal, {
                backdrop: 'static',
                keyboard: false
            });
            
            // Gestión de foco para modales estáticos
            modal.addEventListener('hide.bs.modal', function(e) {
                const activeElement = document.activeElement;
                if (activeElement && modal.contains(activeElement)) {
                    activeElement.blur();
                }
            });
            
            modal.addEventListener('hidden.bs.modal', function() {
                const activeElement = document.activeElement;
                if (activeElement && modal.contains(activeElement)) {
                    activeElement.blur();
                }
                modal.remove();
            });
            
            bsModal.show();
        }
    </script>

    <script src="../assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- Session Manager - Debe cargarse antes que otros scripts -->
    <script src="../assets/js/session-manager.js"></script>
</body>
</html>