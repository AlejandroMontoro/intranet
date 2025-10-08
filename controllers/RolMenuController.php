<?php
/**
 * Controlador para gestión de asignaciones de menús a roles
 * Maneja las operaciones CRUD y respuestas AJAX
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/RolMenuModel.php';

class RolMenuController extends BaseController
{
    private $model;
    
    public function __construct()
    {
        $this->model = new RolMenuModel();
    }
    
    /**
     * Procesa las peticiones de rol-menú
     */
    public function procesarPeticion()
    {
        // Configurar headers para AJAX
        header('Content-Type: application/json');
        
        // Verificar autenticación
        if (!isset($_SESSION['user_id'])) {
            $this->sendErrorResponse('No autorizado', 401);
            return;
        }
        
        $method = $_SERVER['REQUEST_METHOD'];
        // Obtener acción desde GET, POST o JSON
        $accion = $_GET['accion'] ?? $_POST['accion'] ?? '';
        if ($accion === '' && in_array($_SERVER['REQUEST_METHOD'], ['POST', 'PUT', 'DELETE'])) {
            $input = json_decode(file_get_contents('php://input'), true);
            if (is_array($input) && isset($input['accion'])) {
                $accion = $input['accion'];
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
                    $this->sendErrorResponse('Método no permitido', 405);
            }
        } catch (Exception $e) {
            $this->sendErrorResponse('Error interno del servidor', 500);
            error_log("Error en RolMenuController: " . $e->getMessage());
        }
    }
    
    /**
     * Maneja peticiones GET
     */
    private function handleGet($action)
    {
        switch ($action) {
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
                $this->sendErrorResponse('Acción no válida');
        }
    }
    
    /**
     * Maneja peticiones POST
     */
    private function handlePost($action)
    {
        switch ($action) {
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
                $this->sendErrorResponse('Acción no válida');
        }
    }
    
    /**
     * Maneja peticiones PUT
     */
    private function handlePut($action)
    {
        switch ($action) {
            case 'update-assignment':
                $this->updateAssignment();
                break;
            default:
                $this->sendErrorResponse('Acción no válida');
        }
    }
    
    /**
     * Maneja peticiones DELETE
     */
    private function handleDelete($action)
    {
        switch ($action) {
            case 'remove':
                $this->removeMenuFromRole();
                break;
            default:
                $this->sendErrorResponse('Acción no válida');
        }
    }
    
    /**
     * Obtiene todos los roles
     */
    private function getRoles()
    {
        $roles = $this->model->getAllRoles();
        $this->sendSuccessResponse($roles);
    }
    
    /**
     * Obtiene todos los menús
     */
    private function getMenus()
    {
        $menus = $this->model->getAllMenus();
        $this->sendSuccessResponse($menus);
    }
    
    /**
     * Obtiene menús asignados a un rol
     */
    private function getMenusByRole()
    {
        $rolId = $_GET['rol_id'] ?? null;
        
        if (!$rolId) {
            $this->sendErrorResponse('ID de rol requerido');
            return;
        }
        
        $menus = $this->model->getMenusByRole($rolId);
        $this->sendSuccessResponse($menus);
    }
    
    /**
     * Obtiene roles que tienen acceso a un menú
     */
    private function getRolesByMenu()
    {
        $menuId = $_GET['menu_id'] ?? null;
        
        if (!$menuId) {
            $this->sendErrorResponse('ID de menú requerido');
            return;
        }
        
        $roles = $this->model->getRolesByMenu($menuId);
        $this->sendSuccessResponse($roles);
    }
    
    /**
     * Obtiene estadísticas del sistema
     */
    private function getStats()
    {
        $stats = $this->model->getAssignmentStats();
        $this->sendSuccessResponse($stats);
    }
    
    /**
     * Obtiene la lista completa de asignaciones
     */
    private function getAssignmentsList()
    {
        $assignments = $this->model->getAllAssignments();
        $this->sendSuccessResponse($assignments);
    }

    /**
     * Obtiene datos completos para la vista de asignaciones
     */
    private function getAssignmentData()
    {
        $data = [
            'roles' => $this->model->getAllRoles(),
            'menus' => $this->model->getAllMenus(),
            'stats' => $this->model->getAssignmentStats()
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
            $this->sendErrorResponse('ID de rol y menú requeridos');
            return;
        }
        
        // Validación: si el menú es submenú, verificar que el menú padre esté asignado
        $menu = $this->model->getMenuById($menuId);
        if ($menu && $menu['menu_padre_id']) {
            // Verificar si el menú padre está asignado al rol
            if (!$this->model->isMenuAssignedToRole($rolId, $menu['menu_padre_id'])) {
                $this->sendErrorResponse('No se puede asignar un submenú sin que el menú padre esté asignado');
                return;
            }
        }
        $usuarioRegistra = $_SESSION['user_id'];
        $result = $this->model->assignMenuToRole($rolId, $menuId, $usuarioRegistra);
        
        // El modelo ahora devuelve un array con información específica
        if ($result['success']) {
            $this->sendSuccessResponse(null, $result['message']);
        } else {
            // Determinar el código de estado HTTP según el tipo de error
            $httpCode = 400; // Bad Request por defecto
            if ($result['code'] === 'EXCEPTION' || $result['code'] === 'DB_ERROR') {
                $httpCode = 500; // Internal Server Error
            }
            
            $this->sendErrorResponse($result['message'], $httpCode);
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
            $this->sendErrorResponse('ID de rol requerido');
            return;
        }
        
        $usuarioRegistra = $_SESSION['user_id'];
        $result = $this->model->updateRoleMenus($rolId, $menuIds, $usuarioRegistra);
        
        if ($result) {
            $this->sendSuccessResponse(null, 'Menús actualizados correctamente');
        } else {
            $this->sendErrorResponse('Error al actualizar menús');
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
        $action = $input['assignment_action'] ?? null; // 'add' o 'remove'
        
        if (!$rolId || !$menuId || !$action) {
            $this->sendErrorResponse('Datos incompletos');
            return;
        }
        
        $usuarioRegistra = $_SESSION['user_id'];
        
        if ($action === 'add') {
            $result = $this->model->assignMenuToRole($rolId, $menuId, $usuarioRegistra);
            // El modelo ahora devuelve un array con información específica
            if ($result['success']) {
                $this->sendSuccessResponse(null, $result['message']);
            } else {
                $httpCode = ($result['code'] === 'EXCEPTION' || $result['code'] === 'DB_ERROR') ? 500 : 400;
                $this->sendErrorResponse($result['message'], $httpCode);
            }
        } else if ($action === 'remove') {
            $result = $this->model->removeMenuFromRole($rolId, $menuId);
            if ($result) {
                $this->sendSuccessResponse(null, 'Menú removido correctamente');
            } else {
                $this->sendErrorResponse('Error al remover menú');
            }
        } else {
            $this->sendErrorResponse('Acción no válida');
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
            $this->sendErrorResponse('ID de rol y menú requeridos');
            return;
        }
        
        $result = $this->model->removeMenuFromRole($rolId, $menuId);
        
        if ($result) {
            $this->sendSuccessResponse(null, 'Menú removido correctamente');
        } else {
            $this->sendErrorResponse('Error al remover menú');
        }
    }


}

// Ejecutar controlador si se accede directamente
if (basename($_SERVER['PHP_SELF']) === 'RolMenuController.php') {
    $controller = new RolMenuController();
    $controller->procesarPeticion();
}
?>