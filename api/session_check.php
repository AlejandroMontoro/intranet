<?php
/**
 * API de Verificación de Sesión
 * Endpoint para verificar el estado de la sesión del usuario
 */

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/config.php';

// Configurar headers para JSON
header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');
header('Expires: 0');

try {
    // Cargar configuración del sistema (timeout, modo mantenimiento, etc.)
    $systemConfig = getSystemConfig();

    // Verificar que el usuario esté autenticado
    if (!isAuthenticated()) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'authenticated' => false,
            'message' => 'Usuario no autenticado',
            'code' => 'NOT_AUTHENTICATED',
            'redirect' => BASE_URL . 'views/auth/login.php'
        ]);
        exit();
    }

    // Verificar timeout de sesión de forma consistente
    if (isset($_SESSION['last_activity'])) {
        $sessionTimeoutMinutes = $systemConfig['session_timeout_minutos'] ?? SESSION_TIMEOUT_DEFAULT; // minutos
        $sessionTimeoutSeconds = intval($sessionTimeoutMinutes) * 60; // a segundos
        $inactiveTime = time() - $_SESSION['last_activity'];
        
        if ($inactiveTime >= $sessionTimeoutSeconds) {
            // Sesión expirada
            session_unset();
            session_destroy();
            
            http_response_code(401);
            echo json_encode([
                'status' => 'error',
                'authenticated' => false,
                'expired' => true,
                'message' => 'Sesión expirada',
                'code' => 'SESSION_EXPIRED',
                'redirect' => BASE_URL . 'views/auth/login.php?expired=1'
            ]);
            exit();
        }
    }

    // Obtener información del usuario desde cache/BD
    $userData = getUsuario();
    $timeRemaining = null;
    
    if (isset($_SESSION['last_activity'])) {
        $sessionTimeoutMinutes = $systemConfig['session_timeout_minutos'] ?? SESSION_TIMEOUT_DEFAULT;
        $sessionTimeoutSeconds = intval($sessionTimeoutMinutes) * 60;
        $inactiveTime = time() - $_SESSION['last_activity'];
        $timeRemaining = max(0, $sessionTimeoutSeconds - $inactiveTime);
    }

    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'authenticated' => true,
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $_SESSION['usuario'] ?? null,
        'last_activity' => $_SESSION['last_activity'] ?? null,
        'time_remaining' => $timeRemaining,
        'session_timeout_minutes' => $systemConfig['session_timeout_minutos'] ?? SESSION_TIMEOUT_DEFAULT,
        'timestamp' => time()
    ]);

} catch (Exception $e) {
    // Error interno
    http_response_code(500);
    echo json_encode([
        'status' => 'error',
        'authenticated' => false,
        'message' => 'Error interno del servidor',
        'code' => 'SERVER_ERROR'
    ]);
    
    // Log del error
    error_log("Error en session_check.php: " . $e->getMessage());
}
?>
