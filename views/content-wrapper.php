<?php
/**
 * content-wrapper.php - Contenedor para cargar contenido dinámicamente
 * Este archivo sirve como punto de entrada para cargar solo el contenido principal
 * de las páginas solicitadas mediante AJAX
 */

session_start();
require_once '../config/config.php';

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    redirect('views/auth/login.php');
    exit();
}

// Obtener la ruta solicitada
$requestedPath = isset($_GET['path']) ? $_GET['path'] : 'views/dashboard.php';

// Validar la ruta para evitar ataques de inclusión de archivos
if (strpos($requestedPath, '..') !== false) {
    echo '<div class="alert alert-danger">Ruta no válida</div>';
    exit();
}

// Construir la ruta completa del archivo
$filePath = '../' . $requestedPath;

// Verificar si el archivo existe
if (!file_exists($filePath)) {
    echo '<div class="alert alert-danger">Página no encontrada</div>';
    exit();
}

// Incluir solo el contenido principal
ob_start();
include_once $filePath;
$content = ob_get_clean();

// Extraer solo el contenido dentro de <div class="main-content"> usando expresiones regulares
preg_match('/<div class="main-content">(.*?)<\/div>\s*<\/div>/s', $content, $matches);

if (isset($matches[0])) {
    echo $matches[0];
} else {
    // Si no se encuentra el patrón, devolver todo el contenido
    echo $content;
}