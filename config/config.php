<?php

/**
 * Archivo de configuración principal para Intranet
 * Contiene constantes, configuración de base de datos y rutas del sistema
 * Incluye cargador de variables de entorno integrado
 */

// Evitar acceso directo
if (!defined('BASEPATH')) {
    define('BASEPATH', true);
}

// =====================
// Cargador de variables de entorno integrado
// =====================

/**
 * Carga variables desde archivo .env
 */
function loadEnv($path = null) {
    if ($path === null) {
        $path = dirname(__DIR__) . '/.env';
    }
    
    if (!file_exists($path)) {
        // En desarrollo, mostrar error. En producción, continuar con valores por defecto
        if (defined('APP_ENV') && APP_ENV === 'development') {
            error_log("Archivo .env no encontrado en: $path");
        }
        return;
    }
    
    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    
    foreach ($lines as $line) {
        // Ignorar comentarios
        if (strpos(trim($line), '#') === 0) {
            continue;
        }
        
        // Buscar líneas con formato KEY=VALUE
        if (strpos($line, '=') !== false) {
            list($key, $value) = explode('=', $line, 2);
            $key = trim($key);
            $value = trim($value);
            
            // Remover comillas si existen
            if (preg_match('/^"(.*)"$/', $value, $matches)) {
                $value = $matches[1];
            } elseif (preg_match("/^'(.*)'$/", $value, $matches)) {
                $value = $matches[1];
            }
            
            // Convertir valores booleanos
            if (strtolower($value) === 'true') {
                $value = true;
            } elseif (strtolower($value) === 'false') {
                $value = false;
            }
            
            // Establecer variable de entorno
            $_ENV[$key] = $value;
            putenv("$key=$value");
        }
    }
}

/**
 * Obtener variable de entorno con valor por defecto
 */
function env($key, $default = null) {
    $value = $_ENV[$key] ?? getenv($key);
    
    if ($value === false) {
        return $default;
    }
    
    return $value;
}

// Cargar variables de entorno automáticamente
loadEnv();

// Iniciar sesión si no está iniciada
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// =====================
// Constantes técnicas (desde .env)
// =====================
define('APP_ENV', env('APP_ENV', 'production'));
define('APP_DEBUG', env('APP_DEBUG', false));

// =====================
// Configuración de sesiones (técnica desde .env)
// =====================
define('SESSION_TIMEOUT_DEFAULT', env('SESSION_TIMEOUT_DEFAULT', 60));

// Nota: APP_NAME, APP_DESCRIPTION, APP_VERSION, SESSION_TIMEOUT_MINUTES
// se obtienen dinámicamente de la base de datos via getSystemConfig()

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

 $base_url_path = env('BASE_URL_PATH', '/intranet');
 $docroot = isset($_SERVER['DOCUMENT_ROOT']) ? rtrim($_SERVER['DOCUMENT_ROOT'], "\\/ ") : '';
 if ($docroot !== '' && preg_match('/[\\\\\/]intranet$/', $docroot)) {
     $base_url_path = '/';
 }
 $http_host = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
 $base_url = 'http://' . $http_host . rtrim($base_url_path, '/') . '/';
define('BASE_URL', $base_url);
define('STORAGE_PATH', ROOT_PATH . '/storage');
define('STORAGE_DOCUMENTOS_PATH', STORAGE_PATH . '/documentos');
define('STORAGE_VENCIDOS_PATH', STORAGE_PATH . '/documentos_vencidos');
define('STORAGE_ELIMINADOS_PATH', STORAGE_PATH . '/documentos_eliminados');
define('STORAGE_URL_BASE', BASE_URL . 'storage/');

// Incluir mapa de mensajes del lado servidor para disponer de getMsg()
require_once __DIR__ . '/messages.php';

 

// =====================
// Paleta permitida de temas del sidebar (centralizada)
// =====================
if (!defined('ALLOWED_SIDEBAR_THEMES')) {
    define('ALLOWED_SIDEBAR_THEMES', [
        'default','dark','primary','indigo','success','navy','secondary','danger','orange',
        'serdina-gold','charcoal','gray-98','jet','rc-red','rc-blue','kwx-red','cordina-red','cordina-green','oceano-blue'
    ]);
}

// =====================
// Configuración de la base de datos
// =====================
define('DB_HOST', env('DB_HOST', 'localhost'));
define('DB_USER', env('DB_USER', 'root'));
define('DB_PASS', env('DB_PASS', 'root'));
define('DB_NAME', env('DB_NAME', 'intranet'));
define('DB_CHARSET', env('DB_CHARSET', 'utf8mb4'));

define('RELOJ_DB_HOST', env('RELOJ_DB_HOST', 'reloj.corprama.com.mx'));
define('RELOJ_DB_USER', env('RELOJ_DB_USER', 'relojses'));
define('RELOJ_DB_PASS', env('RELOJ_DB_PASS', '2021.Pr0dr3l'));
define('RELOJ_DB_NAME', env('RELOJ_DB_NAME', 'reloj_checador'));
define('RELOJ_DB_CHARSET', env('RELOJ_DB_CHARSET', 'utf8mb4'));

// Eliminado helper table_name(): las consultas usan nombres de tabla fijos `core_*`

// =====================
// Función de conexión optimizada
// =====================
/**
 * Obtiene una conexión optimizada a la base de datos
 * Optimización: Configuración de conexión para mejor rendimiento
 * 
 * @return mysqli|null Conexión a la base de datos o null si falla
 */
function getDbConnection()
{
    static $conn = null;
    
    // Reutilizar conexión existente si está disponible y activa
    if ($conn !== null && $conn->ping()) {
        return $conn;
    }
    
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if ($conn->connect_error) {
        error_log("Error de conexión a la base de datos: " . $conn->connect_error);
        die("Error de conexión: " . $conn->connect_error);
    }

    // Configuraciones de optimización
    $conn->set_charset(DB_CHARSET);
    
    // Optimizaciones de rendimiento para MySQL
    $conn->query("SET SESSION sql_mode = 'STRICT_TRANS_TABLES,NO_ZERO_DATE,NO_ZERO_IN_DATE,ERROR_FOR_DIVISION_BY_ZERO'");
    $conn->query("SET SESSION innodb_lock_wait_timeout = 5");
    $conn->query("SET SESSION query_cache_type = ON");
    
    return $conn;
}

function getRelojDbConnection()
{
    static $conn = null;
    if ($conn !== null && $conn->ping()) {
        return $conn;
    }
    $conn = new mysqli(RELOJ_DB_HOST, RELOJ_DB_USER, RELOJ_DB_PASS, RELOJ_DB_NAME);
    if ($conn->connect_error) {
        error_log("Error de conexión a la base de datos Reloj: " . $conn->connect_error);
        die("Error de conexión: " . $conn->connect_error);
    }
    $conn->set_charset(RELOJ_DB_CHARSET);
    return $conn;
}

function relojSelectAll($sql, $types = '', $params = [])
{
    $trim = ltrim($sql);
    if (!preg_match('/^SELECT\s/i', $trim)) {
        return ['success' => false, 'message' => 'Solo se permiten consultas SELECT', 'code' => 'READ_ONLY_ENFORCED'];
    }
    $conn = getRelojDbConnection();
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        return ['success' => false, 'message' => 'Error preparando consulta', 'code' => 'DB_ERROR'];
    }
    if ($types && !empty($params)) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $rows = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
    $stmt->close();
    return ['success' => true, 'data' => $rows];
}

function relojSelectOne($sql, $types = '', $params = [])
{
    $r = relojSelectAll($sql, $types, $params);
    if (!$r || !$r['success']) return $r;
    $row = isset($r['data'][0]) ? $r['data'][0] : null;
    return ['success' => true, 'data' => $row];
}

// =====================
// Configuración del sistema optimizada
// =====================
/**
 * Obtiene la configuración del sistema desde la base de datos
 * Optimización: Cache estático y consulta optimizada
 * 
 * @param bool $forceRefresh Forzar actualización del cache
 * @return array|null Configuración del sistema o null si no se encuentra
 */
function getSystemConfig($forceRefresh = false)
{
    static $configCache = null;
    static $cacheTimestamp = null;
    static $cacheTimeout = 300; // 5 minutos
    
    // Verificar cache válido
    if (!$forceRefresh && $configCache !== null && $cacheTimestamp !== null) {
        $cacheAge = time() - $cacheTimestamp;
        if ($cacheAge < $cacheTimeout) {
            return $configCache;
        }
    }
    
    $conn = getDbConnection();
    if (!$conn) {
        error_log("Error: No se pudo conectar a la base de datos en getSystemConfig()");
        return null;
    }

    // Consulta optimizada con campos específicos
    // Incluir opcionalmente 'color_menu' si la columna existe
    $columns = "id, nombre_sistema, descripcion_sistema, logo_sistema, 
                session_timeout_minutos, modo_mantenimiento, mensaje_mantenimiento, 
                version_sistema, email_administrador, email_cc";

    // Verificar existencia de columna color_menu de forma segura
    $configTable = 'core_configuracion_sistema';
    $colStmt = $conn->prepare("SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = ? AND TABLE_NAME = ? AND COLUMN_NAME = 'color_menu' LIMIT 1");
    if ($colStmt) {
        $dbName = DB_NAME;
        $colStmt->bind_param('ss', $dbName, $configTable);
        $colStmt->execute();
        $colResult = $colStmt->get_result();
        if ($colResult && $colResult->num_rows > 0) {
            $columns .= ", color_menu";
        }
        $colStmt->close();
    }

    $sql = "SELECT $columns 
            FROM `" . $configTable . "` 
            WHERE id = 1 AND estatus = 'A' 
            LIMIT 1";
    $stmt = $conn->prepare($sql);
    
    if (!$stmt) {
        error_log("Error preparando consulta en getSystemConfig(): " . $conn->error);
        return null;
    }

    $stmt->execute();
    $result = $stmt->get_result();

    $config = null;
    if ($result && $result->num_rows > 0) {
        $config = $result->fetch_assoc();
        
        // Sin fallback a archivo: el tema se lee exclusivamente desde BD

        // Aplicar valores por defecto "Por definir" para campos vacíos
        $defaultFields = [
            'nombre_sistema' => '',
            'descripcion_sistema' => 'Infraestructura crítica del sistema.',
            'logo_sistema' => 'logo.png',
            'session_timeout_minutos' => SESSION_TIMEOUT_DEFAULT,
            'modo_mantenimiento' => '0',
            'mensaje_mantenimiento' => 'Por definir',
            'version_sistema' => '1.0.0'
        ];
        
        foreach ($defaultFields as $field => $defaultValue) {
            if (empty($config[$field]) || trim($config[$field]) === '') {
                $config[$field] = $defaultValue;
            }
        }
        
        // Definir constantes dinámicas desde la base de datos
        if (!defined('APP_NAME')) {
            define('APP_NAME', $config['nombre_sistema']);
        }
        if (!defined('APP_DESCRIPTION')) {
            define('APP_DESCRIPTION', $config['descripcion_sistema']);
        }
        if (!defined('APP_VERSION')) {
            define('APP_VERSION', $config['version_sistema']);
        }
        if (!defined('APP_LOGO')) {
            define('APP_LOGO', $config['logo_sistema']);
        }
        if (!defined('SESSION_TIMEOUT_MINUTES')) {
            define('SESSION_TIMEOUT_MINUTES', $config['session_timeout_minutos']);
            define('SESSION_TIMEOUT', SESSION_TIMEOUT_MINUTES * 60); // En segundos
        }
        if (!defined('APP_COLOR_MENU')) {
            define('APP_COLOR_MENU', isset($config['color_menu']) ? $config['color_menu'] : 'default');
        }
        
        // Actualizar cache
        $configCache = $config;
        $cacheTimestamp = time();
    }

    $stmt->close();
    return $config;
}

/**
 * Obtiene el nombre del sistema con fallback configurable.
 * Retorna 'Core' si no hay nombre definido o si es 'Por definir'.
 */
function getSystemNameOrDefault($default = 'Core') {
    // Asegurar que la configuración esté cargada y constantes definidas
    $config = getSystemConfig();
    $name = null;
    if (defined('APP_NAME')) {
        $name = APP_NAME;
    } elseif (is_array($config) && isset($config['nombre_sistema'])) {
        $name = $config['nombre_sistema'];
    }
    if (!$name) return $default;
    $trimmed = trim($name);
    if ($trimmed === '' || strcasecmp($trimmed, 'Por definir') === 0) {
        return $default;
    }
    return $trimmed;
}

// =====================
// Funciones utilitarias
// =====================
/**
 * Carga una vista con datos opcionales
 * @param string $view Nombre de la vista (sin extensión .php)
 * @param array $data Datos a pasar a la vista
 * @throws Exception Si la vista no existe
 */
function loadView($view, $data = [])
{
    // Validar entrada
    if (empty($view) || !is_string($view)) {
        throw new InvalidArgumentException("El nombre de la vista debe ser una cadena no vacía");
    }

    // Sanitizar el nombre de la vista para prevenir path traversal
    $view = preg_replace('/[^a-zA-Z0-9_\/\-]/', '', $view);
    
    if (!empty($data) && is_array($data)) {
        extract($data, EXTR_SKIP); // EXTR_SKIP previene sobrescribir variables existentes
    }

    $view_path = VIEWS_PATH . '/' . $view . '.php';

    if (file_exists($view_path)) {
        require_once $view_path;
    } else {
        error_log("Vista no encontrada: $view_path");
        throw new Exception("Error: Vista '$view' no encontrada");
    }
}

/**
 * Redirige a una URL relativa del sistema
 * @param string $url URL relativa (sin BASE_URL)
 */
function redirect($url)
{
    // Validar que no sea una URL externa
    if (filter_var($url, FILTER_VALIDATE_URL) && !str_starts_with($url, BASE_URL)) {
        error_log("Intento de redirección a URL externa: $url");
        $url = 'views/dashboard.php'; // Redirigir a página segura
    }

    header('Location: ' . BASE_URL . ltrim($url, '/'));
    exit;
}

/**
 * Sanitiza datos de entrada para prevenir XSS
 * @param string $data Datos a sanitizar
 * @return string Datos sanitizados
 */
function sanitizeInput($data)
{
    if (!is_string($data)) {
        return '';
    }
    return htmlspecialchars(stripslashes(trim($data)), ENT_QUOTES, 'UTF-8');
}

/**
 * Genera un mensaje de alerta con Bootstrap
 * @param string $message Mensaje a mostrar
 * @param string $type Tipo de alerta (info, success, error, warning)
 * @return string HTML del mensaje de alerta
 */
function showMessage($message, $type = 'info')
{
    // Sanitizar el mensaje
    $message = sanitizeInput($message);
    
    // Validar tipo de alerta
    $validTypes = ['info', 'success', 'error', 'warning'];
    if (!in_array($type, $validTypes)) {
        $type = 'info';
    }

    switch($type) {
        case 'success':
            $alertClass = 'alert-success';
            break;
        case 'error':
            $alertClass = 'alert-danger';
            break;
        case 'warning':
            $alertClass = 'alert-warning';
            break;
        default:
            $alertClass = 'alert-info';
            break;
    }

    return '<div class="alert ' . $alertClass . ' alert-dismissible fade show" role="alert">
                ' . $message . '
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>';
}

/**
 * Verifica si el usuario está autenticado
 * @return bool True si está autenticado, false en caso contrario
 */
function isAuthenticated()
{
    return isset($_SESSION['user_id']) && 
           !empty($_SESSION['user_id']) && 
           is_numeric($_SESSION['user_id']);
}

/**
 * Verifica el timeout de la sesión y redirige si ha expirado
 */
function checkSessionTimeout()
{
    if (!isAuthenticated()) {
        return;
    }

    if (isset($_SESSION['last_activity'])) {
        $inactive_time = time() - $_SESSION['last_activity'];
        
        // Obtener timeout desde configuración de la base de datos
        $systemConfig = getSystemConfig();
        $sessionTimeout = ($systemConfig['session_timeout_minutos'] ?? 30) * 60;

        if ($inactive_time >= $sessionTimeout) {
            // Log del timeout para auditoría
            error_log("Sesión expirada para usuario ID: " . $_SESSION['user_id']);
            
            session_unset();
            session_destroy();
            redirect('views/auth/login.php?expired=1');
        }
    }

    $_SESSION['last_activity'] = time();
}

/**
 * Verifica si el sistema está en modo mantenimiento
 * Permite acceso a administradores y páginas de autenticación
 */
function checkMaintenanceMode()
{
    $systemConfig = getSystemConfig();
    $maintenanceMode = $systemConfig['modo_mantenimiento'] ?? '0';
    
    // Si el modo mantenimiento está activado
    if ($maintenanceMode == '1') {
        // Obtener la URL actual para verificar si es una página de autenticación
        $currentScript = $_SERVER['SCRIPT_NAME'] ?? '';
        $currentUri = $_SERVER['REQUEST_URI'] ?? '';
        
        // Páginas permitidas durante el mantenimiento (autenticación y emergencia)
        $allowedPages = [
            '/index.php',                           // Página principal (redirige al login)
            '/views/auth/login.php',                // Página de login
            '/views/auth/password-recovery.php',    // Recuperación de contraseña
            '/controllers/AuthController.php',      // Controlador de autenticación
            '/controllers/RecoveryController.php',  // Controlador de recuperación
            '/emergency_disable_maintenance.php',  // Script de emergencia
            '/api/session_check.php'               // Verificación de sesión
        ];
        
        // Verificar si la página actual está en la lista de permitidas
        $isAllowedPage = false;
        foreach ($allowedPages as $allowedPage) {
            if (strpos($currentScript, $allowedPage) !== false || strpos($currentUri, $allowedPage) !== false) {
                $isAllowedPage = true;
                break;
            }
        }
        
        // Si es una página permitida, no aplicar restricciones de mantenimiento
        if ($isAllowedPage) {
            return;
        }
        
        // Verificar si el usuario es administrador o tiene override
        $isAdmin = false;
        
        if (isset($_SESSION['user_data'])) {
            $userData = $_SESSION['user_data'];
            // Verificar si es administrador (rol_id = 1 o nombre_rol = 'Administrador')
            $isAdmin = ($userData['rol_id'] == 1 || 
                       strtolower($userData['nombre_rol']) == 'administrador' ||
                       isset($_SESSION['admin_override']));
        }
        
        // Si no es administrador y no es una página permitida, cerrar sesión y redirigir
        if (!$isAdmin) {
            // Verificar si es una solicitud AJAX
            $isAjaxRequest = !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
                           strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
            
            // Si hay una sesión activa, cerrarla
            if (isset($_SESSION['user_id']) || isset($_SESSION['usuario'])) {
                // Destruir la sesión completamente
                session_destroy();
                
                // Si es una solicitud AJAX, enviar respuesta JSON para redirección
                if ($isAjaxRequest) {
                    header('Content-Type: application/json');
                    echo json_encode([
                        'maintenance' => true,
                        'redirect' => BASE_URL . 'views/auth/login.php?maintenance=1'
                    ]);
                    exit;
                }
                
                // Redirigir al login con parámetro de mantenimiento
                $loginUrl = BASE_URL . 'views/auth/login.php?maintenance=1';
                header("Location: $loginUrl");
                exit;
            }
            
            // Si no hay sesión activa, mostrar página de mantenimiento o respuesta AJAX
            if ($isAjaxRequest) {
                header('Content-Type: application/json');
                echo json_encode([
                    'maintenance' => true,
                    'redirect' => BASE_URL . 'views/mantenimiento/index.php'
                ]);
                exit;
            }
            
            $maintenancePath = VIEWS_PATH . '/mantenimiento/index.php';
            // Ruta alternativa si VIEWS_PATH no funciona
            if (!file_exists($maintenancePath)) {
                $maintenancePath = __DIR__ . '/../views/mantenimiento/index.php';
            }
            
            if (file_exists($maintenancePath)) {
                include_once $maintenancePath;
                exit;
            } else {
                // Fallback: mostrar mensaje simple
                echo '<h1>Sistema en Mantenimiento</h1><p>El sistema está temporalmente fuera de servicio. Intente más tarde.</p>';
                exit;
            }
        }
    }
}

// =====================
// Datos del usuario optimizados
// =====================
/**
 * Obtiene los datos completos del usuario autenticado
 * Optimización: Cache de sesión y consulta optimizada con JOIN
 * 
 * @param bool $forceRefresh Forzar actualización desde base de datos
 * @return array|null Datos del usuario con información del rol o null si no se encuentra
 */
function getUsuario($forceRefresh = false)
{
    if (!isset($_SESSION['user_id']) || empty($_SESSION['user_id'])) {
        return null;
    }

    // Cache en sesión para evitar consultas repetitivas
    if (!$forceRefresh && isset($_SESSION['user_data']) && !empty($_SESSION['user_data'])) {
        // Verificar si el cache no es muy antiguo (5 minutos)
        $cacheTime = $_SESSION['user_data_timestamp'] ?? 0;
        if ((time() - $cacheTime) < 300) {
            return $_SESSION['user_data'];
        }
    }

    $conn = getDbConnection();
    if (!$conn) {
        error_log("Error: No se pudo conectar a la base de datos en getUsuario()");
        return null;
    }

    // Consulta optimizada con JOIN y campos específicos para core_db
    $sql = "SELECT u.id_usuario, u.email, u.nombres, u.apellidos, u.estatus,
                   u.fecha_creacion, u.ultimo_login,
                   r.id AS rol_id, r.nombre AS nombre_rol, r.descripcion AS descripcion_rol
            FROM `core_usuarios` u
            INNER JOIN `core_usuario_roles` ur ON u.id_usuario = ur.usuario_id
            INNER JOIN `core_roles` r ON ur.rol_id = r.id
            WHERE u.id_usuario = ? AND u.estatus = 'A' AND r.estatus = 'A'
            LIMIT 1";
    
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        error_log("Error preparando consulta en getUsuario(): " . $conn->error);
        return null;
    }

    $user_id = intval($_SESSION['user_id']);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    $user = null;
    if ($result && $result->num_rows > 0) {
        $user = $result->fetch_assoc();
        
        // Guardar en cache de sesión
        $_SESSION['user_data'] = $user;
        $_SESSION['user_data_timestamp'] = time();
    }

    $stmt->close();
    return $user;
}

if (isset($_SESSION['user_id'])) {
    $user = getUsuario();

    if ($user) {
        define('ROL_ID', $user['rol_id']);
        define('ROL_NOMBRE', $user['nombre_rol']);

        
        unset($_SESSION['permissions']);
        unset($_SESSION['permissions_timestamp']);
    }
}

// =====================
// Menús del usuario optimizados
// =====================
/**
 * Obtiene los menús del usuario con cache
 * Optimización: Cache por rol y consulta optimizada
 * 
 * @param int $rol_id ID del rol
 * @param bool $forceRefresh Forzar actualización del cache
 * @return array Lista de menús del usuario
 */


/**
 * Limpia el cache de menús del usuario
 * Útil después de cambios en roles o menús
 */
function clearUserMenusCache($rol_id = null) {
    if ($rol_id === null) {
        $rol_id = defined('ROL_ID') ? ROL_ID : null;
    }
    
    if ($rol_id) {
        $cacheKey = "user_menus_$rol_id";
        unset($_SESSION[$cacheKey]);
        unset($_SESSION[$cacheKey . '_timestamp']);
    }
}

/**
 * Limpia todo el cache de usuario
 * Útil después de cambios importantes en el perfil
 */
function clearUserCache() {
    unset($_SESSION['user_data']);
    unset($_SESSION['user_data_timestamp']);
    
    // Limpiar cache de menús
    if (defined('ROL_ID')) {
        clearUserMenusCache(ROL_ID);
    }
}

// =====================
// Headers de seguridad
// =====================
function setSecurityHeaders() {
    // Prevenir clickjacking
    header('X-Frame-Options: DENY');
    
    // Prevenir MIME type sniffing
    header('X-Content-Type-Options: nosniff');
    
    // Habilitar protección XSS del navegador
    header('X-XSS-Protection: 1; mode=block');
    
    // Política de referrer
    header('Referrer-Policy: strict-origin-when-cross-origin');
    
    // Política de permisos
    header('Permissions-Policy: geolocation=(), microphone=(), camera=()');
    
    // Solo en HTTPS en producción
    if (env('APP_ENV', 'development') === 'production' && isset($_SERVER['HTTPS'])) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
    }
    
    // Content Security Policy básico
    $csp = "default-src 'self'; ";
    $csp .= "script-src 'self' 'unsafe-inline' 'unsafe-eval'; ";
    $csp .= "style-src 'self' 'unsafe-inline'; ";
    $csp .= "font-src 'self'; ";
    $csp .= "img-src 'self' data:; ";
    $csp .= "connect-src 'self';";
    
    header("Content-Security-Policy: $csp");
}

// Aplicar headers de seguridad
setSecurityHeaders();

// =====================
// Inicialización automática
// =====================
// Cargar configuración del sistema y definir constantes dinámicas
getSystemConfig();

// =====================
// Helpers de modo de Dashboard
// =====================
/**
 * Resuelve el modo de dashboard a usar.
 * Lee opcionalmente `dashboard_mode` de la configuración (auto|basic|full).
 * - basic: fuerza contenido neutro.
 * - full: fuerza dashboard real.
 * - auto (por defecto): usa contenido neutro si faltan nombre o descripción.
 * @param array|null $cfg Configuración del sistema (si null, se lee internamente)
 * @return string 'basic'|'full'
 */
function resolveDashboardMode(array $cfg = null): string {
    if ($cfg === null) {
        $cfg = getSystemConfig();
    }

    $mode = isset($cfg['dashboard_mode']) ? strtolower(trim((string)$cfg['dashboard_mode'])) : 'auto';
    if ($mode === 'basic') {
        return 'basic';
    }
    if ($mode === 'full') {
        return 'full';
    }

    $nombre = strtolower(trim($cfg['nombre_sistema'] ?? ''));
    $desc   = strtolower(trim($cfg['descripcion_sistema'] ?? ''));

    $sinNombre = ($nombre === '' || $nombre === 'por definir');
    $sinDescripcion = ($desc === '' || $desc === 'por definir' || $desc === 'infraestructura crítica del sistema.' || $desc === 'infraestructura critica del sistema.');

    return ($sinNombre || $sinDescripcion) ? 'basic' : 'full';
}

/**
 * Indica si debe mostrarse el contenido neutro (modo básico) en el dashboard.
 * @param array|null $cfg Configuración del sistema
 */
function isBasicDashboardMode(array $cfg = null): bool {
    return resolveDashboardMode($cfg) === 'basic';
}
