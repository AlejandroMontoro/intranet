<?php
session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../models/RolModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class RolController extends BaseController {
    private $rolModel;
    private $bitacora;
    
    public function __construct() {
        $this->rolModel = new RolModel();
        $this->bitacora = new BitacoraServicio();
    }
    
    /**
     * Procesar las peticiones AJAX
     */
    public function procesarPeticion() {
        // Verificar que el usuario esté autenticado
        if (!$this->requireAuthentication()) {
            return;
        }
        
        // Parámetro canónico: 'accion' (solo)
        $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
        
        try {
            switch ($accion) {
                case 'listar':
                    $this->listarRoles();
                    break;
                case 'obtener':
                    $this->obtenerRol();
                    break;
                case 'crear':
                    $this->crearRol();
                    break;
                case 'actualizar':
                    $this->actualizarRol();
                    break;
                case 'eliminar':
                    $this->eliminarRol();
                    break;
                case 'cambiar_estado':
                    $this->cambiarEstadoRol();
                    break;
                case 'cancelar':
                    $this->cancelarRol();
                    break;
                case 'obtener_usuarios':
                    $this->obtenerUsuariosDelRol();
                    break;
                default:
                    // Auditoría: petición inválida en módulo Roles
                    $this->bitacora->registrarEvento('ROL_PETICION', 'denegado', [
                        'tipo_recurso' => 'rol',
                        'descripcion' => 'Acción no válida'
                    ]);
                    $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            // Auditoría: error procesando petición en módulo Roles
            $this->bitacora->registrarEvento('ROL_PETICION', 'error', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Excepción procesando petición'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Listar todos los roles
     */
    private function listarRoles() {
        try {
            $roles = $this->rolModel->obtenerTodosLosRoles();
            
            // Formatear los datos para DataTables
            $data = [];
            foreach ($roles as $rol) {
                // Usar el campo estatus con códigos de una letra
                switch ($rol['estatus']) {
                    case 'A':
                        $estadoBadge = '<span class="badge bg-success">Activo</span>';
                        break;
                    case 'D':
                        $estadoBadge = '<span class="badge bg-warning">Desactivado</span>';
                        break;
                    case 'B':
                        $estadoBadge = '<span class="badge bg-danger">Baja</span>';
                        break;
                    default:
                        $estadoBadge = '<span class="badge bg-secondary">Desconocido</span>';
                }
                
                $acciones = $this->generarBotonesAccion($rol);
                
                $data[] = [
                    'id' => $rol['id'],
                    'nombre' => htmlspecialchars($rol['nombre']),
                    'descripcion' => htmlspecialchars($rol['descripcion'] ?? ''),
                    'total_usuarios' => $rol['total_usuarios'],
                    'estatus' => $rol['estatus'],
                    'estado' => $estadoBadge,
                    'fecha_creacion' => $rol['fecha_creacion'],
                    'acciones' => $acciones
                ];
            }
            
            // Auditoría de consulta de roles
            $this->bitacora->registrarEvento('ROL_CONSULTAR', 'exito', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Listado de roles'
            ]);
            $this->sendSuccessResponse($data);
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_CONSULTAR', 'error', [
                'tipo_recurso' => 'rol',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener la lista de roles', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtener un rol específico
     */
    private function obtenerRol() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $rol = $this->rolModel->obtenerRolPorId($id);
            
            if (!$rol) {
                $this->sendErrorResponse('Rol no encontrado', 404, 'ROLE_NOT_FOUND');
                return;
            }
            
            $this->sendSuccessResponse($rol);
        } catch (Exception $e) {
            $this->sendErrorResponse('Error al obtener el rol', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Crear un nuevo rol
     */
    private function crearRol() {
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estatus = isset($_POST['activo']) && $_POST['activo'] ? 'A' : 'D';
        
        // Validaciones
        if (empty($nombre)) {
            $this->bitacora->registrarEvento('ROL_CREAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Nombre de rol requerido'
            ]);
            $this->sendErrorResponse('El nombre del rol es requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        if (strlen($nombre) > 50) {
            $this->bitacora->registrarEvento('ROL_CREAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'Nombre de rol excede 50 caracteres'
            ]);
            $this->sendErrorResponse('El nombre del rol no puede exceder 50 caracteres', 422, 'NAME_TOO_LONG');
            return;
        }
        
        try {
            $id = $this->rolModel->crearRol($nombre, $descripcion, $estatus);
            $this->bitacora->registrarEvento('ROL_CREAR', 'exito', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => 'Rol creado exitosamente'
            ]);
            $this->sendSuccessResponse(['id' => $id], 'Rol creado exitosamente');
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_CREAR', 'error', [
                'tipo_recurso' => 'rol',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Actualizar un rol existente
     */
    private function actualizarRol() {
        $id = $_POST['id'] ?? 0;
        $nombre = trim($_POST['nombre'] ?? '');
        $descripcion = trim($_POST['descripcion'] ?? '');
        $estatus = isset($_POST['activo']) && $_POST['activo'] ? 'A' : 'D';
        
        // Validaciones
        if (!$id) {
            $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'ID de rol requerido'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        if (empty($nombre)) {
            $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => 'Nombre de rol requerido'
            ]);
            $this->sendErrorResponse('El nombre del rol es requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        if (strlen($nombre) > 50) {
            $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => 'Nombre de rol excede 50 caracteres'
            ]);
            $this->sendErrorResponse('El nombre del rol no puede exceder 50 caracteres', 422, 'NAME_TOO_LONG');
            return;
        }
        
        try {
            $resultado = $this->rolModel->actualizarRol($id, $nombre, $descripcion, $estatus);
            
            if ($resultado) {
                $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'exito', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'Rol actualizado exitosamente'
                ]);
                $this->sendSuccessResponse(null, 'Rol actualizado exitosamente');
            } else {
                $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'denegado', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'No se pudo actualizar el rol'
                ]);
                $this->sendErrorResponse('No se pudo actualizar el rol', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_ACTUALIZAR', 'error', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Eliminar un rol
     */
    private function eliminarRol() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $this->bitacora->registrarEvento('ROL_ELIMINAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'ID de rol requerido'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $resultado = $this->rolModel->eliminarRol($id);
            
            if ($resultado) {
                $this->bitacora->registrarEvento('ROL_ELIMINAR', 'exito', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'Rol eliminado exitosamente'
                ]);
                $this->sendSuccessResponse(null, 'Rol eliminado exitosamente');
            } else {
                $this->bitacora->registrarEvento('ROL_ELIMINAR', 'denegado', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'No se pudo eliminar el rol'
                ]);
                $this->sendErrorResponse('No se pudo eliminar el rol', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_ELIMINAR', 'error', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Cambiar estado de un rol
     */
    private function cambiarEstadoRol() {
        $id = $_POST['id'] ?? 0;
        $activo = $_POST['activo'] ?? 0;
        $estatus = $activo ? 'A' : 'D';
        
        if (!$id) {
            $this->bitacora->registrarEvento('ROL_ESTADO_CAMBIAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'ID de rol requerido para cambio de estado'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $resultado = $this->rolModel->cambiarEstadoRol($id, $estatus);
            
            if ($resultado) {
                $mensaje = $activo ? 'Rol activado exitosamente' : 'Rol desactivado exitosamente';
                $this->bitacora->registrarEvento('ROL_ESTADO_CAMBIAR', 'exito', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => $mensaje
                ]);
                $this->sendSuccessResponse(null, $mensaje);
            } else {
                $this->bitacora->registrarEvento('ROL_ESTADO_CAMBIAR', 'denegado', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'No se pudo cambiar el estado del rol'
                ]);
                $this->sendErrorResponse('No se pudo cambiar el estado del rol', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_ESTADO_CAMBIAR', 'error', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Cancelar un rol
     */
    private function cancelarRol() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            $this->bitacora->registrarEvento('ROL_CANCELAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'ID de rol requerido para cancelación'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $resultado = $this->rolModel->cancelarRol($id);
            
            if ($resultado) {
                $this->bitacora->registrarEvento('ROL_CANCELAR', 'exito', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'Rol cancelado exitosamente'
                ]);
                $this->sendSuccessResponse(null, 'Rol cancelado exitosamente');
            } else {
                $this->bitacora->registrarEvento('ROL_CANCELAR', 'denegado', [
                    'tipo_recurso' => 'rol',
                    'id_recurso' => $id,
                    'descripcion' => 'No se pudo cancelar el rol'
                ]);
                $this->sendErrorResponse('No se pudo cancelar el rol', 500, 'SERVER_ERROR');
            }
        } catch (Exception $e) {
            $this->bitacora->registrarEvento('ROL_CANCELAR', 'error', [
                'tipo_recurso' => 'rol',
                'id_recurso' => $id,
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }

    /**
     * Obtener usuarios asignados a un rol
     */
    private function obtenerUsuariosDelRol() {
        $id = $_POST['id'] ?? 0;
        
        if (!$id) {
            // Auditoría de consulta denegada por falta de ID
            $this->bitacora->registrarEvento('ROL_USUARIOS_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'rol',
                'descripcion' => 'ID de rol requerido para consultar usuarios'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        try {
            $usuarios = $this->rolModel->obtenerUsuariosDelRol($id);
            // Auditoría de consulta exitosa
            $this->bitacora->registrarEvento('ROL_USUARIOS_CONSULTAR', 'exito', [
                'tipo_recurso' => 'rol',
                'id_recurso' => (int)$id,
                'descripcion' => 'Consulta de usuarios del rol',
                'cantidad' => is_array($usuarios) ? count($usuarios) : null
            ]);
            $this->sendSuccessResponse($usuarios);
        } catch (Exception $e) {
            // Auditoría de error en consulta
            $this->bitacora->registrarEvento('ROL_USUARIOS_CONSULTAR', 'error', [
                'tipo_recurso' => 'rol',
                'id_recurso' => (int)$id,
                'descripcion' => 'Error al consultar usuarios del rol'
            ]);
            $this->sendErrorResponse('Error al obtener usuarios del rol', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Generar botones de acción para cada rol
     */
    private function generarBotonesAccion($rol) {
        $botones = '<div class="d-flex gap-1">';

        // Ver usuarios
        $botones .= '<i class="bi bi-people text-info fs-5 cursor-pointer action-icon" onclick="verUsuariosRol(' . $rol['id'] . ')" title="' . getMsg('generales.accionVerUsuarios', 'Ver usuarios') . '"></i>';

        // Editar (solo si no está cancelado)
        if ($rol['estatus'] !== 'B') {
            $botones .= '<i class="bi bi-pencil text-primary fs-5 cursor-pointer action-icon" onclick="editarRol(' . $rol['id'] . ')" title="' . getMsg('generales.accionEditar', 'Editar') . '"></i>';
        }

        // Botones de estado según el estatus actual
        switch ($rol['estatus']) {
            case 'A':
                $botones .= '<i class="bi bi-toggle-on text-success fs-5 cursor-pointer action-icon" onclick="cambiarEstadoRol(' . $rol['id'] . ', this, 0)" title="' . getMsg('generales.accionDesactivar', 'Desactivar') . '"></i>';
                $botones .= '<i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="cancelarRol(' . $rol['id'] . ')" title="' . getMsg('generales.accionDarDeBaja', 'Dar de baja') . '"></i>';
                break;
            case 'D':
                $botones .= '<i class="bi bi-toggle-off text-warning fs-5 cursor-pointer action-icon" onclick="cambiarEstadoRol(' . $rol['id'] . ', this, 1)" title="' . getMsg('generales.accionActivar', 'Activar') . '"></i>';
                $botones .= '<i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="cancelarRol(' . $rol['id'] . ')" title="' . getMsg('generales.accionDarDeBaja', 'Dar de baja') . '"></i>';
                break;
            case 'B':
                // Los roles dados de baja no pueden cambiar de estado
                $botones .= '<i class="bi bi-x-circle-fill text-muted fs-5" title="' . getMsg('generales.estadoDadoBajaPermanente', 'Dado de baja permanentemente') . '"></i>';
                break;
            default:
                $botones .= '<i class="bi bi-question-circle text-muted fs-5" title="' . getMsg('generales.estadoDesconocido', 'Estado desconocido') . '"></i>';
        }

        // Eliminar (solo si no tiene usuarios y no está dado de baja)
        if ($rol['total_usuarios'] == 0 && $rol['estatus'] !== 'B') {
    $botones .= '<i class="bi bi-trash text-danger fs-5 cursor-pointer action-icon" onclick="confirmarEliminarRol(' . $rol['id'] . ')" title="' . getMsg('generales.accionEliminar', 'Eliminar') . '"></i>';
        }

        $botones .= '</div>';
        
        return $botones;
    }


}

// Procesar la petición si se accede directamente al controlador
if ($_SERVER['REQUEST_METHOD'] === 'POST' || $_SERVER['REQUEST_METHOD'] === 'GET') {
    $controller = new RolController();
    $controller->procesarPeticion();
}
?>