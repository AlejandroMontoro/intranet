<?php
/**
 * AjaxController.php - Controlador para manejar solicitudes AJAX
 * Este controlador permite cargar solo el contenido principal de las páginas
 * sin necesidad de recargar todo el sitio
 */

session_start();
require_once '../config/config.php';

// Verificar si el usuario está autenticado
if (!isAuthenticated()) {
    echo json_encode(['error' => 'No autorizado']);
    exit();
}

// Obtener la ruta solicitada
$requestedPath = isset($_GET['path']) ? $_GET['path'] : '';

// Validar la ruta para evitar ataques de inclusión de archivos
if (empty($requestedPath) || strpos($requestedPath, '..') !== false) {
    echo json_encode(['error' => 'Ruta no válida']);
    exit();
}

// Construir la ruta completa del archivo
$filePath = '../' . $requestedPath;

// Verificar si el archivo existe
if (!file_exists($filePath)) {
    echo json_encode(['error' => 'Archivo no encontrado']);
    exit();
}

// Iniciar buffer de salida para capturar el contenido
ob_start();

// Incluir el archivo solicitado
include_once $filePath;

// Obtener el contenido generado
$content = ob_get_clean();

// Devolver solo el contenido principal
echo $content;