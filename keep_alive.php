<?php
/**
 * Keep Alive - Mantiene la sesión activa
 * Verifica que la sesión sea válida y actualiza el timestamp de actividad
 */

// Iniciar sesión si no está activa
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/config/config.php';

// Verificar que el usuario esté autenticado
if (!isAuthenticated()) {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Sesión no válida',
        'code' => 'SESSION_INVALID'
    ]);
    exit();
}

try {
    // Verificar timeout de sesión
    checkSessionTimeout();
    
    // Actualizar timestamp de actividad
    $_SESSION['last_activity'] = time();
    
    // Respuesta exitosa
    http_response_code(200);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'success',
        'message' => 'Sesión mantenida activa',
        'timestamp' => time(),
        'user_id' => $_SESSION['user_id'] ?? null
    ]);
    
} catch (Exception $e) {
    // Error en verificación de sesión
    http_response_code(500);
    header('Content-Type: application/json');
    echo json_encode([
        'status' => 'error',
        'message' => 'Error interno del servidor',
        'code' => 'SERVER_ERROR'
    ]);
    
    // Log del error
    error_log("Error en keep_alive.php: " . $e->getMessage());
}
