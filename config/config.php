<?php
/**
 * Archivo de configuración principal para SES Nómina
 * Contiene constantes, configuración de base de datos y rutas del sistema
 */

// Evitar acceso directo al archivo
if (!defined('BASEPATH')) {
    define('BASEPATH', true);
}

// Configuración de zona horaria
date_default_timezone_set('America/Mexico_City');

// Rutas del sistema
define('ROOT_PATH', dirname(__DIR__));
define('VIEWS_PATH', ROOT_PATH . '/views');
define('CONTROLLERS_PATH', ROOT_PATH . '/controllers');
define('MODELS_PATH', ROOT_PATH . '/models');
define('INCLUDES_PATH', ROOT_PATH . '/includes');
define('ASSETS_PATH', ROOT_PATH . '/assets');

// URL base (ajustar según la configuración del servidor)
$base_url = 'http://' . $_SERVER['HTTP_HOST'] . '/ses-nomina/';
define('BASE_URL', $base_url);

// Configuración de la base de datos
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'root');
define('DB_NAME', 'ses_nomina');
define('DB_CHARSET', 'utf8mb4');

/**
 * Función para conectar a la base de datos
 * @return mysqli Conexión a la base de datos
 */
function getDbConnection() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    
    // Verificar conexión
    if ($conn->connect_error) {
        die("Error de conexión: " . $conn->connect_error);
    }
    
    // Establecer charset
    $conn->set_charset(DB_CHARSET);
    
    return $conn;
}

/**
 * Función para obtener la configuración del sistema desde la base de datos
 * @return array Configuración del sistema
 */
function getSystemConfig() {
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

// Cargar configuración del sistema desde la base de datos
$system_config = getSystemConfig();

// Definir constantes basadas en la configuración de la base de datos
if ($system_config) {
    define('APP_NAME', $system_config['nombre_sistema']);
    define('APP_DESCRIPTION', $system_config['descripcion_sistema']);
    define('APP_VERSION', $system_config['version_sistema']);
    define('APP_LOGO', $system_config['logo_sistema']);
    define('SESSION_TIMEOUT', $system_config['session_timeout_minutos'] * 60); // Convertir a segundos
    define('MAINTENANCE_MODE', $system_config['modo_mantenimiento']);
    define('MAINTENANCE_MESSAGE', $system_config['mensaje_mantenimiento']);
} else {
    // Valores predeterminados en caso de que no se pueda acceder a la base de datos
    define('APP_NAME', 'SES Nómina');
    define('APP_DESCRIPTION', 'Sistema de timbrado y gestión de nómina electrónica');
    define('APP_VERSION', '1.0.0');
    define('APP_LOGO', '../assets/img/logo_ses.png');
    define('SESSION_TIMEOUT', 30 * 60); // 30 minutos en segundos
    define('MAINTENANCE_MODE', false);
    define('MAINTENANCE_MESSAGE', '');
}

/**
 * Función para cargar vistas
 * @param string $view Nombre de la vista
 * @param array $data Datos para pasar a la vista
 */
function loadView($view, $data = []) {
    // Extraer datos para que estén disponibles en la vista
    if (!empty($data)) {
        extract($data);
    }
    
    $view_path = VIEWS_PATH . '/' . $view . '.php';
    
    if (file_exists($view_path)) {
        require_once $view_path;
    } else {
        die("Error: Vista '$view' no encontrada");
    }
}

/**
 * Función para redireccionar
 * @param string $url URL a redireccionar
 */
function redirect($url) {
    header('Location: ' . BASE_URL . $url);
    exit;
}

/**
 * Función para sanitizar entradas
 * @param string $data Datos a sanitizar
 * @return string Datos sanitizados
 */
function sanitizeInput($data) {
    $data = trim($data);
    $data = stripslashes($data);
    $data = htmlspecialchars($data);
    return $data;
}

/**
 * Función para mostrar mensajes de error o éxito
 * @param string $message Mensaje a mostrar
 * @param string $type Tipo de mensaje (success, error, warning, info)
 * @return string HTML del mensaje
 */
function showMessage($message, $type = 'info') {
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

/**
 * Función para verificar si el usuario está autenticado
 * @return bool True si está autenticado, false en caso contrario
 */
function isAuthenticated() {
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

/**
 * Función para verificar el tiempo de sesión
 * Cierra la sesión si ha expirado
 */
function checkSessionTimeout() {
    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];
        
        if ($inactive_time >= SESSION_TIMEOUT) {
            // Sesión expirada
            session_unset();
            session_destroy();
            redirect('views/auth/login.php?expired=1');
        }
    }
    
    // Actualizar tiempo de última actividad
    $_SESSION['last_activity'] = time();
}

/**
 * Función para verificar si el sistema está en modo mantenimiento
 * Redirecciona a la página de mantenimiento si es necesario
 */
function checkMaintenanceMode() {
    if (MAINTENANCE_MODE && !isset($_SESSION['admin_override'])) {
        // Redirigir a página de mantenimiento
        include_once VIEWS_PATH . '/maintenance.php';
        exit;
    }
}

/**
 * Función para obtener el menú del usuario según su rol
 * @param int $rol_id ID del rol del usuario
 * @return array Menús disponibles para el usuario
 */
function getUserMenus($rol_id) {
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

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Verificar tiempo de sesión si el usuario está autenticado
if (isAuthenticated()) {
    checkSessionTimeout();
}

// Verificar si el sistema está en modo mantenimiento
checkMaintenanceMode();
?>