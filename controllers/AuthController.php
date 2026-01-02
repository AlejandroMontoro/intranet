<?php
/**
 * Controlador de Autenticación
 * Maneja el proceso de login del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/AuthModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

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
        $bitacora = new BitacoraServicio();
        // Verificar que sea una petición POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Auditoría: método no permitido
            $bitacora->registrarEvento('LOGIN_FALLIDO', 'denegado', [
                'tipo_recurso' => 'autenticacion',
                'descripcion' => 'Método no permitido para login'
            ]);
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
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
            // Auditoría: credenciales incompletas
            $bitacora->registrarEvento('LOGIN_FALLIDO', 'denegado', [
                'tipo_recurso' => 'autenticacion',
                'descripcion' => 'Credenciales incompletas'
            ]);
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Usuario y contraseña son requeridos', 400, 'MISSING_CREDENTIALS');
            } else {
                header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                exit();
            }
            return;
        }
        
        // Validar longitud de credenciales
        if (strlen($usuario) > 50 || strlen($password) > 255) {
            // Auditoría: credenciales inválidas
            $bitacora->registrarEvento('LOGIN_FALLIDO', 'denegado', [
                'tipo_recurso' => 'autenticacion',
                'descripcion' => 'Credenciales inválidas (longitud)'
            ]);
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Credenciales inválidas', 400, 'INVALID_CREDENTIALS_FORMAT');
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
                            // Auditoría: login denegado por mantenimiento
                            $bitacora->registrarEvento('LOGIN_DENEGADO_MANTENIMIENTO', 'denegado', [
                                'tipo_recurso' => 'sistema',
                                'id_usuario' => $usuarioValido['id_usuario'] ?? null,
                                'id_rol' => $usuarioConRol['rol_id'] ?? null,
                                'descripcion' => 'Acceso denegado por modo mantenimiento'
                            ]);
                            if ($this->isAjaxRequest()) {
                                $this->sendErrorResponse('Sistema en mantenimiento. Solo administradores pueden acceder.', 403, 'MAINTENANCE_MODE');
                            } else {
                                header("Location: " . BASE_URL . "views/mantenimiento/index.php");
                                exit();
                            }
                            return;
                        }
                    } else {
                        // Si no se pueden obtener los datos del rol, denegar acceso por seguridad
                        $bitacora->registrarEvento('LOGIN_DENEGADO_MANTENIMIENTO', 'denegado', [
                            'tipo_recurso' => 'sistema',
                            'id_usuario' => $usuarioValido['id_usuario'] ?? null,
                            'descripcion' => 'Acceso denegado: rol no disponible durante mantenimiento'
                        ]);
                        if ($this->isAjaxRequest()) {
                            $this->sendErrorResponse('Sistema en mantenimiento. Solo administradores pueden acceder.', 403, 'MAINTENANCE_MODE');
                        } else {
                            header("Location: " . BASE_URL . "views/mantenimiento/index.php");
                            exit();
                        }
                        return;
                    }
                }
                
                $this->handleSuccessfulLogin($usuarioValido, $usuario);
            } else {
                // Auditoría: usuario o contraseña incorrectos
                $bitacora->registrarEvento('LOGIN_FALLIDO', 'denegado', [
                    'tipo_recurso' => 'autenticacion',
                    'descripcion' => 'Usuario o contraseña incorrectos'
                ]);
                if ($this->isAjaxRequest()) {
                    $this->sendErrorResponse('Usuario o contraseña incorrectos', 401, 'INVALID_CREDENTIALS');
                } else {
                    header("Location: " . BASE_URL . "views/auth/login.php?error=1");
                    exit();
                }
            }
            
        } catch (Exception $e) {
            error_log("Error en AuthController::login(): " . $e->getMessage());
            // Auditoría: error interno del servidor
            $bitacora->registrarEvento('LOGIN_ERROR', 'error', [
                'tipo_recurso' => 'autenticacion',
                'descripcion' => 'Error interno del servidor en login'
            ]);
            if ($this->isAjaxRequest()) {
                $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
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
        // Intentar obtener y guardar el rol del usuario para auditoría consistente
        try {
            $usuarioConRol = $this->authModel->obtenerUsuarioConRol($usuarioData['id_usuario']);
            if ($usuarioConRol) {
                if (isset($usuarioConRol['rol_id'])) {
                    $_SESSION['rol_id'] = $usuarioConRol['rol_id'];
                }
                if (isset($usuarioConRol['nombre_rol'])) {
                    $_SESSION['nombre_rol'] = $usuarioConRol['nombre_rol'];
                }
                
                // Restaurar compatibilidad con user_data para módulos legacy
                $_SESSION['user_data'] = [
                    'id_usuario' => $usuarioData['id_usuario'],
                    'usuario' => $usuario,
                    'nombres' => $usuarioData['nombres'] ?? '',
                    'apellidos' => $usuarioData['apellidos'] ?? '',
                    'email' => $usuarioData['email'] ?? '',
                    'rol_id' => $usuarioConRol['rol_id'] ?? null,
                    'nombre_rol' => $usuarioConRol['nombre_rol'] ?? '',
                    'rol_nombre' => $usuarioConRol['nombre_rol'] ?? '' // Alias común
                ];
            }
        } catch (Exception $e) {
            // No bloquear el login por fallas al obtener rol; se registra solo si está disponible
            error_log('AuthController::handleSuccessfulLogin - No se pudo obtener rol del usuario: ' . $e->getMessage());
        }
        $_SESSION['usuario'] = $usuario;
        $_SESSION['last_activity'] = time();
        $_SESSION['login_time'] = time();
        // Log del login exitoso
        error_log("Login exitoso - Usuario: $usuario, IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown'));

        // Auditoría: login exitoso
        $bitacora = new BitacoraServicio();
        $bitacora->registrarEvento('LOGIN_EXITO', 'exito', [
            'tipo_recurso' => 'usuario',
            'id_usuario' => $usuarioData['id_usuario'] ?? null,
            'id_recurso' => $usuarioData['id_usuario'] ?? null,
            'descripcion' => 'Inicio de sesión exitoso'
        ]);
        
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
