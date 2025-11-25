<?php
/**
 * Página principal del sistema Core
 * Versión corregida para evitar problemas de carga infinita
 */

// Configuración de errores para producción
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING);
ini_set('display_errors', 0);

// Iniciar sesión
session_start();

// Cargar configuración
require_once 'config/config.php';

try {
    // Obtener configuración del sistema para verificar modo mantenimiento
    $systemConfig = getSystemConfig();
    $maintenanceMode = $systemConfig['modo_mantenimiento'] ?? '0';
    
    // Si está en modo mantenimiento, verificar acceso administrativo antes de redirigir
    if ($maintenanceMode == '1') {
        // Verificar si hay sesión activa
        if (isset($_SESSION['usuario']) && isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            // Verificar si el usuario es administrador
            $isAdmin = false;
            if (isset($_SESSION['user_data'])) {
                $userData = $_SESSION['user_data'];
                $isAdmin = ($userData['rol_id'] == 1 || 
                           strtolower($userData['nombre_rol']) == 'administrador' ||
                           isset($_SESSION['admin_override']));
            }
            
            // Si no es administrador, cerrar sesión y redirigir al login
            if (!$isAdmin) {
                session_destroy();
                session_start(); // Reiniciar sesión limpia
                header("Location: views/auth/login.php?maintenance=1");
                exit();
            }
            // Si es administrador, continuar al menú unificado
            header("Location: views/partials/menu.php");
            exit();
        } else {
            // No hay sesión, redirigir al login
            header("Location: views/auth/login.php");
            exit();
        }
    } else {
        // Modo mantenimiento desactivado, lógica normal
        if (isset($_SESSION['usuario']) && isset($_SESSION['user_id']) && !empty($_SESSION['user_id'])) {
            // Usuario autenticado, redirige al menú unificado
            header("Location: views/partials/menu.php");
            exit();
        } else {
            // Usuario no autenticado, redirige al login
            header("Location: views/auth/login.php");
            exit();
        }
    }
    
} catch (Exception $e) {
    // En caso de error, redirigir al login con mensaje
    error_log("Error en index.php: " . $e->getMessage());
    header("Location: views/auth/login.php?error=system");
    exit();
}
?>