<?php
/**
 * Controlador de Recuperación de Contraseña
 * Maneja el proceso de recuperación de credenciales
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/AuthModel.php';

/**
 * Clase para manejar la recuperación de contraseñas
 */
class RecoveryController extends BaseController 
{
    private $authModel;
    
    public function __construct() 
    {
        parent::__construct(); // Inicializa la conexión a la base de datos
        $this->authModel = new AuthModel();
    }

    /**
     * Procesa la solicitud de recuperación de contraseña
     */
    public function procesarPeticion() 
    {
        // Verificar que sea una petición POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Método no permitido', 405);
            } else {
                header("Location: " . BASE_URL . "views/auth/password-recovery.php?error=1");
                exit();
            }
            return;
        }
        
        // Validar y sanitizar número de usuario
        $usuarioId = $this->validateUsuarioId($_POST['usuario_id'] ?? '');
        
        if (!$usuarioId) {
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Número de usuario inválido o no proporcionado');
            } else {
                header("Location: " . BASE_URL . "views/auth/password-recovery.php?error=1");
                exit();
            }
            return;
        }
        
        try {
            // Buscar usuario y obtener email
            $userData = $this->authModel->obtenerUsuarioPorId($usuarioId);
            
            if (!$userData || $userData['estatus'] !== 'A') {
                if ($this->isAjaxRequest()) {
                    $this->sendErrorResponse('Usuario no encontrado o inactivo');
                } else {
                    header("Location: " . BASE_URL . "views/auth/password-recovery.php?error=1");
                    exit();
                }
                return;
            }
            
            // Procesar recuperación con los datos del usuario
            $this->processPasswordRecovery($userData);
            
            // Log del intento de recuperación
            error_log("Solicitud de recuperación - Usuario ID: $usuarioId, Email: " . $userData['email'] . ", IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            
            if ($this->isAjaxRequest()) {
                $this->sendSuccessResponse(null, 'Se han enviado las nuevas credenciales a tu correo electrónico.');
            } else {
                header("Location: " . BASE_URL . "views/auth/password-recovery.php?sent=1");
                exit();
            }
            
        } catch (Exception $e) {
            error_log("Error en RecoveryController::procesarPeticion(): " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Error interno del servidor', 500);
            } else {
                header("Location: " . BASE_URL . "views/auth/password-recovery.php?server_error=1");
                exit();
            }
        }
    }

    /**
     * Procesa la recuperación de contraseña
     */
    private function processPasswordRecovery($userData) 
    {
        try {
            // Incluir EmailService
            require_once __DIR__ . '/../helpers/EmailService.php';
            
            // Generar nueva contraseña temporal
            $newPassword = EmailService::generarPasswordTemporal(12);
            
            // Actualizar contraseña en base de datos
            $hashedPassword = $this->authModel->hashPassword($newPassword);
            if (!$this->actualizarPasswordUsuario($userData['id_usuario'], $hashedPassword)) {
                error_log("Error al actualizar contraseña para usuario ID: " . $userData['id_usuario']);
                return false;
            }
            
            // Enviar email de recuperación (EmailService obtiene automáticamente los emails de la BD)
            $emailService = new EmailService();
            $resultado = $emailService->enviarRecuperacionPassword($userData, $newPassword);
            
            if (!$resultado['success']) {
                error_log("Error al enviar email de recuperación: " . $resultado['message']);
                // Aunque falle el email, la contraseña ya fue cambiada
                // Se podría considerar revertir el cambio o notificar de otra manera
            }
            
            // Log del proceso completo
            $emailStatus = $resultado['success'] ? 'enviado' : 'falló';
            error_log("Recuperación de contraseña completada para usuario ID {$userData['id_usuario']} ({$userData['email']}). Email: {$emailStatus}");
            
            return $resultado['success'];
            
        } catch (Exception $e) {
            error_log("Error en processPasswordRecovery: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Actualiza la contraseña de un usuario en la base de datos
     */
    private function actualizarPasswordUsuario($userId, $hashedPassword) 
    {
        try {
            $stmt = $this->conn->prepare("UPDATE usuarios SET password = ?, fecha_modificacion = NOW() WHERE id_usuario = ?");
            if (!$stmt) {
                error_log("Error preparando consulta de actualización de contraseña: " . $this->conn->error);
                return false;
            }
            
            $stmt->bind_param("si", $hashedPassword, $userId);
            $resultado = $stmt->execute();
            
            if (!$resultado) {
                error_log("Error ejecutando actualización de contraseña: " . $stmt->error);
            }
            
            $stmt->close();
            return $resultado;
            
        } catch (Exception $e) {
            error_log("Excepción en actualizarPasswordUsuario: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Valida el número de usuario
     */
    private function validateUsuarioId($usuarioId) 
    {
        $usuarioId = sanitizeInput($usuarioId);
        
        // Verificar que no esté vacío
        if (empty($usuarioId)) {
            return false;
        }
        
        // Verificar que sea numérico
        if (!is_numeric($usuarioId)) {
            return false;
        }
        
        // Convertir a entero y verificar que sea positivo
        $usuarioId = (int)$usuarioId;
        if ($usuarioId <= 0) {
            return false;
        }
        
        return $usuarioId;
    }
}

// Procesar la petición
$controller = new RecoveryController();
$controller->procesarPeticion();