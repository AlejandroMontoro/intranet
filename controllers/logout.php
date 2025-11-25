<?php
session_start();
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

// Registrar evento de cierre de sesión antes de destruir la sesión
try {
    $bitacora = new BitacoraServicio();
    $bitacora->registrarEvento('LOGOUT', 'exito', [
        'tipo_recurso' => 'sesion',
        'descripcion' => 'Cierre de sesión'
    ]);
} catch (Exception $e) {
    // En caso de error al registrar, continuar con el cierre de sesión
    error_log('Bitácora logout error: ' . $e->getMessage());
}

// Destruir todas las variables de sesión
$_SESSION = array();

// Si se desea destruir la sesión completamente, borrar también la cookie de sesión
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}

// Finalmente, destruir la sesión
session_destroy();

// Redireccionar al login usando BASE_URL
header("Location: " . BASE_URL . "views/auth/login.php");
exit();