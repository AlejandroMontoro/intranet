<?php
session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/Usuario.php';
require_once __DIR__ . '/../models/RolModel.php';

class UsuarioController extends BaseController {
    private $usuarioModel;
    private $rolModel;
    
    public function __construct() {
        $this->usuarioModel = new Usuario();
        $this->rolModel = new RolModel();
    }
    
    /**
     * Procesar las peticiones AJAX
     */
    public function procesarPeticion() {
        // Requiere sesión activa para gestionar usuarios
        if (!$this->requireAuthentication()) {
            return;
        }
        
        $action = $_POST['action'] ?? $_GET['action'] ?? '';
        
        try {
            switch ($action) {
                case 'listar':
                    $this->listarUsuarios();
                    break;
                case 'obtener':
                    $this->obtenerUsuario();
                    break;
                case 'crear':
                    $this->crearUsuario();
                    break;
                case 'actualizar':
                    $this->actualizarUsuario();
                    break;
                case 'eliminar':
                    $this->eliminarUsuario();
                    break;
                case 'cambiar_estado':
                    $this->cambiarEstadoUsuario();
                    break;
                case 'obtener_roles':
                    $this->obtenerRoles();
                    break;
                case 'obtener_estadisticas':
                    $this->obtenerEstadisticas();
                    break;
                case 'verificar_email':
                    $this->verificarEmail();
                    break;
                default:
                    $this->sendErrorResponse('Acción no válida');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en UsuarioController: " . $e->getMessage());
            $this->sendErrorResponse('Error interno del servidor', 500);
        }
    }
    
    /**
     * Listar todos los usuarios con sus roles
     */
    private function listarUsuarios() {
        try {
            $usuarios = $this->usuarioModel->obtenerTodos();
            
            // Formatear los datos para DataTables
            $data = [];
            foreach ($usuarios as $usuario) {
                // Obtener roles del usuario
                $roles = $this->obtenerRolesUsuario($usuario['id_usuario']);
                $rolesTexto = !empty($roles) ? implode(', ', array_column($roles, 'nombre')) : 'Sin rol';
                
                // Estado del usuario
                switch ($usuario['estatus']) {
                    case 'A':
                        $estadoBadge = '<span class="badge bg-success">Activo</span>';
                        break;
                    case 'D':
                        $estadoBadge = '<span class="badge bg-warning">Desactivado</span>';
                        break;
                    case 'B':
                        $estadoBadge = '<span class="badge bg-danger">Eliminado</span>';
                        break;
                    default:
                        $estadoBadge = '<span class="badge bg-secondary">Desconocido</span>';
                }
                
                // Avatar con iniciales del nombre completo
                $nombreCompleto = trim($usuario['nombres'] . ' ' . $usuario['apellidos']);
                $iniciales = $this->getInitials($nombreCompleto);
                $colorAvatar = $this->getAvatarColor($usuario['id_usuario']);
                
                // Formatear último login
                $ultimoLogin = $usuario['ultimo_login'] ? 
                    $this->formatearFecha($usuario['ultimo_login']) : 
                    'Nunca';
                
                $acciones = $this->generarBotonesAccion($usuario);
                
                $data[] = [
                    'id' => $usuario['id_usuario'],
                    'usuario' => '<div class="d-flex align-items-center">
                                    <div class="avatar-circle ' . $colorAvatar . ' text-white me-2">' . $iniciales . '</div>
                                    <strong>' . htmlspecialchars($usuario['id_usuario']) . '</strong>
                                  </div>',
                    'nombre_completo' => htmlspecialchars($usuario['nombres'] . ' ' . $usuario['apellidos']),
                    'email' => htmlspecialchars($usuario['email']),
                    'roles' => $rolesTexto,
                    'ultimo_login' => $ultimoLogin,
                    'estatus' => $usuario['estatus'],
                    'estado' => $estadoBadge,
                    'fecha_creacion' => $usuario['fecha_creacion'],
                    'acciones' => $acciones
                ];
            }
            
            $this->sendSuccessResponse($data);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al obtener la lista de usuarios', 500);
        }
    }
    
    /**
     * Obtener un usuario específico
     */
    private function obtenerUsuario() {
        $id = $_POST['id'] ?? $_GET['id'] ?? 0;
        
        if (!$id) {
            $this->sendErrorResponse('ID de usuario requerido');
            return;
        }
        
        try {
            $usuario = $this->usuarioModel->obtenerPorId($id);
            
            if (!$usuario) {
                $this->sendErrorResponse('Usuario no encontrado');
                return;
            }
            
            // Obtener roles del usuario
            $roles = $this->obtenerRolesUsuario($id);
            $usuario['roles'] = $roles;
            
            $this->sendSuccessResponse($usuario);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al obtener el usuario', 500);
        }
    }
    
    /**
     * Crear un nuevo usuario
     */
    private function crearUsuario() {
        // Campos obligatorios para crear un usuario
        $requiredFields = ['id_usuario', 'nombres', 'apellidos', 'email', 'password'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $this->sendErrorResponse("El campo $field es requerido");
                return;
            }
        }
        
        try {
            // Verificar que el ID de usuario no exista
            if ($this->usuarioModel->existe($_POST['id_usuario'])) {
                $this->sendErrorResponse('El ID de usuario ya existe');
                return;
            }
            
            // Verificar que el email no esté en uso
            if ($this->usuarioModel->emailEnUso($_POST['email'])) {
                $this->sendErrorResponse('El email ya está en uso');
                return;
            }
            
            // Preparar datos del usuario
            $datosUsuario = [
                'id_usuario' => trim($_POST['id_usuario']),
                'nombres' => trim($_POST['nombres']),
                'apellidos' => trim($_POST['apellidos']),
                'email' => trim($_POST['email']),
                'password' => $_POST['password'],
                'estatus' => $_POST['estatus'] ?? 'A'
            ];
            
            // Crear usuario
            $resultado = $this->usuarioModel->crear($datosUsuario);
            
            if ($resultado) {
                // Asignar roles si se proporcionaron
                if (!empty($_POST['roles']) && is_array($_POST['roles'])) {
                    $this->asignarRoles($_POST['id_usuario'], $_POST['roles']);
                }
                
                $this->sendSuccessResponse(null, 'Usuario creado exitosamente');
            } else {
                $this->sendErrorResponse('Error al crear el usuario');
            }
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al crear el usuario: ' . $e->getMessage());
        }
    }
    
    /**
     * Actualizar un usuario existente
     */
    private function actualizarUsuario() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $this->sendErrorResponse('ID de usuario requerido');
            return;
        }
        
        try {
            // Verificar que el usuario existe
            if (!$this->usuarioModel->existe($id)) {
                $this->sendErrorResponse('Usuario no encontrado');
                return;
            }
            
            // Verificar email único (excluyendo el usuario actual)
            if (!empty($_POST['email']) && $this->usuarioModel->emailEnUso($_POST['email'], $id)) {
                $this->sendErrorResponse('El email ya está en uso por otro usuario');
                return;
            }
            
            // Preparar datos para actualizar
            $datosActualizar = [];
            $camposPermitidos = ['nombres', 'apellidos', 'email', 'estatus'];
            
            foreach ($camposPermitidos as $campo) {
                if (isset($_POST[$campo])) {
                    $datosActualizar[$campo] = trim($_POST[$campo]);
                }
            }
            
            // Actualizar contraseña si se proporciona (para creación) o nueva contraseña (para edición)
            if (!empty($_POST['password'])) {
                $datosActualizar['password'] = $_POST['password'];
            } elseif (!empty($_POST['nueva_password'])) {
                $datosActualizar['password'] = $_POST['nueva_password'];
            }
            
            // Actualizar usuario
            $resultado = $this->usuarioModel->actualizar($id, $datosActualizar);
            
            if ($resultado) {
                // Actualizar roles si se proporcionaron
                if (isset($_POST['roles']) && is_array($_POST['roles'])) {
                    $this->actualizarRoles($id, $_POST['roles']);
                }
                
                $this->sendSuccessResponse(null, 'Usuario actualizado exitosamente');
            } else {
                $this->sendErrorResponse('Error al actualizar el usuario');
            }
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al actualizar el usuario: ' . $e->getMessage());
        }
    }
    
    /**
     * Eliminar un usuario (soft delete)
     */
    private function eliminarUsuario() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $this->sendErrorResponse('ID de usuario requerido');
            return;
        }
        
        try {
            $resultado = $this->usuarioModel->eliminar($id);
            
            if ($resultado) {
                $this->sendSuccessResponse(null, 'Usuario eliminado exitosamente');
            } else {
                $this->sendErrorResponse('Error al eliminar el usuario');
            }
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al eliminar el usuario: ' . $e->getMessage());
        }
    }
    
    /**
     * Cambiar estado de un usuario
     */
    private function cambiarEstadoUsuario() {
        $id = $_POST['id'] ?? 0;
        $nuevoEstado = $_POST['estado'] ?? '';
        
        if (!$id || !$nuevoEstado) {
            $this->sendErrorResponse('ID de usuario y estado requeridos');
            return;
        }
        
        try {
            $resultado = $this->usuarioModel->actualizar($id, ['estatus' => $nuevoEstado]);
            
            if ($resultado) {
                $estadoTexto = $nuevoEstado === 'A' ? 'activado' : 'desactivado';
                $this->sendSuccessResponse(null, "Usuario $estadoTexto exitosamente");
            } else {
                $this->sendErrorResponse('Error al cambiar el estado del usuario');
            }
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al cambiar el estado: ' . $e->getMessage());
        }
    }
    
    /**
     * Obtener todos los roles disponibles
     */
    private function obtenerRoles() {
        try {
            $roles = $this->rolModel->obtenerTodosLosRoles();
            $this->sendSuccessResponse($roles);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al obtener los roles', 500);
        }
    }
    
    /**
     * Obtener estadísticas de usuarios
     */
    private function obtenerEstadisticas() {
        try {
            $usuarios = $this->usuarioModel->obtenerTodos();
            
            $total = count($usuarios);
            $activos = count(array_filter($usuarios, function($u) { return $u['estatus'] === 'A'; }));
            $inactivos = count(array_filter($usuarios, function($u) { return $u['estatus'] === 'I'; }));
            
            // Usuarios conectados hoy
            $hoy = date('Y-m-d');
            $conectadosHoy = count(array_filter($usuarios, function($u) use ($hoy) {
                return $u['ultimo_login'] && date('Y-m-d', strtotime($u['ultimo_login'])) === $hoy;
            }));
            
            $estadisticas = [
                'total' => $total,
                'activos' => $activos,
                'inactivos' => $inactivos,
                'conectados_hoy' => $conectadosHoy
            ];
            
            $this->sendSuccessResponse($estadisticas);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al obtener estadísticas', 500);
        }
    }
    
    /**
     * Verificar si un email está disponible
     */
    private function verificarEmail() {
        $email = $_POST['email'] ?? '';
        $excluirId = $_POST['excluir_id'] ?? null;
        
        if (!$email) {
            $this->sendErrorResponse('Email requerido');
            return;
        }
        
        try {
            $enUso = $this->usuarioModel->emailEnUso($email, $excluirId);
            $this->sendSuccessResponse(['disponible' => !$enUso]);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al verificar email', 500);
        }
    }
    
    /**
     * Obtener roles de un usuario específico
     */
    private function obtenerRolesUsuario($idUsuario) {
        try {
            // Usar el modelo RolModel que ya tiene la funcionalidad
            return $this->rolModel->obtenerRolesUsuario($idUsuario);
        } catch (Exception $e) {
            error_log("Error al obtener roles del usuario {$idUsuario}: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Asignar roles a un usuario
     */
    private function asignarRoles($idUsuario, $roles) {
        return $this->rolModel->asignarRolesUsuario($idUsuario, $roles);
    }
    
    /**
     * Actualizar roles de un usuario
     */
    private function actualizarRoles($idUsuario, $roles) {
        return $this->rolModel->actualizarRolesUsuario($idUsuario, $roles);
    }
    
    /**
     * Generar botones de acción para cada usuario
     */
    private function generarBotonesAccion($usuario) {
        $botones = '<div class="d-flex gap-1">';
        
        // Botón editar (siempre disponible para usuarios no eliminados)
        if ($usuario['estatus'] !== 'B') {
            $botones .= '<i class="bi bi-pencil text-primary fs-5 cursor-pointer action-icon" onclick="editarUsuario(' . $usuario['id_usuario'] . ')" title="Editar"></i>';
        }
        
        // Botón ver detalles
        $botones .= '<i class="bi bi-eye-fill text-info fs-5 cursor-pointer action-icon" onclick="verUsuario(' . $usuario['id_usuario'] . ')" title="Ver detalles"></i>';
        
        // Botones de estado según el estatus actual
        switch ($usuario['estatus']) {
            case 'A':
                $botones .= '<i class="bi bi-toggle-on text-success fs-5 cursor-pointer action-icon" onclick="cambiarEstadoUsuario(' . $usuario['id_usuario'] . ', \'D\')" title="Desactivar"></i>';
                break;
            case 'D':
                $botones .= '<i class="bi bi-toggle-off text-warning fs-5 cursor-pointer action-icon" onclick="cambiarEstadoUsuario(' . $usuario['id_usuario'] . ', \'A\')" title="Activar"></i>';
                break;
            case 'B':
                $botones .= '<i class="bi bi-x-circle-fill text-muted fs-5" title="Usuario eliminado"></i>';
                break;
        }
        
        // Botón eliminar (solo para usuarios activos o desactivados)
        if ($usuario['estatus'] !== 'B') {
            $botones .= '<i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="confirmarEliminarUsuario(' . $usuario['id_usuario'] . ')" title="Eliminar"></i>';
        }
        
        $botones .= '</div>';
        
        return $botones;
    }
    
    /**
     * Obtener color del avatar basado en el ID
     */
    private function getAvatarColor($id) {
        require_once __DIR__ . '/../helpers/avatar-helper.php';
        return getAvatarColor($id);
    }
    
    /**
     * Generar iniciales del nombre completo
     */
    private function getInitials($name) {
        require_once __DIR__ . '/../includes/avatar-helper.php';
        return getInitials($name);
    }
    
    /**
     * Formatear fecha de manera estándar
     */
    private function formatearFecha($fecha) {
        if (empty($fecha)) {
            return 'No disponible';
        }
        
        $timestamp = strtotime($fecha);
        if ($timestamp === false) {
            return 'Fecha inválida';
        }
        
        return date('d/m/Y H:i', $timestamp);
    }
    

}

// Procesar la petición si se accede directamente al controlador
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $controller = new UsuarioController();
    $controller->procesarPeticion();
}
?>