<?php
/**
 * Controlador de Autenticación
 * Maneja el proceso de login del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/AuthModel.php';

/**
 * Clase para manejar la autenticación de usuarios
 */
class AuthController extends BaseController 
{
    private $authModel;
    
    public function __construct() 
    {
        $this->authModel = new AuthModel();
    }
    
    /**
     * Procesa el login del usuario
     */
    public function login() 
    {
        // Verificar que sea una petición POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Método no permitido', 405);
            } else {
                header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                exit();
            }
            return;
        }
        
        // Validar y sanitizar datos de entrada
        $usuario = $this->validateInput($_POST['usuario'] ?? '');
        $password = $_POST['password'] ?? '';
        
        if (empty($usuario) || empty($password)) {
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Usuario y contraseña son requeridos');
            } else {
                header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                exit();
            }
            return;
        }
        
        // Validar longitud de credenciales
        if (strlen($usuario) > 50 || strlen($password) > 255) {
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Credenciales inválidas');
            } else {
                header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                exit();
            }
            return;
        }
        
        try {
            // Intentar autenticar usuario
            $usuarioValido = $this->authModel->validarUsuario($usuario, $password);
            
            if ($usuarioValido) {
                // Verificar modo mantenimiento antes de crear sesión
                $systemConfig = getSystemConfig();
                $maintenanceMode = $systemConfig['modo_mantenimiento'] ?? '0';
                
                if ($maintenanceMode == '1') {
                    // Obtener datos del usuario con rol para verificar si es administrador
                    $usuarioConRol = $this->authModel->obtenerUsuarioConRol($usuarioValido['id_usuario']);
                    
                    if ($usuarioConRol) {
                        $isAdmin = ($usuarioConRol['rol_id'] == 1 || 
                                   strtolower($usuarioConRol['nombre_rol']) == 'administrador');
                        
                        // Si no es administrador, no permitir login durante mantenimiento
                        if (!$isAdmin) {
                            if ($this->isAjaxRequest()) {
                                $this->sendErrorResponse('Sistema en mantenimiento. Solo administradores pueden acceder.');
                            } else {
                                header("Location: " . BASE_URL . "views/mantenimiento/index.php");
                                exit();
                            }
                            return;
                        }
                    } else {
                        // Si no se pueden obtener los datos del rol, denegar acceso por seguridad
                        if ($this->isAjaxRequest()) {
                            $this->sendErrorResponse('Sistema en mantenimiento. Solo administradores pueden acceder.');
                        } else {
                            header("Location: " . BASE_URL . "views/mantenimiento/index.php");
                            exit();
                        }
                        return;
                    }
                }
                
                $this->handleSuccessfulLogin($usuarioValido, $usuario);
            } else {
                if ($this->isAjaxRequest()) {
                    $this->sendErrorResponse('Usuario o contraseña incorrectos');
                } else {
                    header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                    exit();
                }
            }
            
        } catch (Exception $e) {
            error_log("Error en AuthController::login(): " . $e->getMessage());
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Error interno del servidor', 500);
            } else {
                header("Location: " . BASE_URL . "views/auth/login.php?server_error=1");
                exit();
            }
        }
    }
    
    /**
     * Maneja un login exitoso
     */
    private function handleSuccessfulLogin($usuarioData, $usuario) 
    {
        // Regenerar ID de sesión por seguridad
        session_regenerate_id(true);
        
        // Guardar datos en sesión
        $_SESSION['user_id'] = $usuarioData['id_usuario'];
        $_SESSION['usuario_id'] = $usuarioData['id_usuario']; // <-- Añadido para compatibilidad con otros controladores
        $_SESSION['usuario'] = $usuario;
        $_SESSION['last_activity'] = time();
        $_SESSION['login_time'] = time();
        // Log del login exitoso
        error_log("Login exitoso - Usuario: $usuario, IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
        
        if ($this->isAjaxRequest()) {
            $this->sendSuccessResponse(['redirect' => BASE_URL . 'includes/menu.php'], 'Inicio de sesión exitoso');
        } else {
            header("Location: " . BASE_URL . "includes/menu.php");
            exit();
        }
    }
    
    
    
    
    /**
     * Valida y sanitiza la entrada
     */
    private function validateInput($input) 
    {
        return sanitizeInput($input);
    }
}

// Procesar la petición
$controller = new AuthController();
$controller->login();
