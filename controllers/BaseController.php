<?php

/**
 * Clase base para todos los controladores
 * Proporciona métodos estandarizados para respuestas JSON
 */
abstract class BaseController {
    
    /**
     * Conexión a la base de datos
     * @var mysqli
     */
    protected $conn;
    
    /**
     * Constructor - Inicializa la conexión a la base de datos
     */
    public function __construct() {
        $this->conn = getDbConnection();
    }
    
    /**
     * Envía una respuesta de éxito en formato JSON
     * @param mixed $data Datos a incluir en la respuesta
     * @param string $message Mensaje de éxito opcional
     */
    protected function sendSuccessResponse($data = null, $message = null) {
        $response = [
            'success' => true,
            'message' => $message !== null ? $message : null,
            'data' => $data !== null ? $data : null
        ];
        
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($response);
    }
    
    /**
     * Envía una respuesta de error en formato JSON estandarizada
     * @param string $message Mensaje de error
     * @param int $httpCode Código de estado HTTP (por defecto 400)
     * @param string|null $code Código interno de error (opcional)
     * @param mixed|null $errors Detalle(s) de error para validaciones (opcional)
     */
    protected function sendErrorResponse($message, $httpCode = 400, $code = null, $errors = null) {
        http_response_code($httpCode);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode([
            'success' => false,
            'message' => $message,
            'data' => null,
            'code' => $code !== null ? $code : null,
            'errors' => $errors !== null ? $errors : null
        ]);
    }
    
    /**
     * Verifica si la petición es AJAX
     * @return bool
     */
    protected function isAjaxRequest() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    /**
     * Verifica si el usuario está autenticado
     * @return bool
     */
    protected function isAuthenticated() {
        return isset($_SESSION['user_id']);
    }
    
    /**
     * Requiere autenticación, envía error si no está autenticado
     * @return bool True si está autenticado, false si no (y envía error)
     */
    protected function requireAuthentication() {
        if (!$this->isAuthenticated()) {
            $this->sendErrorResponse('No autorizado', 401, 'NOT_AUTHORIZED');
            return false;
        }
        return true;
    }

    /**
     * Autoriza una acción en base a permisos efectivos en sesión
     * @param string $permissionKey Clave del permiso requerido
     * @param bool $allowAdmin Si true, el rol administrador (ID=1) siempre está permitido
     * @return bool True si autorizado, false si no (envía 403)
     */
    protected function authorize($permissionKey, $allowAdmin = true) {
        // Con solo menús por rol, se autoriza a cualquier usuario autenticado
        return $this->requireAuthentication();
    }

    /**
     * Helper para autorizar usando módulo y acción por separado
     * @param string $modulo Nombre del módulo (ej. 'usuarios')
     * @param string $accion Verbo de la acción (ej. 'ver')
     * @param bool $allowAdmin Si true, el administrador siempre está permitido
     * @return bool True si autorizado, false si no
     */
    protected function authorizeModuleAction($modulo, $accion, $allowAdmin = true) {
        // Sin permisos granulares: solo autenticación
        return $this->requireAuthentication();
    }
    
    /**
     * Valida que el método HTTP sea el esperado
     * @param string|array $allowedMethods Método(s) permitido(s)
     * @return bool True si el método es válido, false si no (y envía error)
     */
    protected function validateHttpMethod($allowedMethods) {
        if (is_string($allowedMethods)) {
            $allowedMethods = [$allowedMethods];
        }
        
        if (!in_array($_SERVER['REQUEST_METHOD'], $allowedMethods)) {
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return false;
        }
        return true;
    }

}
