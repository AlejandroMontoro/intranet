<?php
/**
 * Controlador de Gestión de Menús
 * Maneja las operaciones CRUD de menús del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once '../config/config.php';
require_once '../models/MenuModel.php';

/**
 * Clase para manejar la gestión de menús
 */
class GestionMenusController extends BaseController 
{
    private $model;
    
    public function __construct() 
    {
        $this->model = new MenuModel();
    }
    
    /**
     * Procesa las peticiones de gestión de menús
     */
    public function procesarPeticion() 
    {
        // Verificar que el usuario esté autenticado
        if (!isset($_SESSION['user_id'])) {
            $this->sendErrorResponse('No autorizado', 401);
            return;
        }
        
        // Verificar que sea una petición POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendErrorResponse('Método no permitido', 405);
            return;
        }
        
        $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
        
        if (empty($accion)) {
            $this->sendErrorResponse('Acción no especificada');
            return;
        }
        
        try {
            switch ($accion) {
                case 'obtener':
                    $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
                    $resultado = $id > 0 ? $this->model->getMenuById($id) : $this->model->getAllMenus();
                    $this->sendSuccessResponse($resultado);
                    break;

                case 'guardar':
                    $data = array(
            'nombre_menu'   => trim($_POST['nombre_menu']),
            'icono'         => isset($_POST['icono']) ? trim($_POST['icono']) : '',
            'orden'         => intval($_POST['orden']),
            'menu_padre_id' => isset($_POST['menu_padre_id']) && $_POST['menu_padre_id'] !== '' ? intval($_POST['menu_padre_id']) : null,
            'es_submenu'    => isset($_POST['es_submenu']) && $_POST['es_submenu'] == '1' ? 1 : 0,
            'data_url'      => isset($_POST['data_url']) ? trim($_POST['data_url']) : null
        );
        
                    // Si es edición y se confirma el duplicado, agregar flag
                    if (!empty($_POST['id']) && isset($_POST['confirmar_duplicado']) && $_POST['confirmar_duplicado'] === 'true') {
                        $data['confirmar_duplicado'] = true;
                    }

                    if (empty($_POST['id'])) {
                        // Crear nuevo menú
                        $result = $this->model->insertMenu($data);
                        
                        // Establecer código de estado HTTP apropiado
                        if (!$result['success']) {
                            switch ($result['code']) {
                                case 'ALREADY_EXISTS':
                                case 'REQUIRED_FIELD':
                                case 'INVALID_ORDER':
                                    $this->sendErrorResponse($result['message'], 400);
                                    return;
                                case 'DB_ERROR':
                                case 'EXCEPTION':
                                    $this->sendErrorResponse($result['message'], 500);
                                    return;
                            }
                        }
                        
                        $this->sendSuccessResponse(['id' => $result['id']], $result['message']);
                    } else {
                        // Actualizar menú existente
                        $result = $this->model->updateMenu(intval($_POST['id']), $data);
                        
                        // Establecer código de estado HTTP apropiado
                        if (!$result['success']) {
                            switch ($result['code']) {
                                case 'DUPLICATE_CONFIRMATION_REQUIRED':
                                    // Caso especial: requiere confirmación de duplicado
                                    $this->sendConfirmationResponse($result['message'], $result);
                                    return;
                                case 'INVALID_ID':
                                case 'REQUIRED_FIELD':
                                case 'NOT_FOUND':
                                case 'ALREADY_EXISTS':
                                    $this->sendErrorResponse($result['message'], 400);
                                    return;
                                case 'DB_ERROR':
                                case 'EXCEPTION':
                                    $this->sendErrorResponse($result['message'], 500);
                                    return;
                            }
                        }
                        
                        $this->sendSuccessResponse(null, $result['message']);
                    }
                    break;

                case 'eliminar':
                    if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
                        $this->sendErrorResponse('ID de menú no proporcionado o inválido');
                        return;
                    }

                    try {
                        $this->model->deleteMenu(intval($_POST['id']));
                        $this->sendSuccessResponse(null, 'Menú eliminado correctamente');
                    } catch (Exception $e) {
                        $this->sendErrorResponse($e->getMessage(), 500);
                    }
                    break;

                default:
                    $this->sendErrorResponse('Acción no válida');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en GestionMenusController: " . $e->getMessage());
            $this->sendErrorResponse('Error interno del servidor', 500);
        }
    }



/**
 * Envía respuesta de confirmación para duplicados
 */
private function sendConfirmationResponse($message, $data = null) 
{
    header('Content-Type: application/json');
    
    $response = [
        'success' => false,
        'message' => $message,
        'requires_confirmation' => true,
        'error_code' => 409 // Conflict
    ];
    
    if ($data !== null && isset($data['code'])) {
        $response['code'] = $data['code'];
    }
    
    echo json_encode($response);
    exit();
}


}

// Procesar la petición
$controller = new GestionMenusController();
$controller->procesarPeticion();
