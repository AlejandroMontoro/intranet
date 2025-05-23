<?php
session_start();
require_once '../config/config.php';

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <link rel="stylesheet" href="../assets/css/variables.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
    <link rel="stylesheet" href="../assets/css/modals.css">
</head>

<body data-session-timeout="<?php echo SESSION_TIMEOUT ?>">

    <!-- Sidebar -->
    <nav id="sidebar">
        <div class="sidebar-header">
            <h5><?php echo APP_NAME ?></h5>
            <div class="brand-subtitle"><?php echo APP_DESCRIPTION ?><br>Ver.<?php echo APP_VERSION ?></div>
        </div>

        <div class="sidebar-menu-container">
            <div class="sidebar-menu">
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <a class="nav-link active" href="#" data-url="../views/dashboard.php">
                            <i class="bi bi-house-door"></i> Inicio
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#configMenu">
                            <i class="bi bi-sliders"></i> Configuración <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="configMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/configuracion/configuracionSistema.php">
                                        <i class="bi bi-gear"></i> Datos generales del sistema
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/configuracion/menus.php">
                                        <i class="bi bi-list-ul"></i> Gestión de Menús
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/config/menu_roles.php">
                                        <i class="bi bi-person-lock"></i> Asignación de menús por rol
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#" data-url="../views/mantenimiento/mantenimiento.php">
                            <i class="bi bi-buildings"></i> Empresas
                        </a>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#usuariosMenu">
                            <i class="bi bi-people-fill"></i> Gestión de usuarios <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="usuariosMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/usuarios/roles.php">
                                        <i class="bi bi-shield-lock"></i> Roles
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/usuarios/index.php">
                                        <i class="bi bi-person-plus"></i> Usuarios
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" data-bs-toggle="collapse" href="#timbradoMenu">
                            <i class="bi bi-file-earmark-check"></i> Timbrado CFDI <i class="bi bi-chevron-down"></i>
                        </a>
                        <div class="submenu collapse" id="timbradoMenu">
                            <ul class="nav flex-column">
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/timbrado/metodos_pago.php">
                                        <i class="bi bi-credit-card"></i> Métodos de pago
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/timbrado/cadenas.php">
                                        <i class="bi bi-link-45deg"></i> Cadenas Timbrado
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/timbrado/timbrar.php">
                                        <i class="bi bi-send-check"></i> Timbrar
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a class="nav-link" href="#" data-url="../views/timbrado/cancelaciones.php">
                                        <i class="bi bi-x-circle"></i> Cancelaciones
                                    </a>
                                </li>
                            </ul>
                        </div>
                    </li>

                    <li class="nav-item">
                        <a class="nav-link" href="#" data-url="../views/reportes/index.php">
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
                            <img src="https://ui-avatars.com/api/?name=<?php echo ROL_NOMBRE ?>&background=2e69f8&color=fff" alt="User" class="user-avatar">
                            <span><?php echo ROL_NOMBRE ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                            <li><a class="dropdown-item" href="#" data-url="../views/usuarios/perfil.php"><i class="bi bi-person me-2"></i> Perfil</a></li>
                            <li><a class="dropdown-item" href="#" data-url="../views/config/general.php"><i class="bi bi-gear me-2"></i> Configuración</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="../controllers/logout.php"><i class="bi bi-box-arrow-right me-2"></i> Cerrar sesión</a></li>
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
                        contenedor.innerHTML = `<div class="alert alert-danger">Error al cargar: ${url}</div>`;
                        console.error(err);
                    });
            }

            function ejecutarScriptsDesdeContenido(container) {
                const scripts = container.querySelectorAll('script');
                scripts.forEach(script => {
                    const nuevoScript = document.createElement('script');
                    if (script.src) {
                        nuevoScript.src = script.src;
                        nuevoScript.async = false;
                    } else {
                        nuevoScript.textContent = script.textContent;
                    }
                    document.body.appendChild(nuevoScript);
                });
            }

            // Delegación para links con data-url
            document.body.addEventListener('click', function(e) {
                const target = e.target.closest('.nav-link[data-url], .dropdown-item[data-url]');
                if (target) {
                    e.preventDefault();
                    const url = target.getAttribute('data-url');
                    if (url) {
                        cargarVista(url);
                        actualizarMenuActivo(target);
                    }
                }
            });

            function actualizarMenuActivo(enlaceActivo) {
                // Quita 'active' de todos los nav-link
                document.querySelectorAll('.nav-link').forEach(link => link.classList.remove('active'));
                document.querySelectorAll('.dropdown-item').forEach(link => link.classList.remove('active'));

                // Agrega 'active' al enlace que fue clickeado
                enlaceActivo.classList.add('active');

                // Si está dentro de un submenu, asegúrate de expandir el menú padre
                const submenu = enlaceActivo.closest('.submenu');
                if (submenu && !submenu.classList.contains('show')) {
                    new bootstrap.Collapse(submenu, {
                        toggle: true
                    });
                }
            }


            // Carga inicial del dashboard
            cargarVista('../views/dashboard.php');

            //Validacion de sesion

            var timeout = parseInt(document.body.dataset.sessionTimeout); // en segundos
            var showModalSecondsBefore = 60; // mostrar modal 1 minuto antes
            var sessionModal = new bootstrap.Modal(document.getElementById('sessionModal'), {backdrop: 'static', keyboard: false});
            let timerId;

            function startInactivityTimer() {
                clearTimeout(timerId);

                timerId = setTimeout(() => {
                    sessionModal.show();
                }, (timeout - showModalSecondsBefore) * 1000);
            }

            // Escucha cualquier interacción para reiniciar el contador
            ['click', 'mousemove', 'keypress'].forEach(evt =>
                document.addEventListener(evt, startInactivityTimer)
            );

            // Cuando el usuario da clic en "Seguir conectado"
            document.getElementById('keepSessionAlive').addEventListener('click', () => {
                fetch('<?= BASE_URL ?>keep_alive.php'); // archivo que actualiza la sesión
                startInactivityTimer();
            });

            startInactivityTimer();

        });

        // Sidebar toggle
        document.getElementById('sidebarToggle').addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('collapsed');
            document.getElementById('content').classList.toggle('expanded');
        });

        function handleResize() {
            if (window.innerWidth <= 768) {
                document.getElementById('sidebar').classList.add('collapsed');
                document.getElementById('content').classList.add('expanded');
            } else {
                document.getElementById('sidebar').classList.remove('collapsed');
                document.getElementById('content').classList.remove('expanded');
            }
        }

        window.addEventListener('load', handleResize);
        window.addEventListener('resize', handleResize);
    </script>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Modal Handler Script -->
    <script src="../assets/js/modal-handler.js"></script>

    <script>
        // Ejemplo de uso del sistema de modales
        // Puedes descomentar estas líneas para probar los diferentes tipos de modales
        /*
        document.addEventListener('DOMContentLoaded', function() {
            // ModalHandler.success('Operación completada con éxito');
            // ModalHandler.error('Ha ocurrido un error');
            // ModalHandler.warning('Advertencia: esta acción no se puede deshacer');
            // ModalHandler.info('Información importante');
        });
        */
    </script>
</body>

</html>