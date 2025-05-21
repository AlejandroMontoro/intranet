<?php

/**
 * Archivo de configuración principal para SES Nómina
 * Contiene constantes, configuración de base de datos y rutas del sistema
 */

// Evitar acceso directo
if (!defined('BASEPATH')) {
    define('BASEPATH', true);
}

// Zona horaria
date_default_timezone_set('America/Mexico_City');

// =====================
// Rutas del sistema
// =====================
define('ROOT_PATH', dirname(__DIR__)); // Ruta del sistema de archivos
define('VIEWS_PATH', ROOT_PATH . '/views');
define('CONTROLLERS_PATH', ROOT_PATH . '/controllers');
define('MODELS_PATH', ROOT_PATH . '/models');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');
define('CONFIG_PATH', ROOT_PATH . '/config');

// URL base (para enlaces en el navegador)
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/ses-nomina/';
define('BASE_URL', $base_url);

// =====================
// Configuración de la base de datos
// =====================
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'ses_nomina');
define('DB_CHARSET', 'utf8mb4');

// =====================
// Función de conexión
// =====================
function getDbConnection()
{
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }

    $conn->set_charset(DB_CHARSET);
    return $conn;
}

// =====================
// Configuración del sistema
// =====================
function getSystemConfig()
{
    $conn = getDbConnection();
    $sql = "SELECT * FROM configuracion_sistema WHERE id = 1";
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $config = $result->fetch_assoc();
        $conn->close();
        return $config;
    }

    $conn->close();
    return null;
}

$system_config = getSystemConfig();

if ($system_config) {
    define('APP_NAME', $system_config['nombre_sistema']);
    define('APP_DESCRIPTION', $system_config['descripcion_sistema']);
    define('APP_VERSION', $system_config['version_sistema']);
    define('APP_LOGO', $system_config['logo_sistema']);
    define('SESSION_TIMEOUT', $system_config['session_timeout_minutos'] * 60);
    define('MAINTENANCE_MODE', $system_config['modo_mantenimiento']);
    define('MAINTENANCE_MESSAGE', $system_config['mensaje_mantenimiento']);
} else {
    define('APP_NAME', '{Nombre del Sistema}');
    define('APP_DESCRIPTION', '{Descripción del Sistema}');
    define('APP_VERSION', '1.0.0');
    define('APP_LOGO', '../assets/img/logo_ses.png');
    define('SESSION_TIMEOUT', 1800); // 30 minutos
    define('MAINTENANCE_MODE', false);
    define('MAINTENANCE_MESSAGE', '');
}

// =====================
// Funciones utilitarias
// =====================
function loadView($view, $data = [])
{
    if (!empty($data)) extract($data);

    $view_path = VIEWS_PATH . '/' . $view . '.php';

    if (file_exists($view_path)) {
        require_once $view_path;
    } else {
        die("Error: Vista '$view' no encontrada");
    }
}

function redirect($url)
{
    header('Location: ' . BASE_URL . $url);
    exit;
}

function sanitizeInput($data)
{
    return htmlspecialchars(stripslashes(trim($data)));
}

function showMessage($message, $type = 'info')
{
    $alertClass = 'alert-info';

    switch ($type) {
        case 'success':
            $alertClass = 'alert-success';
            break;
        case 'error':
            $alertClass = 'alert-danger';
            break;
        case 'warning':
            $alertClass = 'alert-warning';
            break;
    }

    return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                ' . $message . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}

function isAuthenticated()
{
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function checkSessionTimeout()
{
    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];

        if ($inactive_time >= SESSION_TIMEOUT) {
            session_unset();
            session_destroy();
            redirect('views/auth/login.php?expired=1');
        }
    }

    $_SESSION['last_activity'] = time();
}

function checkMaintenanceMode()
{
    if (MAINTENANCE_MODE && !isset($_SESSION['admin_override'])) {
        
        include_once VIEWS_PATH . '/mantenimiento/mantenimiento.php';
        exit;
    }
}

// =====================
// Datos del usuario
// =====================
function getUsuario()
{
    $conn = getDbConnection();
    $sql = "SELECT * FROM usuarios u
            INNER JOIN roles r ON u.rol_id = r.id
            WHERE u.id = " . intval($_SESSION['user_id']);
    $result = $conn->query($sql);

    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        $conn->close();
        return $user;
    }

    $conn->close();
    return null;
}

if (isset($_SESSION['user_id'])) {
    $user = getUsuario();

    if ($user) {
        define('ROL_ID', $user['rol_id']);
        define('ROL_NOMBRE', $user['nombre_rol']);
    }
}

// =====================
// Menús del usuario
// =====================
function getUserMenus($rol_id = ROL_ID)
{
    $conn = getDbConnection();
    $sql = "SELECT m.* FROM menus m 
            INNER JOIN menu_roles mr ON m.id = mr.menu_id 
            WHERE mr.rol_id = ? 
            ORDER BY m.orden ASC";

    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $rol_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $menus = [];
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $menus[] = $row;
        }
    }

    $stmt->close();
    $conn->close();
    return $menus;
}

// =====================
// Inicializar sesión y seguridad
// =====================
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (isAuthenticated()) {
    checkSessionTimeout();
}

checkMaintenanceMode();
