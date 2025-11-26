<?php
/**
 * Controlador de Configuración del Sistema
 * Maneja las operaciones de configuración del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/ConfiguracionSistemaModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

/**
 * Clase para manejar la configuración del sistema
 */
class ConfiguracionSistemaController extends BaseController 
{
    private $configuracionSistemaModel;
    private $bitacora;
    
    public function __construct() 
    {
        $this->configuracionSistemaModel = new ConfiguracionSistemaModel();
        $this->bitacora = new BitacoraServicio();
    }
    
    /**
     * Procesa las peticiones de configuración
     */
    public function procesarPeticion() 
    {
        // Verificar que el usuario esté autenticado
        if (!isset($_SESSION['user_id'])) {
            // Auditoría: acceso denegado
            $this->bitacora->registrarEvento('CONFIG_ACCESO', 'denegado', [
                'tipo_recurso' => 'config',
                'descripcion' => 'No autorizado'
            ]);
            $this->sendErrorResponse('No autorizado', 401, 'NOT_AUTHORIZED');
            return;
        }
        
        // Solo acepta peticiones POST para modificar configuración
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Auditoría: método no permitido
            $this->bitacora->registrarEvento('CONFIG_PETICION', 'denegado', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'Método no permitido'
            ]);
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return;
        }
        
        $accion = $this->validateInput($_POST['accion'] ?? '');
        
        if (empty($accion)) {
            $this->bitacora->registrarEvento('CONFIG_PETICION', 'denegado', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'Acción no especificada'
            ]);
            $this->sendErrorResponse('Acción no especificada', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            switch ($accion) {
                case 'obtener':
                    $this->obtenerConfiguracion();
                    break;
                    
                case 'actualizar':
                    $this->actualizarConfiguracion();
                    break;
                    
                default:
                    $this->bitacora->registrarEvento('CONFIG_PETICION', 'denegado', [
                        'tipo_recurso' => 'config',
                        'id_recurso' => (int)$_SESSION['user_id'],
                        'descripcion' => 'Acción no válida'
                    ]);
                    $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en ConfiguracionSistemaController: " . $e->getMessage());
            $this->bitacora->registrarEvento('CONFIG_PETICION', 'error', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)($_SESSION['user_id'] ?? 0),
                'descripcion' => 'Excepción en procesamiento de petición'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtiene la configuración actual del sistema
     */
    private function obtenerConfiguracion() 
    {
        $configuracion = $this->configuracionSistemaModel->obtenerConfiguracion();
        $this->bitacora->registrarEvento('CONFIG_CONSULTAR', 'exito', [
            'tipo_recurso' => 'config',
            'id_recurso' => (int)$_SESSION['user_id'],
            'descripcion' => 'Consulta configuración actual'
        ]);
        $this->sendSuccessResponse($configuracion);
    }
    
    /**
     * Actualiza la configuración del sistema
     */
    private function actualizarConfiguracion() 
    {
        // Validar y sanitizar datos de entrada
        $validationResult = $this->validateConfigurationData();
        
        if (!$validationResult['success']) {
            $this->bitacora->registrarEvento('CONFIG_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => $validationResult['message']
            ]);
            $this->sendErrorResponse($validationResult['message'], 400, 'VALIDATION_ERROR');
            return;
        }
        
        $datos = $validationResult['data'];
        
        // Procesar logo si se ha subido
        $logoResult = $this->processLogoUpload();
        if ($logoResult['success'] && $logoResult['filename']) {
            $datos['logo_sistema'] = $logoResult['filename'];
            // Auditoría: logo actualizado
            $this->bitacora->registrarEvento('CONFIG_LOGO_SUBIR', 'exito', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'Logo del sistema actualizado'
            ]);
        } elseif (!$logoResult['success'] && $logoResult['error']) {
            $this->bitacora->registrarEvento('CONFIG_LOGO_SUBIR', 'denegado', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => $logoResult['error']
            ]);
            // Diferenciar entre error de validación (tipo/tamaño) y error del servidor (guardar)
            $isServerIssue = strpos($logoResult['error'], 'No se pudo guardar') !== false;
            $this->sendErrorResponse($logoResult['error'], $isServerIssue ? 500 : 400, $isServerIssue ? 'SERVER_ERROR' : 'VALIDATION_ERROR');
            return;
        }
        
        // Verificar si se está activando el modo mantenimiento
        $modoMantenimientoAnterior = $this->configuracionSistemaModel->obtenerConfiguracionPorClave('modo_mantenimiento');
        $activandoMantenimiento = ($modoMantenimientoAnterior != '1' && $datos['modo_mantenimiento'] == 1);
        
        // Actualizar configuración
        $resultado = $this->configuracionSistemaModel->actualizarConfiguracion($datos);
        
        if ($resultado) {
            // Si se está activando el modo mantenimiento, cerrar sesiones de usuarios no admin
            if ($activandoMantenimiento) {
                $this->bitacora->registrarEvento('CONFIG_MANTENIMIENTO_ACTIVADO', 'exito', [
                    'tipo_recurso' => 'config',
                    'id_recurso' => (int)$_SESSION['user_id'],
                    'descripcion' => 'Modo mantenimiento activado'
                ]);
                $this->cerrarSesionesNoAdmin();
            }
            
            // Log de la actualización
            $usuario = $_SESSION['usuario'] ?? 'unknown';
            error_log("Configuración actualizada por usuario: $usuario");
            $this->bitacora->registrarEvento('CONFIG_ACTUALIZAR', 'exito', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'Configuración del sistema actualizada exitosamente'
            ]);
            
            $this->sendSuccessResponse(null, 'Configuración del sistema actualizada exitosamente');
        } else {
            $this->bitacora->registrarEvento('CONFIG_ACTUALIZAR', 'error', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'No se pudo actualizar la configuración del sistema'
            ]);
            $this->sendErrorResponse('No se pudo actualizar la configuración del sistema. Verifique los datos e intente nuevamente', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Cierra las sesiones de usuarios no administradores cuando se activa el modo mantenimiento
     */
    private function cerrarSesionesNoAdmin() 
    {
        try {
            // Obtener el directorio de sesiones de PHP
            $sessionPath = session_save_path();
            if (empty($sessionPath)) {
                $sessionPath = sys_get_temp_dir();
            }
            
            // Si no podemos acceder al directorio de sesiones, registrar el evento
            if (!is_dir($sessionPath) || !is_readable($sessionPath)) {
                error_log("No se puede acceder al directorio de sesiones para cerrar sesiones no admin");
                $this->bitacora->registrarEvento('CONFIG_MANTENIMIENTO_SESIONES', 'error', [
                    'tipo_recurso' => 'config',
                    'id_recurso' => (int)$_SESSION['user_id'],
                    'descripcion' => 'No se puede acceder al directorio de sesiones'
                ]);
                return;
            }
            
            // Buscar archivos de sesión
            $sessionFiles = glob($sessionPath . '/sess_*');
            $sesionesEliminadas = 0;
            
            foreach ($sessionFiles as $sessionFile) {
                if (is_file($sessionFile) && is_readable($sessionFile)) {
                    $sessionData = file_get_contents($sessionFile);
                    
                    // Decodificar datos de sesión de PHP
                    $sessionArray = $this->unserializeSession($sessionData);
                    
                    if ($sessionArray && isset($sessionArray['user_data'])) {
                        $userData = $sessionArray['user_data'];
                        
                        // Verificar si NO es administrador
                        $isAdmin = ($userData['rol_id'] == 1 || 
                                   strtolower($userData['nombre_rol']) == 'administrador');
                        
                        // Si no es admin, eliminar el archivo de sesión
                        if (!$isAdmin) {
                            if (unlink($sessionFile)) {
                                $sesionesEliminadas++;
                            }
                        }
                    }
                }
            }
            
            error_log("Modo mantenimiento activado: $sesionesEliminadas sesiones de usuarios no admin cerradas");
            $this->bitacora->registrarEvento('CONFIG_MANTENIMIENTO_SESIONES', 'exito', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => "Sesiones no admin cerradas: $sesionesEliminadas"
            ]);
            
        } catch (Exception $e) {
            error_log("Error cerrando sesiones no admin: " . $e->getMessage());
            $this->bitacora->registrarEvento('CONFIG_MANTENIMIENTO_SESIONES', 'error', [
                'tipo_recurso' => 'config',
                'id_recurso' => (int)$_SESSION['user_id'],
                'descripcion' => 'Excepción al cerrar sesiones no admin'
            ]);
        }
    }
    
    /**
     * Deserializa datos de sesión de PHP
     */
    private function unserializeSession($sessionData) 
    {
        $returnData = array();
        $offset = 0;
        
        while ($offset < strlen($sessionData)) {
            if (!strstr(substr($sessionData, $offset), "|")) {
                break;
            }
            
            $pos = strpos($sessionData, "|", $offset);
            $num = $pos - $offset;
            $varname = substr($sessionData, $offset, $num);
            $offset += $num + 1;
            $data = unserialize(substr($sessionData, $offset));
            $returnData[$varname] = $data;
            $offset += strlen(serialize($data));
        }
        
        return $returnData;
    }

    /**
     * Valida y sanitiza los datos de configuración
     */
    private function validateConfigurationData() 
    {
        // El nombre del sistema es obligatorio para la configuración
        if (empty($_POST['nombre_sistema'])) {
            return [
                'success' => false,
                'message' => 'El nombre del sistema es obligatorio',
                'data' => null
            ];
        }
        
        if (empty($_POST['version_sistema'])) {
            return [
                'success' => false,
                'message' => 'La versión del sistema es obligatoria',
                'data' => null
            ];
        }
        
        // Validar longitud de campos
        if (strlen($_POST['nombre_sistema']) > 100) {
            return [
                'success' => false,
                'message' => 'El nombre del sistema no puede exceder 100 caracteres',
                'data' => null
            ];
        }
        
        if (strlen($_POST['version_sistema']) > 20) {
            return [
                'success' => false,
                'message' => 'La versión del sistema no puede exceder 20 caracteres',
                'data' => null
            ];
        }
        
        if (isset($_POST['descripcion_sistema']) && strlen($_POST['descripcion_sistema']) > 500) {
            return [
                'success' => false,
                'message' => 'La descripción del sistema no puede exceder 500 caracteres',
                'data' => null
            ];
        }
        
        // Validar timeout de sesión
        $timeout = intval($_POST['session_timeout_minutos'] ?? 30);
        if ($timeout < 5 || $timeout > 1440) {
            return [
                'success' => false,
                'message' => 'El tiempo de sesión debe estar entre 5 y 1440 minutos (24 horas)',
                'data' => null
            ];
        }
        
        // Validar email del administrador si está presente
        $emailAdmin = $this->validateInput($_POST['email_administrador'] ?? '', 255);
        if (!empty($emailAdmin) && !filter_var($emailAdmin, FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'El email del administrador no es válido',
                'data' => null
            ];
        }
        
        // Validar emails de copia si están presentes
        $emailsCC = $this->validateInput($_POST['email_cc'] ?? '', 1000);
        if (!empty($emailsCC)) {
            $emails = array_map('trim', explode(',', $emailsCC));
            foreach ($emails as $email) {
                if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    return [
                        'success' => false,
                        'message' => "El email '$email' en la lista de copia no es válido",
                        'data' => null
                    ];
                }
            }
        }

        $datos = [
            'nombre_sistema' => $this->validateInput($_POST['nombre_sistema'], 100),
            'descripcion_sistema' => $this->validateInput($_POST['descripcion_sistema'] ?? '', 500),
            'version_sistema' => $this->validateInput($_POST['version_sistema'], 20),
            'session_timeout_minutos' => $timeout,
            'modo_mantenimiento' => $this->validateBoolean($_POST['modo_mantenimiento'] ?? 0),
            'mensaje_mantenimiento' => $this->validateInput($_POST['mensaje_mantenimiento'] ?? '', 1000),
            'email_administrador' => $emailAdmin,
            'email_cc' => $emailsCC
        ];

        // Validar tema de topbar (paleta segura)
$allowedThemes = ['default','dark','primary','indigo','success','navy','secondary','danger','orange'];
        $topbarThemeInput = strtolower($this->validateInput($_POST['topbar_theme'] ?? 'default', 20));
        $datos['topbar_theme'] = in_array($topbarThemeInput, $allowedThemes) ? $topbarThemeInput : 'default';
        
        return [
            'success' => true,
            'message' => null,
            'data' => $datos
        ];
    }
    
    /**
     * Procesa la subida del logo del sistema
     */
    private function processLogoUpload() 
    {
        if (!isset($_FILES['logo_sistema']) || $_FILES['logo_sistema']['error'] !== UPLOAD_ERR_OK) {
            return ['success' => true, 'filename' => null, 'error' => null];
        }
        
        $file = $_FILES['logo_sistema'];
        
        // Validar tipo de archivo
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
        if (!in_array($file['type'], $allowedTypes)) {
            return ['success' => false, 'filename' => null, 'error' => 'Solo se permiten archivos de imagen (JPEG, PNG, GIF, WebP)'];
        }
        
        // Validar tamaño (máximo 2MB)
        if ($file['size'] > 2 * 1024 * 1024) {
            return ['success' => false, 'filename' => null, 'error' => 'El logo no puede superar los 2MB de tamaño'];
        }
        
        // Generar nombre de archivo seguro
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'logo_sistema.' . strtolower($extension);
        $uploadPath = '../assets/img/' . $filename;
        
        // Crear directorio si no existe
        $uploadDir = dirname($uploadPath);
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        // Mover archivo
        if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => true, 'filename' => $filename, 'error' => null];
        } else {
            return ['success' => false, 'filename' => null, 'error' => 'No se pudo guardar el logo en el servidor. Verifique los permisos de escritura'];
        }
    }
    
    /**
     * Valida y sanitiza entrada de texto
     */
    private function validateInput($input, $maxLength = null) 
    {
        $input = sanitizeInput($input);
        
        if ($maxLength && strlen($input) > $maxLength) {
            return substr($input, 0, $maxLength);
        }
        
        return $input;
    }
    
    /**
     * Valida entrada de entero
     */
    private function validateInteger($input, $min = null, $max = null) 
    {
        $value = filter_var($input, FILTER_VALIDATE_INT);
        
        if ($value === false) {
            return $min ?? 0;
        }
        
        if ($min !== null && $value < $min) {
            return $min;
        }
        
        if ($max !== null && $value > $max) {
            return $max;
        }
        
        return $value;
    }
    
    /**
     * Valida entrada booleana
     */
    private function validateBoolean($input) 
    {
        return $input == '1' || $input === true ? 1 : 0;
    }
    

}

// Procesar la petición
$controller = new ConfiguracionSistemaController();
$controller->procesarPeticion();
