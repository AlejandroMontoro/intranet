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
    // Verificar que el usuario esté autenticado
    if (!isAuthenticated()) {
        http_response_code(401);
        echo json_encode([
            'status' => 'error',
            'authenticated' => false,
            'message' => 'Usuario no autenticado',
            'code' => 'NOT_AUTHENTICATED',
            'redirect' => 'views/auth/login.php'
        ]);
        exit();
    }

    // Verificar timeout de sesión
    if (isset($_SESSION['last_activity'])) {
        $systemConfig = getSystemConfig();
        $sessionTimeout = ($systemConfig['session_timeout_minutos'] ?? 30) * 60;
        $inactive_time = time() - $_SESSION['last_activity'];
        
        if ($inactive_time >= $sessionTimeout) {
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
                'redirect' => 'views/auth/login.php?expired=1'
            ]);
            exit();
        }
    }

    // Obtener información de la sesión
    $userData = getCurrentUser();
    $timeRemaining = null;
    
    if (isset($_SESSION['last_activity'])) {
        $systemConfig = getSystemConfig();
        $sessionTimeout = ($systemConfig['session_timeout_minutos'] ?? 30) * 60;
        $inactive_time = time() - $_SESSION['last_activity'];
        $timeRemaining = $sessionTimeout - $inactive_time;
    }

    // Respuesta exitosa
    http_response_code(200);
    echo json_encode([
        'status' => 'success',
        'authenticated' => true,
        'user_id' => $_SESSION['user_id'] ?? null,
        'username' => $userData['usuario'] ?? null,
        'last_activity' => $_SESSION['last_activity'] ?? null,
        'time_remaining' => $timeRemaining,
        'session_timeout_minutes' => ($systemConfig['session_timeout_minutos'] ?? 30),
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