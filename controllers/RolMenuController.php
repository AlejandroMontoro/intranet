<?php
/**
 * Controlador para gestión de asignaciones de menús a roles
 * Maneja las operaciones CRUD y respuestas AJAX
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/messages.php';
require_once __DIR__ . '/../models/RolMenuModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class RolMenuController extends BaseController
{
    private $rolMenuModel;
    private $bitacora;
    
    public function __construct()
    {
        $this->rolMenuModel = new RolMenuModel();
        $this->bitacora = new BitacoraServicio();
    }
    
    /**
     * Procesa las peticiones de rol-menú
     */
    public function procesarPeticion()
    {
        // Configurar headers para AJAX
        header('Content-Type: application/json');
        
        // Verificar autenticación usando el helper estándar
        if (!$this->requireAuthentication()) {
            return;
        }
        
        $method = $_SERVER['REQUEST_METHOD'];
        // Obtener acción desde GET, POST o JSON
        $accion = $_GET['accion'] ?? $_POST['accion'] ?? '';
        if ($accion === '' && in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE'])) {
            $input = json_decode(file_get_contents('php://input'), true);
            if (is_array($input)) {
                if (isset($input['accion'])) {
                    $accion = $input['accion'];
                }
            }
        }
        
        try {
            switch ($method) {
                case 'GET':
                    $this->handleGet($accion);
                    break;
                case 'POST':
                    $this->handlePost($accion);
                    break;
                case 'PUT':
                    $this->handlePut($accion);
                    break;
                case 'DELETE':
                    $this->handleDelete($accion);
                    break;
                default:
                    $this->sendErrorResponse(getMsg('common.methodNotAllowed', 'Método no permitido'), 405, 'METHOD_NOT_ALLOWED');
            }
        } catch (Exception $e) {
            $this->sendErrorResponse(getMsg('common.serverError', 'Error interno del servidor'), 500, 'SERVER_ERROR');
            error_log("Error en RolMenuController: " . $e->getMessage());
        }
    }
    
    /**
     * Maneja peticiones GET
     */
    private function handleGet($accion)
    {
        switch ($accion) {
            case 'roles':
                $this->getRoles();
                break;
            case 'menus':
                $this->getMenus();
                break;
            case 'list':
                $this->getAssignmentsList();
                break;
            case 'menus-by-role':
                $this->getMenusByRole();
                break;
            case 'roles-by-menu':
                $this->getRolesByMenu();
                break;
            case 'stats':
                $this->getStats();
                break;
            case 'assignment-data':
                $this->getAssignmentData();
                break;
            default:
                $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Maneja peticiones POST
     */
    private function handlePost($accion)
    {
        switch ($accion) {
            case 'list':
                $this->getAssignmentsList();
                break;
            case 'roles':
                $this->getRoles();
                break;
            case 'menus':
                $this->getMenus();
                break;
            case 'stats':
                $this->getAssignmentData();
                break;
            case 'assign':
                $this->assignMenuToRole();
                break;
            case 'update-role-menus':
                $this->updateRoleMenus();
                break;
            default:
                $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Maneja peticiones PUT
     */
    private function handlePut($accion)
    {
        switch ($accion) {
            case 'update-assignment':
                $this->updateAssignment();
                break;
            default:
                $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Maneja peticiones DELETE
     */
    private function handleDelete($accion)
    {
        switch ($accion) {
            case 'remove':
                $this->removeMenuFromRole();
                break;
            default:
                $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Obtiene todos los roles
     */
    private function getRoles()
    {
        $roles = $this->rolMenuModel->getAllRoles();
        $this->sendSuccessResponse($roles);
    }
    
    /**
     * Obtiene todos los menús
     */
    private function getMenus()
    {
        $menus = $this->rolMenuModel->getAllMenus();
        $this->sendSuccessResponse($menus);
    }
    
    /**
     * Obtiene menús asignados a un rol
     */
    private function getMenusByRole()
    {
        $rolId = $_GET['rol_id'] ?? null;
        
        if (!$rolId) {
            $this->bitacora->registrarEvento('ROL_MENU_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'ID de rol requerido'
            ]);
            $this->sendErrorResponse(getMsg('configuracion.menu_roles.errors.idRolRequerido', 'ID de rol requerido'), 400, 'REQUIRED_FIELD');
            return;
        }
        
        $menus = $this->rolMenuModel->getMenusByRole($rolId);
        $this->bitacora->registrarEvento('ROL_MENU_CONSULTAR', 'exito', [
            'tipo_recurso' => 'rol_menu',
            'id_recurso' => (int)$rolId,
            'descripcion' => 'Consulta menús por rol'
        ]);
        $this->sendSuccessResponse($menus);
    }
    
    /**
     * Obtiene roles que tienen acceso a un menú
     */
    private function getRolesByMenu()
    {
        $menuId = $_GET['menu_id'] ?? null;
        
        if (!$menuId) {
            $this->bitacora->registrarEvento('ROL_MENU_CONSULTAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'ID de menú requerido'
            ]);
            $this->sendErrorResponse(getMsg('configuracion.menu_roles.errors.idMenuRequerido', 'ID de menú requerido'), 400, 'REQUIRED_FIELD');
            return;
        }
        
        $roles = $this->rolMenuModel->getRolesByMenu($menuId);
        $this->bitacora->registrarEvento('ROL_MENU_CONSULTAR', 'exito', [
            'tipo_recurso' => 'rol_menu',
            'id_recurso' => (int)$menuId,
            'descripcion' => 'Consulta roles por menú'
        ]);
        $this->sendSuccessResponse($roles);
    }
    
    /**
     * Obtiene estadísticas del sistema
     */
    private function getStats()
    {
        $stats = $this->rolMenuModel->getAssignmentStats();
        $this->sendSuccessResponse($stats);
    }
    
    /**
     * Obtiene la lista completa de asignaciones
     */
    private function getAssignmentsList()
    {
        $assignments = $this->rolMenuModel->getAllAssignments();
        $this->sendSuccessResponse($assignments);
    }

    /**
     * Obtiene datos completos para la vista de asignaciones
     */
    private function getAssignmentData()
    {
        $data = [
            'roles' => $this->rolMenuModel->getAllRoles(),
            'menus' => $this->rolMenuModel->getAllMenus(),
            'stats' => $this->rolMenuModel->getAssignmentStats()
        ];
        
        $this->sendSuccessResponse($data);
    }
    
    /**
     * Asigna un menú a un rol
     */
    private function assignMenuToRole()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $rolId = $input['rol_id'] ?? null;
        $menuId = $input['menu_id'] ?? null;
        
        if (!$rolId || !$menuId) {
            $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'ID de rol y menú requeridos'
            ]);
            $this->sendErrorResponse('ID de rol y menú requeridos', 400, 'REQUIRED_FIELD');
            return;
        }
        
        // Validación: si el menú es submenú, verificar que el menú padre esté asignado
        $menu = $this->rolMenuModel->getMenuById($menuId);
        if ($menu && $menu['menu_padre_id']) {
            // Verificar si el menú padre está asignado al rol
            if (!$this->rolMenuModel->isMenuAssignedToRole($rolId, $menu['menu_padre_id'])) {
                $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', 'denegado', [
                    'tipo_recurso' => 'rol_menu',
                    'descripcion' => 'Submenú sin padre asignado'
                ]);
                $this->sendErrorResponse('No se puede asignar un submenú sin que el menú padre esté asignado', 400, 'INVALID_REQUEST');
                return;
            }
        }
        $usuarioRegistra = $_SESSION['user_id'];
        $result = $this->rolMenuModel->assignMenuToRole($rolId, $menuId, $usuarioRegistra);
        
        // El modelo ahora devuelve un array con información específica
        if ($result['success']) {
            $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', 'exito', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => $result['message'],
                'id_recurso' => (int)$menuId
            ]);
            $this->sendSuccessResponse(null, $result['message']);
        } else {
            // Determinar el código de estado HTTP según el tipo de error
            $httpCode = 400; // Bad Request por defecto
            if ($result['code'] === 'EXCEPTION' || $result['code'] === 'DB_ERROR') {
                $httpCode = 500; // Internal Server Error
            }
            $estado = ($httpCode === 500) ? 'error' : 'denegado';
            $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', $estado, [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => $result['message'],
                'id_recurso' => (int)$menuId
            ]);
            
            $this->sendErrorResponse(
                $result['message'],
                $httpCode,
                $httpCode === 500 ? 'SERVER_ERROR' : ($result['code'] ?? 'INVALID_REQUEST')
            );
        }
    }
    
    /**
     * Actualiza masivamente los menús de un rol
     */
    private function updateRoleMenus()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $rolId = $input['rol_id'] ?? null;
        $menuIds = $input['menu_ids'] ?? [];
        
        if (!$rolId) {
            $this->bitacora->registrarEvento('ROL_MENU_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'ID de rol requerido'
            ]);
            $this->sendErrorResponse('ID de rol requerido', 400, 'REQUIRED_FIELD');
            return;
        }
        
        $usuarioRegistra = $_SESSION['user_id'];
        $result = $this->rolMenuModel->updateRoleMenus($rolId, $menuIds, $usuarioRegistra);
        
        if ($result) {
            $this->bitacora->registrarEvento('ROL_MENU_ACTUALIZAR', 'exito', [
                'tipo_recurso' => 'rol_menu',
                'id_recurso' => (int)$rolId,
                'descripcion' => 'Menús actualizados correctamente'
            ]);
            $this->sendSuccessResponse(null, 'Menús actualizados correctamente');
        } else {
            $this->bitacora->registrarEvento('ROL_MENU_ACTUALIZAR', 'error', [
                'tipo_recurso' => 'rol_menu',
                'id_recurso' => (int)$rolId,
                'descripcion' => 'Error al actualizar menús'
            ]);
            $this->sendErrorResponse('Error al actualizar menús', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Actualiza una asignación específica
     */
    private function updateAssignment()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $rolId = $input['rol_id'] ?? null;
        $menuId = $input['menu_id'] ?? null;
        $assignmentAction = $input['assignment_action'] ?? null; // 'add' o 'remove'
        
        if (!$rolId || !$menuId || !$assignmentAction) {
            $this->bitacora->registrarEvento('ROL_MENU_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'Datos incompletos'
            ]);
            $this->sendErrorResponse('Datos incompletos', 400, 'INVALID_REQUEST');
            return;
        }
        
        $usuarioRegistra = $_SESSION['user_id'];
        
        if ($assignmentAction === 'add') {
            $result = $this->rolMenuModel->assignMenuToRole($rolId, $menuId, $usuarioRegistra);
            // El modelo ahora devuelve un array con información específica
            if ($result['success']) {
                $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', 'exito', [
                    'tipo_recurso' => 'rol_menu',
                    'id_recurso' => (int)$menuId,
                    'descripcion' => $result['message']
                ]);
                $this->sendSuccessResponse(null, $result['message']);
            } else {
                $httpCode = ($result['code'] === 'EXCEPTION' || $result['code'] === 'DB_ERROR') ? 500 : 400;
                $estado = ($httpCode === 500) ? 'error' : 'denegado';
                $this->bitacora->registrarEvento('ROL_MENU_ASIGNAR', $estado, [
                    'tipo_recurso' => 'rol_menu',
                    'id_recurso' => (int)$menuId,
                    'descripcion' => $result['message']
                ]);
                $this->sendErrorResponse(
                    $result['message'],
                    $httpCode,
                    $httpCode === 500 ? 'SERVER_ERROR' : ($result['code'] ?? 'INVALID_REQUEST')
                );
            }
        } else if ($assignmentAction === 'remove') {
            $result = $this->rolMenuModel->removeMenuFromRole($rolId, $menuId);
            if ($result) {
                $this->bitacora->registrarEvento('ROL_MENU_REMOVER', 'exito', [
                    'tipo_recurso' => 'rol_menu',
                    'id_recurso' => (int)$menuId,
                    'descripcion' => 'Menú removido correctamente'
                ]);
                $this->sendSuccessResponse(null, 'Menú removido correctamente');
            } else {
                $this->bitacora->registrarEvento('ROL_MENU_REMOVER', 'error', [
                    'tipo_recurso' => 'rol_menu',
                    'id_recurso' => (int)$menuId,
                    'descripcion' => 'Error al remover menú'
                ]);
                $this->sendErrorResponse('Error al remover menú', 500, 'SERVER_ERROR');
            }
        } else {
            $this->bitacora->registrarEvento('ROL_MENU_ACTUALIZAR', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'Acción no válida'
            ]);
            $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
            return;
        }
    }
    
    /**
     * Remueve un menú de un rol
     */
    private function removeMenuFromRole()
    {
        $input = json_decode(file_get_contents('php://input'), true);
        
        $rolId = $input['rol_id'] ?? null;
        $menuId = $input['menu_id'] ?? null;
        
        if (!$rolId || !$menuId) {
            $this->bitacora->registrarEvento('ROL_MENU_REMOVER', 'denegado', [
                'tipo_recurso' => 'rol_menu',
                'descripcion' => 'ID de rol y menú requeridos'
            ]);
            $this->sendErrorResponse('ID de rol y menú requeridos', 400, 'REQUIRED_FIELD');
            return;
        }
        
        $result = $this->rolMenuModel->removeMenuFromRole($rolId, $menuId);
        
        if ($result) {
            $this->bitacora->registrarEvento('ROL_MENU_REMOVER', 'exito', [
                'tipo_recurso' => 'rol_menu',
                'id_recurso' => (int)$menuId,
                'descripcion' => 'Menú removido correctamente'
            ]);
            $this->sendSuccessResponse(null, 'Menú removido correctamente');
        } else {
            $this->bitacora->registrarEvento('ROL_MENU_REMOVER', 'error', [
                'tipo_recurso' => 'rol_menu',
                'id_recurso' => (int)$menuId,
                'descripcion' => 'Error al remover menú'
            ]);
            $this->sendErrorResponse('Error al remover menú', 500, 'SERVER_ERROR');
        }
    }


}

// Ejecutar controlador si se accede directamente
if (basename($_SERVER['PHP_SELF']) === 'RolMenuController.php') {
    $controller = new RolMenuController();
    $controller->procesarPeticion();
}
?>