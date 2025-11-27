<?php
/**
 * Controlador para gestión del perfil de usuario
 * Maneja actualización de datos, cambio de contraseña y descarga de datos
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';
require_once __DIR__ . '/../models/BitacoraModel.php';

class PerfilController extends BaseController {
    private $usuarioModel;
    private $bitacora;
    private $bitacoraModel;
    
    public function __construct() {
        $this->usuarioModel = new UsuarioModel();
        $this->bitacora = new BitacoraServicio();
        $this->bitacoraModel = new BitacoraModel();
    }
    
    /**
     * Procesa las peticiones del perfil
     */
    public function procesarPeticion() {
        // Verificar que el usuario esté autenticado
        if (!isset($_SESSION['usuario_id'])) {
            // Auditoría de acceso denegado
            $this->bitacora->registrarEvento('PERFIL_ACCESO', 'denegado', [
                'tipo_recurso' => 'perfil',
                'descripcion' => 'No autorizado'
            ]);
            $this->sendErrorResponse('No autorizado', 401, 'NOT_AUTHORIZED');
            return;
        }
        
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Auditoría de petición con método no permitido
            $this->bitacora->registrarEvento('PERFIL_PETICION', 'denegado', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)$_SESSION['usuario_id'],
                'descripcion' => 'Método no permitido'
            ]);
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return;
        }
        
        // Parámetro canónico: 'accion' (solo)
        $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
        
        switch ($accion) {
            case 'actualizar_perfil':
                $this->actualizarPerfil();
                break;
                
            case 'cambiar_password':
                $this->cambiarPassword();
                break;
                
            case 'descargar_datos':
                $this->descargarDatos();
                break;

            case 'actividad_reciente':
                $this->actividadRecienteUsuario();
                break;
                
            default:
                $this->bitacora->registrarEvento('PERFIL_PETICION', 'denegado', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$_SESSION['usuario_id'],
                    'descripcion' => 'Acción no válida'
                ]);
                $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Actualiza los datos del perfil del usuario
     */
    private function actualizarPerfil() {
        try {
            $usuarioId = $_SESSION['usuario_id'];
            $nombres = trim($_POST['nombres'] ?? '');
            $apellidos = trim($_POST['apellidos'] ?? '');
            $email = trim($_POST['email'] ?? '');
            
            // Validaciones
            $errores = $this->validarDatosPerfil($nombres, $apellidos, $email, $usuarioId);
            
            if (!empty($errores)) {
                $this->bitacora->registrarEvento('PERFIL_ACTUALIZAR', 'denegado', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => implode(', ', $errores)
                ]);
                $this->sendErrorResponse(implode(', ', $errores), 400, 'VALIDATION_ERROR', $errores);
                return;
            }
            
            // Actualizar en la base de datos
            $resultado = $this->usuarioModel->actualizarPerfil($usuarioId, $nombres, $apellidos, $email);
            
            if ($resultado) {
                // Actualizar datos en la sesión
                $_SESSION['usuario_nombres'] = $nombres;
                $_SESSION['usuario_apellidos'] = $apellidos;
                $_SESSION['usuario_email'] = $email;
                
                // Actualizar también el array user_data si existe
                if (isset($_SESSION['user_data'])) {
                    $_SESSION['user_data']['nombres'] = $nombres;
                    $_SESSION['user_data']['apellidos'] = $apellidos;
                    $_SESSION['user_data']['email'] = $email;
                    // Actualizar timestamp del cache
                    $_SESSION['user_data_timestamp'] = time();
                }
                
                // Registrar actividad
                $this->registrarActividad('Perfil actualizado');
                // Auditoría de actualización exitosa
                $this->bitacora->registrarEvento('PERFIL_ACTUALIZAR', 'exito', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Perfil actualizado correctamente'
                ]);
                
                $this->sendSuccessResponse(null, 'Perfil actualizado correctamente');
            } else {
                // Auditoría de error al actualizar
                $this->bitacora->registrarEvento('PERFIL_ACTUALIZAR', 'error', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Error al actualizar el perfil'
                ]);
                $this->sendErrorResponse('Error al actualizar el perfil', 500, 'SERVER_ERROR');
            }
            
        } catch (Exception $e) {
            error_log("Error al actualizar perfil: " . $e->getMessage());
            // Auditoría de excepción
            $this->bitacora->registrarEvento('PERFIL_ACTUALIZAR', 'error', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)($_SESSION['usuario_id'] ?? 0),
                'descripcion' => 'Excepción al actualizar perfil'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Cambia la contraseña del usuario
     */
    private function cambiarPassword() {
        try {
            $usuarioId = $_SESSION['usuario_id'];
            $passwordActual = $_POST['password_actual'] ?? '';
            $passwordNueva = $_POST['password_nueva'] ?? '';
            
            // Validar contraseña actual
            if (!$this->usuarioModel->verificarPassword($usuarioId, $passwordActual)) {
                $this->bitacora->registrarEvento('PERFIL_PASSWORD', 'denegado', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Contraseña actual incorrecta'
                ]);
                $this->sendErrorResponse('La contraseña actual es incorrecta', 400, 'INVALID_CURRENT_PASSWORD');
                return;
            }
            
            // Validar nueva contraseña
            $errores = $this->validarPassword($passwordNueva);
            if (!empty($errores)) {
                $this->bitacora->registrarEvento('PERFIL_PASSWORD', 'denegado', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => implode(', ', $errores)
                ]);
                $this->sendErrorResponse(implode(', ', $errores), 400, 'VALIDATION_ERROR', $errores);
                return;
            }
            
            // Actualizar contraseña
            $resultado = $this->usuarioModel->cambiarPassword($usuarioId, $passwordNueva);
            
            if ($resultado) {
                // Registrar actividad
                $this->registrarActividad('Contraseña cambiada');
                $this->bitacora->registrarEvento('PERFIL_PASSWORD', 'exito', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Contraseña cambiada correctamente'
                ]);
                
                $this->sendSuccessResponse(null, 'Contraseña cambiada correctamente');
            } else {
                $this->bitacora->registrarEvento('PERFIL_PASSWORD', 'error', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Error al cambiar la contraseña'
                ]);
                $this->sendErrorResponse('Error al cambiar la contraseña', 500, 'SERVER_ERROR');
            }
            
        } catch (Exception $e) {
            error_log("Error al cambiar contraseña: " . $e->getMessage());
            $this->bitacora->registrarEvento('PERFIL_PASSWORD', 'error', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)($_SESSION['usuario_id'] ?? 0),
                'descripcion' => 'Excepción al cambiar contraseña'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Genera y descarga los datos del usuario
     */
    private function descargarDatos() {
        try {
            $usuarioId = $_SESSION['usuario_id'];
            
            // Obtener datos del usuario
            $datosUsuario = $this->usuarioModel->obtenerDatosCompletos($usuarioId);
            
            if (!$datosUsuario) {
                $this->bitacora->registrarEvento('PERFIL_DESCARGAR', 'error', [
                    'tipo_recurso' => 'perfil',
                    'id_recurso' => (int)$usuarioId,
                    'descripcion' => 'Error al obtener los datos del usuario'
                ]);
                $this->sendErrorResponse('Error al obtener los datos del usuario', 500, 'SERVER_ERROR');
                return;
            }
            
            // Preparar datos para descarga (sin información sensible)
            $datosDescarga = [
                'informacion_personal' => [
                    'nombres' => $datosUsuario['nombres'],
                    'apellidos' => $datosUsuario['apellidos'],
                    'email' => $datosUsuario['email'],
                    'usuario' => $datosUsuario['usuario'],
                    'rol' => $datosUsuario['rol_nombre'],
                    'fecha_creacion' => $datosUsuario['fecha_creacion'],
                    'ultimo_acceso' => $datosUsuario['ultimo_acceso']
                ],
                'configuracion' => [
                    'estado' => $datosUsuario['estado'],
                    'zona_horaria' => 'America/Bogota',
                    'idioma' => 'es'
                ],
                'metadatos' => [
                    'fecha_descarga' => date('Y-m-d H:i'),
                    'version_sistema' => (defined('APP_VERSION') ? APP_VERSION : '1.0.0')
                ]
            ];
            
            // Registrar actividad
            $this->registrarActividad('Datos descargados');
            $this->bitacora->registrarEvento('PERFIL_DESCARGAR', 'exito', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)$usuarioId,
                'descripcion' => 'Descarga de datos de perfil'
            ]);
            
            // Configurar headers para descarga
            header('Content-Type: application/json; charset=utf-8');
            header('Content-Disposition: attachment; filename="mis_datos_perfil.json"');
            header('Cache-Control: no-cache, must-revalidate');
            header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');
            
            echo json_encode($datosDescarga, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            
        } catch (Exception $e) {
            error_log("Error al descargar datos: " . $e->getMessage());
            $this->bitacora->registrarEvento('PERFIL_DESCARGAR', 'error', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)($_SESSION['usuario_id'] ?? 0),
                'descripcion' => 'Excepción al descargar datos'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Valida los datos del perfil
     */
    private function validarDatosPerfil($nombres, $apellidos, $email, $usuarioId) {
        $errores = [];
        
        // Validar nombres
        if (empty($nombres)) {
            $errores[] = 'Los nombres son obligatorios';
        } elseif (strlen($nombres) < 2) {
            $errores[] = 'Los nombres deben tener al menos 2 caracteres';
        } elseif (strlen($nombres) > 50) {
            $errores[] = 'Los nombres no pueden exceder 50 caracteres';
        }
        
        // Validar apellidos
        if (empty($apellidos)) {
            $errores[] = 'Los apellidos son obligatorios';
        } elseif (strlen($apellidos) < 2) {
            $errores[] = 'Los apellidos deben tener al menos 2 caracteres';
        } elseif (strlen($apellidos) > 50) {
            $errores[] = 'Los apellidos no pueden exceder 50 caracteres';
        }
        
        // Validar email
        if (empty($email)) {
            $errores[] = 'El correo electrónico es obligatorio';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errores[] = 'El correo electrónico no es válido';
        } elseif (strlen($email) > 100) {
            $errores[] = 'El correo electrónico no puede exceder 100 caracteres';
        } else {
            // Verificar que el email no esté en uso por otro usuario
            if ($this->usuarioModel->emailExiste($email, $usuarioId)) {
                $errores[] = 'El correo electrónico ya está en uso por otro usuario';
            }
        }
        
        return $errores;
    }
    
    /**
     * Valida la nueva contraseña
     */
    private function validarPassword($password) {
        $errores = [];
        
        if (empty($password)) {
            $errores[] = 'La contraseña es obligatoria';
        }
        
        return $errores;
    }
    
    /**
     * Registra una actividad del usuario
     */
    private function registrarActividad($descripcion) {
        try {
            $this->usuarioModel->registrarActividad($_SESSION['usuario_id'], $descripcion);
        } catch (Exception $e) {
            error_log("Error al registrar actividad: " . $e->getMessage());
        }
    }

    /**
     * Retorna actividad reciente del usuario desde bitácora
     */
    private function actividadRecienteUsuario() {
        try {
            $usuarioId = $_SESSION['usuario_id'] ?? null;
            if (!$usuarioId) {
                // Auditoría de consulta denegada
                $this->bitacora->registrarEvento('PERFIL_ACTIVIDAD', 'denegado', [
                    'tipo_recurso' => 'perfil',
                    'descripcion' => 'No autorizado para consultar actividad reciente'
                ]);
                $this->sendErrorResponse('No autorizado', 401, 'NOT_AUTHORIZED');
                return;
            }

            $eventos = $this->bitacoraModel->obtenerEventosPorUsuario((int)$usuarioId, 10);
            // Mapear a estructura amigable para UI
            $mapped = array_map(function($e) {
                // Tipo visual según estado_evento
                $tipo = 'info';
                if ($e['estado_evento'] === 'exito') $tipo = 'success';
                elseif ($e['estado_evento'] === 'error') $tipo = 'danger';
                elseif ($e['estado_evento'] === 'denegado') $tipo = 'warning';

                return [
                    'accion' => $e['accion'],
                    'descripcion' => $e['descripcion'] ?? null,
                    'fecha' => $e['fecha_hora'] ?? null,
                    'tipo' => $tipo,
                    'ruta' => $e['ruta'] ?? null,
                    'origen' => $e['origen'] ?? null,
                    'recurso' => $e['tipo_recurso'] ?? null
                ];
            }, $eventos);

            // Auditoría de consulta exitosa
            $this->bitacora->registrarEvento('PERFIL_ACTIVIDAD', 'exito', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)$usuarioId,
                'descripcion' => 'Consulta de actividad reciente',
                'cantidad' => is_array($mapped) ? count($mapped) : null
            ]);
            $this->sendSuccessResponse($mapped);
        } catch (Exception $e) {
            error_log("Error al obtener actividad reciente usuario: " . $e->getMessage());
            // Auditoría de error en consulta de actividad
            $this->bitacora->registrarEvento('PERFIL_ACTIVIDAD', 'error', [
                'tipo_recurso' => 'perfil',
                'id_recurso' => (int)($_SESSION['usuario_id'] ?? 0),
                'descripcion' => 'Error al consultar actividad reciente'
            ]);
            $this->sendErrorResponse('Error al obtener actividad reciente', 500, 'SERVER_ERROR');
        }
    }
    

}

// Procesar la petición
$controller = new PerfilController();
$controller->procesarPeticion();
?>