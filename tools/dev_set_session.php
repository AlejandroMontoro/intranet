<?php
// Dev-only helper to set a test session for HTTP validations
// Security: requires APP_ENV = 'development' AND a shared token

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/AuthModel.php';

header('Content-Type: application/json; charset=utf-8');

// Only allow in development
if (env('APP_ENV', 'production') !== 'development') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'No permitido fuera de desarrollo', 'code' => 'FORBIDDEN_ENV']);
    exit;
}

// Validate token
$providedToken = $_GET['token'] ?? $_POST['token'] ?? '';
$expectedToken = env('DEV_SESSION_TOKEN', 'devtoken');
if (empty($providedToken) || $providedToken !== $expectedToken) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Token inválido', 'code' => 'INVALID_TOKEN']);
    exit;
}

// Validate user_id
$userIdParam = $_GET['user_id'] ?? $_POST['user_id'] ?? '';
if (empty($userIdParam) || !is_numeric($userIdParam)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'user_id requerido y numérico', 'code' => 'REQUIRED_FIELD']);
    exit;
}
$userId = intval($userIdParam);

try {
    $auth = new AuthModel();
    $userWithRole = $auth->obtenerUsuarioConRol($userId);
    if (!$userWithRole) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Usuario no encontrado o inactivo', 'code' => 'USER_NOT_FOUND_OR_INACTIVE']);
        exit;
    }

    // Set session vars compatible with controllers
    $_SESSION['user_id'] = $userWithRole['id_usuario'];
    $_SESSION['usuario_id'] = $userWithRole['id_usuario'];
    $_SESSION['usuario'] = (string)$userWithRole['id_usuario'];
    $_SESSION['rol_id'] = $userWithRole['rol_id'] ?? null;
    $_SESSION['last_activity'] = time();
    $_SESSION['login_time'] = time();

    // Attach cached user_data for maintenance checks
    $_SESSION['user_data'] = [
        'id_usuario' => $userWithRole['id_usuario'],
        'nombres' => $userWithRole['nombres'] ?? '',
        'apellidos' => $userWithRole['apellidos'] ?? '',
        'email' => $userWithRole['email'] ?? '',
        'estatus' => 'A',
        'rol_id' => $userWithRole['rol_id'] ?? null,
        'nombre_rol' => $userWithRole['nombre_rol'] ?? null,
    ];
    $_SESSION['user_data_timestamp'] = time();

    echo json_encode([
        'success' => true,
        'message' => 'Sesión de prueba creada',
        'data' => [
            'user_id' => $_SESSION['user_id'],
            'rol_id' => $_SESSION['rol_id'],
            'nombre_rol' => $_SESSION['user_data']['nombre_rol'] ?? null
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Error interno', 'code' => 'SERVER_ERROR']);
}

?>