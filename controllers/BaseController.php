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
        $response = ['success' => true];
        
        if ($message !== null) {
            $response['message'] = $message;
        }
        
        if ($data !== null) {
            $response['data'] = $data;
        }
        
        header('Content-Type: application/json');
        echo json_encode($response);
    }
    
    /**
     * Envía una respuesta de error en formato JSON
     * @param string $message Mensaje de error
     * @param int $httpCode Código de estado HTTP (por defecto 400)
     */
    protected function sendErrorResponse($message, $httpCode = 400) {
        http_response_code($httpCode);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => $message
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
            $this->sendErrorResponse('No autorizado', 401);
            return false;
        }
        return true;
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
            $this->sendErrorResponse('Método no permitido', 405);
            return false;
        }
        return true;
    }
}