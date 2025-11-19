<?php
/**
 * Controlador de Gestión de Menús
 * Maneja las operaciones CRUD de menús del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/MenuModel.php';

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
                    $this->obtenerMenus();
                    break;
                    
                case 'guardar':
                    $this->guardarMenu();
                    break;
                    
                case 'eliminar':
                    $this->eliminarMenu();
                    break;
                    
                case 'validar_nombre':
                    $this->validarNombreMenu();
                    break;
                    
                case 'validar_orden':
                    $this->validarOrdenMenu();
                    break;
                    
                default:
                    $this->sendErrorResponse('Acción no válida');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en GestionMenusController: " . $e->getMessage());
            $this->sendErrorResponse('Error interno del servidor');
        }
    }

    /**
     * Obtiene los menús
     */
    private function obtenerMenus() 
    {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $resultado = $id > 0 ? $this->model->getMenuById($id) : $this->model->getAllMenus();
        $this->sendSuccessResponse($resultado);
    }

    /**
     * Guarda un menú (crear o actualizar)
     */
    private function guardarMenu() 
    {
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
                    case 'DUPLICATE_ORDER':
                    case 'PARENT_NOT_FOUND':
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
                    case 'DUPLICATE_ORDER':
                    case 'CIRCULAR_REFERENCE':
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
    }

    /**
     * Elimina un menú
     */
    private function eliminarMenu() 
    {
        if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
            $this->sendErrorResponse('ID de menú no proporcionado o inválido');
            return;
        }

        $result = $this->model->deleteMenu(intval($_POST['id']));
        
        if ($result['success']) {
            $this->sendSuccessResponse(null, $result['message']);
        } else {
            switch ($result['code']) {
                case 'INVALID_ID':
                case 'NOT_FOUND':
                case 'HAS_CHILDREN':
                    $this->sendErrorResponse($result['message'], 400);
                    return;
                case 'DB_ERROR':
                case 'NO_CHANGES':
                case 'EXCEPTION':
                    $this->sendErrorResponse($result['message'], 500);
                    return;
                default:
                    $this->sendErrorResponse('Error desconocido', 500);
                    return;
            }
        }
    }

    /**
     * Valida si un nombre de menú ya existe
     */
    private function validarNombreMenu() 
    {
        if (!isset($_POST['nombre_menu']) || empty(trim($_POST['nombre_menu']))) {
            $this->sendErrorResponse('Nombre de menú requerido');
            return;
        }

        $nombreMenu = trim($_POST['nombre_menu']);
        $idExcluir = isset($_POST['id']) && is_numeric($_POST['id']) ? intval($_POST['id']) : null;

        // Validar longitud mínima
        if (strlen($nombreMenu) < 2) {
            $this->sendErrorResponse('El nombre del menú debe tener al menos 2 caracteres');
            return;
        }

        // Verificar si el nombre ya existe
        $existe = $this->model->existeNombreMenu($nombreMenu, $idExcluir);
        
        if ($existe) {
            $this->sendErrorResponse('Ya existe un menú con este nombre');
        } else {
            $this->sendSuccessResponse(['disponible' => true], 'Nombre disponible');
        }
    }

    /**
     * Valida si un orden ya existe en el mismo nivel
     */
    private function validarOrdenMenu() 
    {
        if (!isset($_POST['orden']) || !is_numeric($_POST['orden'])) {
            $this->sendErrorResponse('Orden requerido');
            return;
        }

        $orden = intval($_POST['orden']);
        $menuPadreId = isset($_POST['menu_padre_id']) && $_POST['menu_padre_id'] !== '' ? intval($_POST['menu_padre_id']) : null;
        $idExcluir = isset($_POST['id']) && is_numeric($_POST['id']) ? intval($_POST['id']) : null;

        // Validar que el orden sea positivo
        if ($orden <= 0) {
            $this->sendErrorResponse('El orden debe ser un número positivo');
            return;
        }

        // Verificar si el orden ya existe en el mismo nivel
        $existe = $this->model->validarOrdenUnico($orden, $menuPadreId, $idExcluir);
        
        if ($existe) {
            $this->sendSuccessResponse(['disponible' => true], 'Orden disponible');
        } else {
            $tipoMenu = $menuPadreId ? 'submenú' : 'menú principal';
            $this->sendErrorResponse("Ya existe un {$tipoMenu} con este orden");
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
