<?php
// Verificar si ya hay una sesión activa antes de iniciar una nueva
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../config/config.php';
$systemConfig = getSystemConfig();
// Selección automática del dashboard: básico por defecto, principal si nombre/descr están definidos
$defaultDashboard = isBasicDashboardMode($systemConfig)
    ? 'views/dashboard_basic.php'
    : 'views/dashboard.php';
require_once __DIR__ . '/../models/MenuModel.php';
require_once __DIR__ . '/AvatarRender.php';

// Verificar modo mantenimiento
checkMaintenanceMode();

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

// Obtener el rol del usuario desde la sesión
$rolId = $_SESSION['user_data']['rol_id'] ?? $_SESSION['rol_id'] ?? null;

// Crear instancia del modelo de menús
$menuModel = new MenuModel();
$menus = array();

if ($rolId) {
    try {
        $menus = $menuModel->getMenusByRole($rolId);

        $hiddenMenuPaths = [
            'views/documentos/vinculacion.php',
            'views/documentos/config_visual.php'
        ];
        $menus = array_values(array_filter($menus, function($m) use ($hiddenMenuPaths) {
            $u = strtolower(trim($m['data_url'] ?? ''));
            if ($u === '') {
                return true;
            }
            foreach ($hiddenMenuPaths as $p) {
                if (strpos($u, strtolower($p)) !== false) {
                    return false;
                }
            }
            return true;
        }));
        
        // Determinar dashboard basado en los menús disponibles
        // Prioridad 1: Menú "Inicio" (ID 1)
        // Prioridad 2: Primer menú con data_url válido
        $foundDashboard = false;
        
        // Buscar ID 1
        foreach ($menus as $menu) {
            if ($menu['id'] == 1 && !empty($menu['data_url'])) {
                $defaultDashboard = $menu['data_url'];
                $foundDashboard = true;
                break;
            }
        }
        
        // Si no se encontró Inicio, usar el primero disponible
        if (!$foundDashboard) {
            foreach ($menus as $menu) {
                if (!empty($menu['data_url'])) {
                    $defaultDashboard = $menu['data_url'];
                    break;
                }
            }
        }
        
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
foreach ($submenus as $pid => $children) {
    $submenus[$pid] = array_values(array_filter($children, function($item) use ($submenus) {
        $hasChildren = isset($submenus[$item['id']]) && count($submenus[$item['id']]) > 0;
        $hasUrl = !empty($item['data_url']);
        return $hasChildren || $hasUrl;
    }));
    if (count($submenus[$pid]) === 0) {
        unset($submenus[$pid]);
    }
}
$menusPrincipales = array_values(array_filter($menusPrincipales, function($item) use ($submenus) {
    $hasChildren = isset($submenus[$item['id']]) && count($submenus[$item['id']]) > 0;
    $hasUrl = !empty($item['data_url']);
    return $hasChildren || $hasUrl;
}));
function renderMenuItem($item, $submenus, $isRoot = false) {
    if (isset($submenus[$item['id']]) && count($submenus[$item['id']]) > 0) {
        echo '<a class="nav-link" data-bs-toggle="collapse" href="#menu' . $item['id'] . '">';
        echo '<i class="' . htmlspecialchars($item['icono']) . '"></i> ';
        echo htmlspecialchars($item['nombre_menu']) . ' ';
        echo '<i class="bi bi-chevron-down"></i>';
        echo '</a>';
        echo '<div class="submenu collapse" id="menu' . $item['id'] . '">';
        echo '<ul class="nav flex-column">';
        foreach ($submenus[$item['id']] as $child) {
            echo '<li class="nav-item">';
            renderMenuItem($child, $submenus, false);
            echo '</li>';
        }
        echo '</ul>';
        echo '</div>';
    } else {
        if (empty($item['data_url'])) {
            return;
        }
        $activeClass = ($isRoot && ($item['id'] == 1)) ? ' active' : '';
        echo '<a class="nav-link' . $activeClass . '" href="#" data-url="' . htmlspecialchars($item['data_url']) . '">';
        echo '<i class="' . htmlspecialchars($item['icono']) . '"></i> ';
        echo htmlspecialchars($item['nombre_menu']);
        echo '</a>';
    }
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo getSystemNameOrDefault('Core'); ?></title>
    
    <!-- Favicon del sistema -->
    <link rel="icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo.png'; ?>">
    <link rel="shortcut icon" type="image/png" href="<?php echo BASE_URL; ?>assets/img/<?php echo $systemConfig['logo_sistema'] ?? 'logo.png'; ?>">
    
    <link href="<?php echo BASE_URL; ?>assets/libs/bootstrap/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/libs/bootstrap-icons/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/variables.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/dashboard.css">

    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/modals.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/avatar-fallback.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/form-switches.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/ui-utilities.css">

</head>

<body data-session-timeout="<?php echo ($systemConfig['session_timeout_minutos'] ?? SESSION_TIMEOUT_DEFAULT) * 60; ?>">

    <?php 
        // Tema para menú lateral (usa campo color_menu como selector de color del sidebar)
        $sidebarTheme = isset($systemConfig['color_menu']) ? strtolower($systemConfig['color_menu']) : 'default';
        // Validar contra paleta centralizada
        $sidebarTheme = in_array($sidebarTheme, ALLOWED_SIDEBAR_THEMES) ? $sidebarTheme : 'default';
        $sidebarClass = 'sidebar--' . $sidebarTheme;
    ?>

    <!-- Sidebar -->
    <nav id="sidebar" class="<?php echo $sidebarClass; ?>">
        <div class="sidebar-header">
            <h5><?php echo getSystemNameOrDefault('Core'); ?></h5>
            <div class="brand-subtitle"><?php echo $systemConfig['descripcion_sistema'] ?? 'Sistema de Gestión Empresarial'; ?><br>Ver.<?php echo $systemConfig['version_sistema'] ?? '1.0.0'; ?></div>
        </div>

        <div class="sidebar-menu-container">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <?php foreach ($menusPrincipales as $menu): ?>
                        <li class="nav-item">
                            <?php renderMenuItem($menu, $submenus, true); ?>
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
                         alt="<?php echo getSystemNameOrDefault('Core'); ?>" 
                         class="img-fluid" style="height: 96px; width: auto; object-fit: contain;">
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
                            <li><a class="dropdown-item" href="#" data-url="../views/usuarios/perfil.php"><i class="bi bi-person me-2"></i> Mi Perfil</a></li>
                            <li><a class="dropdown-item" href="#" onclick="mostrarInfoSistema()"><i class="bi bi-info-circle me-2"></i> Información del Sistema</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                         <li><a class="dropdown-item text-danger" href="<?php echo BASE_URL; ?>controllers/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión</a></li>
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
                    <a href="<?php echo BASE_URL; ?>controllers/logout.php" class="btn btn-danger">Salir</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Scripts -->
    <script>
        // Flag global de depuración y supresión de logs en producción
        // Activa temporalmente con: window.DEBUG = true
        window.DEBUG = window.DEBUG === true ? true : false;
        if (!window.DEBUG && typeof window !== 'undefined') {
            (function(){
                var noop = function(){};
                try {
                    if (window.console) {
                        console.log = noop;
                        console.debug = noop;
                        console.info = noop;
                        // Mantener warnings/errores visibles
                        console.warn = console.warn || noop;
                        console.error = console.error || noop;
                    }
                } catch (e) {}
            })();
        }

        const BASE_URL = '<?php echo BASE_URL; ?>';
        const DEFAULT_DASHBOARD_URL = '<?php echo $defaultDashboard; ?>';

        document.addEventListener('DOMContentLoaded', function() {
            // Limpieza defensiva al entrar al layout
            if (typeof window.cleanupModalsAndBackdrops === 'function') {
                window.cleanupModalsAndBackdrops();
            }
            const contenedor = document.querySelector('.main-content .container-fluid');

            

            function cargarVista(url) {
                // Cerrar modales/backdrops antes de navegar entre vistas
                if (typeof window.cleanupModalsAndBackdrops === 'function') {
                    window.cleanupModalsAndBackdrops();
                }
                const resolved = (window.resolveUrl && typeof window.resolveUrl === 'function')
                    ? window.resolveUrl(url)
                    : (function(u){
                        const s = String(u || '');
                        if (/^https?:\/\//i.test(s)) return s;
                        const clean = s.replace(/^\/+/, '').replace(/^(\.\.\/+)+/, '').replace(/^\.\//, '');
                        try { return new URL(clean, BASE_URL).toString(); } catch(_){ return BASE_URL + clean; }
                      })(url);
                fetch(resolved, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest'
                    }
                })
                    .then(res => {
                        if (!res.ok) throw new Error('No se pudo cargar la vista: ' + resolved);
                        
                        // Verificar si la respuesta es JSON (modo mantenimiento)
                        const contentType = res.headers.get('content-type');
                        if (contentType && contentType.includes('application/json')) {
                            return res.json();
                        }
                        return res.text();
                    })
                    .then(data => {
                        // Si es una respuesta de mantenimiento, redirigir
                        if (typeof data === 'object' && data.maintenance) {
                            window.location.href = data.redirect;
                            return;
                        }
                        
                        // Si es HTML normal, cargar la vista
                        contenedor.innerHTML = data;
                        ejecutarScriptsDesdeContenido(contenedor);
                    })
                    .catch(err => {
                        console.error('Error:', err);
                        contenedor.innerHTML = '<div class="alert alert-danger">Error al cargar la vista: ' + resolved + '</div>';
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
                
                // Re-registrar event listeners solamente para "Mi perfil" y recargar su timeline
                setTimeout(() => {
                    if (typeof registrarEventListenersPerfil === 'function' && document.getElementById('btnEditarPerfil')) {
                        registrarEventListenersPerfil();
                    }

                    const timelineEl = document.getElementById('actividadRecienteTimeline');
                    if (timelineEl && typeof cargarActividadReciente === 'function') {
                        try { cargarActividadReciente(); } catch (_) {}
                    }
                }, 100);
            }

            // Manejar clics en enlaces del menú
            document.addEventListener('click', function(e) {
                const enlace = e.target.closest('[data-url]');
                if (enlace) {
                    e.preventDefault();
                    const url = enlace.getAttribute('data-url');
                    if (url && url !== '#') {
                        const targetUrl = url;
                        cargarVista(targetUrl);
                        
                        // Actualizar estado activo
                        document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                        enlace.classList.add('active');
                    }
                }
            });

            // Cargar vista inicial según modo (Core o Principal) o forzar vía querystring
            (function(){
                try {
                    const qs = new URLSearchParams(window.location.search||'');
                    const view = qs.get('view');
                    const doc = qs.get('doc');
                    if (view) {
                        const url = doc ? (view + '?doc=' + encodeURIComponent(doc)) : view;
                        cargarVista(url);
                        return;
                    }
                } catch (_) {}
                cargarVista(DEFAULT_DASHBOARD_URL);
            })();
        });

        // Toggle sidebar
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.body.classList.toggle('sidebar-collapsed');
        });

        // Función para mostrar información del sistema (incluye logo del sistema)
        function mostrarInfoSistema() {
            const modal = document.createElement('div');
            modal.className = 'modal fade';
            modal.innerHTML = `
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title"><i class="bi bi-info-circle me-2"></i>Información del Sistema</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="text-center mb-3">
                                <img src="<?php echo BASE_URL . 'assets/img/' . ($systemConfig['logo_sistema'] ?? APP_LOGO); ?>" 
                                     alt="<?php echo getSystemNameOrDefault('Core'); ?>" 
                                     class="img-fluid" style="height: auto; max-height: 96px; width: auto;">
                            </div>
                            <div class="row">
                                <div class="col-sm-4"><strong>Sistema:</strong></div>
                                <div class="col-sm-8"><?php echo getSystemNameOrDefault('Core'); ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-sm-4"><strong>Versión:</strong></div>
                                <div class="col-sm-8"><?php echo $systemConfig['version_sistema'] ?? (defined('APP_VERSION') ? APP_VERSION : '1.0.0'); ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-sm-4"><strong>Usuario:</strong></div>
                                <div class="col-sm-8"><?php 
                                    $userData = $_SESSION['user_data'] ?? null;
                                    if ($userData && isset($userData['nombres'])) {
                                        echo htmlspecialchars($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
                                    } else {
                                        echo 'Usuario';
                                    }
                                    ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-sm-4"><strong>Rol:</strong></div>
                                <div class="col-sm-8"><?php echo defined('ROL_NOMBRE') ? ROL_NOMBRE : 'Sin rol'; ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-sm-4"><strong>Sesión iniciada:</strong></div>
                                <div class="col-sm-8"><?php echo date('Y-m-d H:i', $_SESSION['login_time'] ?? time()); ?></div>
                            </div>
                            <div class="row mt-2">
                                <div class="col-sm-4"><strong>PHP Version:</strong></div>
                                <div class="col-sm-8"><?php echo phpversion(); ?></div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cerrar</button>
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

    <!-- Bootstrap JS -->
    <script src="<?php echo BASE_URL; ?>assets/libs/bootstrap/js/bootstrap.bundle.min.js"></script>
    
    <!-- DataTables CSS (Local) -->
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/libs/datatables/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="<?php echo BASE_URL; ?>assets/css/datatables-custom.css">
    <!-- jQuery (Local) -->
    <script src="<?php echo BASE_URL; ?>assets/libs/jquery/jquery-3.7.1.min.js"></script>
    <!-- DataTables JS (Local). Si no está presente, se cargará CDN más abajo -->
    <script src="<?php echo BASE_URL; ?>assets/libs/datatables/js/jquery.dataTables.min.js"></script>
    <!-- DataTables: usar solo librerías locales para cumplir CSP -->
    <script>
        window.BASE_URL = '<?php echo BASE_URL; ?>';
    </script>
    <!-- Session Manager - Debe cargarse antes que otros scripts -->
    <script src="<?php echo BASE_URL; ?>assets/js/session-manager.js"></script>
    <!-- Utilidades HTTP compartidas -->
    <script src="<?php echo BASE_URL; ?>assets/js/http-utils.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/modal-handler.js"></script>
    <script src="<?php echo BASE_URL; ?>assets/js/datatables-init.js"></script>
</body>
</html>
