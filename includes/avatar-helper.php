<?php
/**
 * Helper para generar avatares locales
 * Alternativa al servicio ui-avatars.com para casos donde hay bloqueos de librerías externas
 */

/**
 * Genera las iniciales de un nombre
 * @param string $name Nombre completo
 * @return string Iniciales (máximo 2 caracteres)
 */
function getInitials($name) {
    if (empty($name)) {
        return 'U'; // Usuario por defecto
    }
    
    $words = explode(' ', trim($name));
    $initials = '';
    
    // Tomar la primera letra de cada palabra (máximo 2)
    for ($i = 0; $i < min(2, count($words)); $i++) {
        if (!empty($words[$i])) {
            $initials .= strtoupper(substr($words[$i], 0, 1));
        }
    }
    
    return $initials ?: 'U';
}

/**
 * Obtiene la clase CSS basada en el rol
 * @param string $role Nombre del rol
 * @return string Clase CSS
 */
function getAvatarRoleClass($role) {
    $role = strtolower(trim($role));
    
    switch ($role) {
        case 'administrador':
        case 'admin':
            return 'admin';
        case 'supervisor':
            return 'supervisor';
        case 'empleado':
            return 'empleado';
        default:
            return 'usuario';
    }
}

/**
 * Genera el HTML para un avatar local
 * @param string $name Nombre para generar iniciales
 * @param string $role Rol del usuario (opcional)
 * @param string $size Tamaño del avatar (small, normal, large)
 * @return string HTML del avatar
 */
function generateLocalAvatar($name, $role = 'usuario', $size = 'normal') {
    $initials = getInitials($name);
    $roleClass = getAvatarRoleClass($role);
    $sizeClass = $size !== 'normal' ? $size : '';
    
    $classes = "user-avatar-fallback {$roleClass} {$sizeClass}";
    $classes = trim($classes);
    
    return "<div class=\"{$classes}\" title=\"{$name}\">{$initials}</div>";
}

/**
 * Genera avatar usando solo la solución local
 * Evita completamente servicios externos para cumplir con CSP
 * @param string $name Nombre para el avatar
 * @param string $role Rol del usuario
 * @param string|int $size Tamaño del avatar (small, normal, large o número en px)
 * @return string HTML del avatar local
 */
function generateAvatarWithFallback($name, $role = 'usuario', $size = 'normal') {
    $initials = getInitials($name);
    $roleClass = getAvatarRoleClass($role);
    
    // Manejar tamaños numéricos y nombres
    $sizeClass = '';
    $customStyle = '';
    
    if (is_numeric($size)) {
        // Tamaño numérico en píxeles
        $customStyle = "style=\"width: {$size}px; height: {$size}px; font-size: " . round($size * 0.4) . "px;\"";
        $sizeClass = 'custom-size';
    } else {
        // Tamaño por nombre (small, normal, large)
        $sizeClass = $size !== 'normal' ? $size : '';
    }
    
    $classes = "user-avatar-fallback {$roleClass} {$sizeClass}";
    $classes = trim($classes);
    
    // Solo usar avatar local para cumplir con CSP
    $html = "<div class=\"{$classes}\" {$customStyle} title=\"{$name}\">{$initials}</div>";
    
    return $html;
}

/**
 * Función de conveniencia para usar en las vistas
 * @param int $size Tamaño del avatar (opcional)
 * @return string HTML del avatar
 */
function renderUserAvatar($size = null) {
    // Obtener el nombre del usuario de la sesión
    $userData = $_SESSION['user_data'] ?? null;
    $userName = 'Usuario'; // Valor por defecto
    $userRole = 'usuario'; // Rol por defecto
    
    if ($userData && isset($userData['nombres'])) {
        $userName = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
    }
    
    // Obtener el rol para el color del avatar
    if (defined('ROL_NOMBRE')) {
        $userRole = ROL_NOMBRE;
    }
    
    return generateAvatarWithFallback($userName, $userRole, $size ?: 'normal');
}
?>