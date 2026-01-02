<?php
session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/UsuarioModel.php';
require_once __DIR__ . '/../models/RolModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class UsuarioController extends BaseController {
    private $usuarioModel;
    private $rolModel;
    private $bitacora;
    
    public function __construct() {
        $this->usuarioModel = new UsuarioModel();
        $this->rolModel = new RolModel();
        $this->bitacora = new BitacoraServicio();
        
    }


    /**
     * Verificación silenciosa de permisos (sin enviar respuesta)
     */
    
    
    /**
     * Procesar las peticiones AJAX
     */
    public function procesarPeticion() {
        // Requiere sesión activa para gestionar usuarios
        if (!$this->requireAuthentication()) {
            return;
        }
        
        // Parámetro canónico: 'accion' (solo)
        $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
        
        try {
            switch ($accion) {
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
                case 'buscar_empleado':
                    $this->buscarEmpleado();
                    break;
                
                default:
                    // Auditoría: petición inválida en módulo Usuarios
                    $this->bitacora->registrarEvento('USUARIO_PETICION', 'denegado', [
                        'tipo_recurso' => 'usuario',
                        'descripcion' => 'Acción no válida'
                    ]);
                    $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en UsuarioController: " . $e->getMessage());
            // Auditoría: error procesando petición en módulo Usuarios
            $this->bitacora->registrarEvento('USUARIO_PETICION', 'error', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Excepción procesando petición: ' . $e->getMessage()
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }

    private function buscarEmpleado() {
        if (!$this->requireAuthentication()) {
            return;
        }
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $num = isset($_POST['num_empleado']) ? trim($_POST['num_empleado']) : (isset($_POST['id_usuario']) ? trim($_POST['id_usuario']) : '');
        if ($num === '') {
            $this->bitacora->registrarEvento('USUARIO_EMPLEADO_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Número de empleado requerido'
            ]);
            $this->sendErrorResponse('Número de empleado requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        if (!preg_match('/^[0-9]+$/', $num)) {
            $this->sendErrorResponse('El número de empleado debe ser numérico', 400, 'INVALID_NUMBER');
            return;
        }
        $res = relojSelectOne('SELECT id_num_empleado, nombre, ap_paterno, ap_materno FROM tbEmpleados WHERE id_num_empleado = ? AND status = "A" LIMIT 1', 'i', [intval($num)]);
        if (!$res || !$res['success'] || empty($res['data'])) {
            $this->bitacora->registrarEvento('USUARIO_EMPLEADO_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Empleado no encontrado'
            ]);
            $this->sendErrorResponse('No existe el número de empleado', 404, 'EMP_NOT_FOUND');
            return;
        }
        $data = $res['data'];
        $this->bitacora->registrarEvento('USUARIO_EMPLEADO_CONSULTAR', 'exito', [
            'tipo_recurso' => 'usuario',
            'descripcion' => 'Consulta de empleado para autocompletar'
        ]);
        $this->sendSuccessResponse([
            'id_num_empleado' => $data['id_num_empleado'],
            'nombre' => $data['nombre'],
            'ap_paterno' => $data['ap_paterno'],
            'ap_materno' => $data['ap_materno']
        ]);
    }

    /**
     * Endpoint de diagnóstico para auditar permisos efectivos en sesión
     * Útil para validar discrepancias entre la vista y la BD/SESION
     */
    

    /**
     * Obtener permisos otorgados por los roles del usuario (solo lectura)
     */
    

    
    /**
     * Listar todos los usuarios con sus roles
     */
    private function listarUsuarios() {
        if (!$this->requireAuthentication()) {
            return;
        }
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
            
            // Auditoría de consulta de usuarios
            $this->bitacora->registrarEvento('USUARIO_CONSULTAR', 'exito', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Listado de usuarios'
            ]);
            $this->sendSuccessResponse($data);
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('USUARIO_CONSULTAR', 'error', [
                'tipo_recurso' => 'usuario',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener la lista de usuarios', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtener un usuario específico
     */
    private function obtenerUsuario() {
        if (!$this->requireAuthentication()) {
            return;
        }
        $id = $_POST['id'] ?? $_GET['id'] ?? 0;
        
        if (!$id) {
            $this->bitacora->registrarEvento('USUARIO_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'ID de usuario requerido'
            ]);
            $this->sendErrorResponse('ID de usuario requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $usuario = $this->usuarioModel->obtenerPorId($id);
            
            if (!$usuario) {
                $this->sendErrorResponse('Usuario no encontrado', 404, 'USER_NOT_FOUND');
                return;
            }
            
            // Obtener roles del usuario
            $roles = $this->obtenerRolesUsuario($id);
            $usuario['roles'] = $roles;
            
            $this->bitacora->registrarEvento('USUARIO_CONSULTAR', 'exito', [
                'tipo_recurso' => 'usuario',
                'id_recurso' => (int)$id,
                'descripcion' => 'Consulta de usuario por ID'
            ]);
            $this->sendSuccessResponse($usuario);
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('USUARIO_CONSULTAR', 'error', [
                'tipo_recurso' => 'usuario',
                'id_recurso' => (int)$id,
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener el usuario', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Crear un nuevo usuario
     */
    private function crearUsuario() {
        if (!$this->requireAuthentication()) {
            return;
        }
        $bitacora = $this->bitacora;
        // Campos obligatorios para crear un usuario
        $requiredFields = ['id_usuario', 'nombres', 'apellidos', 'password'];
        foreach ($requiredFields as $field) {
            if (empty($_POST[$field])) {
                $bitacora->registrarEvento('USUARIO_CREAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'descripcion' => "Campo requerido faltante: $field"
                ]);
                $this->sendErrorResponse("El campo $field es requerido", 400, 'REQUIRED_FIELD');
                return;
            }
        }
        // Validaciones de formato
        if (!preg_match('/^\d+$/', (string)$_POST['id_usuario'])) {
            $bitacora->registrarEvento('USUARIO_CREAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'ID de usuario debe ser numérico'
            ]);
            $this->sendErrorResponse('El ID de usuario debe ser numérico', 400, 'INVALID_ID');
            return;
        }
        if (!empty($_POST['email'])) {
            $email = trim($_POST['email']);
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $bitacora->registrarEvento('USUARIO_CREAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'descripcion' => 'Email inválido'
                ]);
                $this->sendErrorResponse('El email no es válido', 400, 'INVALID_EMAIL');
                return;
            }
        }
        
        try {
            // Verificar que el ID de usuario no exista
            if ($this->usuarioModel->existe($_POST['id_usuario'])) {
                $bitacora->registrarEvento('USUARIO_CREAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($_POST['id_usuario']),
                    'descripcion' => 'ID de usuario ya existe'
                ]);
                $this->sendErrorResponse('El ID de usuario ya existe', 409, 'ALREADY_EXISTS');
                return;
            }
            
            // Verificar que el email no esté en uso (si se proporcionó)
            if (!empty($_POST['email']) && $this->usuarioModel->emailEnUso($_POST['email'])) {
                $bitacora->registrarEvento('USUARIO_CREAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'descripcion' => 'Email en uso'
                ]);
                $this->sendErrorResponse('El email ya está en uso', 409, 'ALREADY_EXISTS');
                return;
            }
            
            // Preparar datos del usuario
            $datosUsuario = [
                'id_usuario' => trim($_POST['id_usuario']),
                'nombres' => trim($_POST['nombres']),
                'apellidos' => trim($_POST['apellidos']),
                'email' => isset($_POST['email']) && trim($_POST['email']) !== '' ? trim($_POST['email']) : null,
                'password' => $_POST['password'],
                'estatus' => $_POST['estatus'] ?? 'A'
            ];

            // Validar selección de rol única (si se proporcionan roles)
            if (isset($_POST['roles'])) {
                $rolesInput = $_POST['roles'];
                // Normalizar a arreglo
                if (!is_array($rolesInput)) {
                    $rolesInput = [$rolesInput];
                }
                // Solo se permite un rol por usuario
                if (count($rolesInput) !== 1) {
                    $this->sendErrorResponse('Por el momento solo se permite un rol por usuario', 400, 'INVALID_REQUEST');
                    return;
                }
            }
            
            // Crear usuario
            $resultado = $this->usuarioModel->crear($datosUsuario);
            
            if ($resultado) {
                // Asignar roles si se proporcionaron
                if (!empty($_POST['roles']) && is_array($_POST['roles'])) {
                    // Asegurar asignación única
                    $rolesUnicos = array_slice($_POST['roles'], 0, 1);
                    $this->asignarRoles($_POST['id_usuario'], $rolesUnicos);
                }
                $bitacora->registrarEvento('USUARIO_CREAR', 'exito', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($_POST['id_usuario']),
                    'descripcion' => 'Usuario creado exitosamente'
                ]);
                
                $this->sendSuccessResponse(null, 'Usuario creado exitosamente');
            } else {
            $bitacora->registrarEvento('USUARIO_CREAR', 'error', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Error al crear el usuario'
            ]);
            $this->sendErrorResponse('Error al crear el usuario', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $bitacora->registrarEvento('USUARIO_CREAR', 'error', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'Excepción al crear usuario: ' . $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al crear el usuario: ' . $e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Actualizar un usuario existente
     */
    private function actualizarUsuario() {
        if (!$this->requireAuthentication()) {
            return;
        }
        $bitacora = $this->bitacora;
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'ID de usuario requerido'
            ]);
            $this->sendErrorResponse('ID de usuario requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            // Verificar que el usuario existe
            if (!$this->usuarioModel->existe($id)) {
                $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Usuario no encontrado'
                ]);
                $this->sendErrorResponse('Usuario no encontrado', 404, 'USER_NOT_FOUND');
                return;
            }
            
            // Verificar email único (excluyendo el usuario actual)
            if (!empty($_POST['email']) && $this->usuarioModel->emailEnUso($_POST['email'], $id)) {
                $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'denegado', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Email en uso por otro usuario'
                ]);
                $this->sendErrorResponse('El email ya está en uso por otro usuario', 409, 'ALREADY_EXISTS');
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
                    // Validar selección única
                    if (count($_POST['roles']) !== 1) {
                        $this->sendErrorResponse('Por el momento solo se permite un rol por usuario', 400, 'INVALID_REQUEST');
                        return;
                    }
                    $rolesUnicos = array_slice($_POST['roles'], 0, 1);
                $this->actualizarRoles($id, $rolesUnicos);
                }
                $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'exito', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Usuario actualizado exitosamente'
                ]);
                
                $this->sendSuccessResponse(null, 'Usuario actualizado exitosamente');
            } else {
                $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'error', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Error al actualizar usuario'
                ]);
                $this->sendErrorResponse('Error al actualizar el usuario', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $bitacora->registrarEvento('USUARIO_ACTUALIZAR', 'error', [
                'tipo_recurso' => 'usuario',
                'id_recurso' => intval($id),
                'descripcion' => 'Excepción al actualizar usuario'
            ]);
            $this->sendErrorResponse('Error al actualizar el usuario: ' . $e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Eliminar un usuario (soft delete)
     */
    private function eliminarUsuario() {
        if (!$this->requireAuthentication()) {
            return;
        }
        $bitacora = $this->bitacora;
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $bitacora->registrarEvento('USUARIO_ELIMINAR', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'ID de usuario requerido'
            ]);
            $this->sendErrorResponse('ID de usuario requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $resultado = $this->usuarioModel->eliminar($id);
            
            if ($resultado) {
                $bitacora->registrarEvento('USUARIO_ELIMINAR', 'exito', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Usuario eliminado exitosamente'
                ]);
                $this->sendSuccessResponse(null, 'Usuario eliminado exitosamente');
            } else {
                $bitacora->registrarEvento('USUARIO_ELIMINAR', 'error', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Error al eliminar usuario'
                ]);
                $this->sendErrorResponse('Error al eliminar el usuario', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $bitacora->registrarEvento('USUARIO_ELIMINAR', 'error', [
                'tipo_recurso' => 'usuario',
                'id_recurso' => intval($id),
                'descripcion' => 'Excepción al eliminar usuario'
            ]);
            $this->sendErrorResponse('Error al eliminar el usuario: ' . $e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Cambiar estado de un usuario
     */
    private function cambiarEstadoUsuario() {
        if (!$this->requireAuthentication()) {
            return;
        }
        $bitacora = $this->bitacora;
        $id = $_POST['id'] ?? 0;
        $nuevoEstado = $_POST['estado'] ?? '';
        
        if (!$id || !$nuevoEstado) {
            $bitacora->registrarEvento('USUARIO_CAMBIAR_ESTADO', 'denegado', [
                'tipo_recurso' => 'usuario',
                'descripcion' => 'ID y estado requeridos'
            ]);
            $this->sendErrorResponse('ID de usuario y estado requeridos', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $resultado = $this->usuarioModel->actualizar($id, ['estatus' => $nuevoEstado]);
            
            if ($resultado) {
                $estadoTexto = $nuevoEstado === 'A' ? 'activado' : 'desactivado';
                $bitacora->registrarEvento('USUARIO_CAMBIAR_ESTADO', 'exito', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => "Usuario $estadoTexto"
                ]);
                $this->sendSuccessResponse(null, "Usuario $estadoTexto exitosamente");
            } else {
                $bitacora->registrarEvento('USUARIO_CAMBIAR_ESTADO', 'error', [
                    'tipo_recurso' => 'usuario',
                    'id_recurso' => intval($id),
                    'descripcion' => 'Error al cambiar estado del usuario'
                ]);
                $this->sendErrorResponse('Error al cambiar el estado del usuario', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $bitacora->registrarEvento('USUARIO_CAMBIAR_ESTADO', 'error', [
                'tipo_recurso' => 'usuario',
                'id_recurso' => intval($id),
                'descripcion' => 'Excepción al cambiar estado del usuario'
            ]);
            $this->sendErrorResponse('Error al cambiar el estado: ' . $e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtener todos los roles disponibles
     */
    private function obtenerRoles() {
        if (!$this->requireAuthentication()) {
            return;
        }
        try {
            $roles = $this->rolModel->obtenerTodosLosRoles();
            // Auditoría de consulta de roles
            $this->bitacora->registrarEvento('ROL_CONSULTAR', 'exito', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Consulta de roles disponibles',
                'cantidad' => is_array($roles) ? count($roles) : null
            ]);
            $this->sendSuccessResponse($roles);
        } catch (Exception $e) {
            // Auditoría de error en consulta de roles
            $this->bitacora->registrarEvento('ROL_CONSULTAR', 'error', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Error al consultar roles disponibles'
            ]);
            $this->sendErrorResponse('Error al obtener los roles', 500, 'SERVER_ERROR');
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
            $this->sendErrorResponse('Error al obtener estadísticas', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Verificar si un email está disponible
     */
    private function verificarEmail() {
        $email = $_POST['email'] ?? '';
        $excluirId = $_POST['excluir_id'] ?? null;
        
        if (!$email) {
            $this->sendErrorResponse('Email requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $enUso = $this->usuarioModel->emailEnUso($email, $excluirId);
            $this->sendSuccessResponse(['disponible' => !$enUso]);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al verificar email', 500, 'SERVER_ERROR');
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
            $botones .= '<i class="bi bi-pencil text-primary cursor-pointer action-icon" onclick="editarUsuario(' . $usuario['id_usuario'] . ')" title="' . getMsg('generales.accionEditar', 'Editar') . '"></i>';
        }
        
        // Botón ver detalles (siempre disponible para autenticados)
        $botones .= '<i class="bi bi-eye-fill text-info cursor-pointer action-icon" onclick="verUsuario(' . $usuario['id_usuario'] . ')" title="' . getMsg('generales.accionVerDetalles', 'Ver detalles') . '"></i>';
        
        // Botones de estado según el estatus actual
        switch ($usuario['estatus']) {
            case 'A':
                $botones .= '<i class="bi bi-toggle-on text-success cursor-pointer action-icon" onclick="cambiarEstadoUsuario(' . $usuario['id_usuario'] . ', \'D\')" title="' . getMsg('generales.accionDesactivar', 'Desactivar') . '"></i>';
                break;
            case 'D':
                $botones .= '<i class="bi bi-toggle-off text-warning cursor-pointer action-icon" onclick="cambiarEstadoUsuario(' . $usuario['id_usuario'] . ', \'A\')" title="' . getMsg('generales.accionActivar', 'Activar') . '"></i>';
                break;
            case 'B':
                $botones .= '<i class="bi bi-x-circle-fill text-muted" title="' . getMsg('generales.estadoUsuarioEliminado', 'Usuario eliminado') . '"></i>';
                break;
        }
        
        // Botón eliminar (solo para usuarios activos o desactivados)
        if ($usuario['estatus'] !== 'B') {
    $botones .= '<i class="bi bi-trash text-danger cursor-pointer action-icon" onclick="confirmarEliminarUsuario(' . $usuario['id_usuario'] . ')" title="' . getMsg('generales.accionEliminar', 'Eliminar') . '"></i>';
        }
        
        $botones .= '</div>';
        
        return $botones;
    }
    
    /**
     * Obtener color del avatar basado en el ID
     */
    private function getAvatarColor($id) {
        require_once __DIR__ . '/../helpers/AvatarHelper.php';
        return getAvatarColor($id);
    }
    
    /**
     * Generar iniciales del nombre completo
     */
    private function getInitials($name) {
        require_once __DIR__ . '/../includes/AvatarRender.php';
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
        
        return date('Y-m-d H:i', $timestamp);
    }
    

}

// Procesar la petición si se accede directamente al controlador
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $controller = new UsuarioController();
    $controller->procesarPeticion();
}
?>
