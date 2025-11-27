<?php
/**
 * Controlador de Gestión de Menús
 * Maneja las operaciones CRUD de menús del sistema
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/messages.php';
require_once __DIR__ . '/../models/MenuModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

/**
 * Clase para manejar la gestión de menús
 */
class GestionMenusController extends BaseController 
{
    private $menuModel;
    private $bitacora;
    
    public function __construct() 
    {
        $this->menuModel = new MenuModel();
        $this->bitacora = new BitacoraServicio();
    }
    
    /**
     * Procesa las peticiones de gestión de menús
     */
    public function procesarPeticion() 
    {
        // Verificar que el usuario esté autenticado
        if (!isset($_SESSION['user_id'])) {
            $this->sendErrorResponse(getMsg('common.notAuthorized', 'No autorizado'), 401, 'NOT_AUTHORIZED');
            return;
        }
        
        // Verificar que sea una petición POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            // Auditoría: método no permitido
            $this->bitacora->registrarEvento('MENU_PETICION', 'denegado', [
                'tipo_recurso' => 'menu',
                'descripcion' => getMsg('common.methodNotAllowed', 'Método no permitido')
            ]);
            $this->sendErrorResponse(getMsg('common.methodNotAllowed', 'Método no permitido'), 405, 'METHOD_NOT_ALLOWED');
            return;
        }
        
        $accion = isset($_POST['accion']) ? $_POST['accion'] : '';
        
        if (empty($accion)) {
            // Auditoría: acción no especificada
            $this->bitacora->registrarEvento('MENU_PETICION', 'denegado', [
                'tipo_recurso' => 'menu',
                'descripcion' => getMsg('common.invalidRequest', 'Acción no especificada')
            ]);
            $this->sendErrorResponse(getMsg('common.invalidRequest', 'Acción no especificada'), 400, 'INVALID_REQUEST');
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
                
                case 'sugerir_orden':
                    $this->sugerirOrden();
                    break;
                    
                    default:
                    // Auditoría: acción inválida
                    $this->bitacora->registrarEvento('MENU_PETICION', 'denegado', [
                        'tipo_recurso' => 'menu',
                        'descripcion' => getMsg('common.invalidAction', 'Acción no válida')
                    ]);
                    $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log("Error en GestionMenusController: " . $e->getMessage());
            // Auditoría: error procesando petición
            $this->bitacora->registrarEvento('MENU_PETICION', 'error', [
                'tipo_recurso' => 'menu',
                'descripcion' => getMsg('common.serverError', 'Excepción procesando petición')
            ]);
            $this->sendErrorResponse(getMsg('common.serverError', 'Error interno del servidor'), 500, 'SERVER_ERROR');
        }
    }

    /**
     * Obtiene los menús
     */
    private function obtenerMenus() 
    {
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        try {
            $resultado = $id > 0 ? $this->menuModel->getMenuById($id) : $this->menuModel->getAllMenus();

            // Auditoría de consulta de menús
            if ($id > 0) {
                $this->bitacora->registrarEvento('MENU_CONSULTAR', 'exito', [
                    'tipo_recurso' => 'menu',
                    'id_recurso' => $id,
                    'descripcion' => 'Consulta de menú por ID'
                ]);
            } else {
                $this->bitacora->registrarEvento('MENU_CONSULTAR', 'exito', [
                    'tipo_recurso' => 'menu',
                    'descripcion' => 'Listado de menús',
                    'cantidad' => is_array($resultado) ? count($resultado) : null
                ]);
            }

            $this->sendSuccessResponse($resultado);
        } catch (Exception $e) {
            // Auditoría de error en consulta
            $this->bitacora->registrarEvento('MENU_CONSULTAR', 'error', [
                'tipo_recurso' => 'menu',
                'id_recurso' => $id > 0 ? $id : null,
                'descripcion' => 'Error al consultar menús'
            ]);
            $this->sendErrorResponse('Error al obtener menús', 500, 'SERVER_ERROR');
        }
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
            $result = $this->menuModel->insertMenu($data);
            
            // Establecer código de estado HTTP apropiado
            if (!$result['success']) {
                switch ($result['code']) {
                    case 'ALREADY_EXISTS':
                    case 'REQUIRED_FIELD':
                    case 'INVALID_ORDER':
                    case 'DUPLICATE_ORDER':
                    case 'PARENT_NOT_FOUND':
                        $this->bitacora->registrarEvento('MENU_CREAR', 'denegado', [
                            'tipo_recurso' => 'menu',
                            'descripcion' => $result['message']
                        ]);
                        $this->sendErrorResponse($result['message'], 400, $result['code']);
                        return;
                    case 'DB_ERROR':
                    case 'EXCEPTION':
                        $this->bitacora->registrarEvento('MENU_CREAR', 'error', [
                            'tipo_recurso' => 'menu',
                            'descripcion' => $result['message']
                        ]);
                        $this->sendErrorResponse($result['message'], 500, $result['code']);
                        return;
                }
            }
            
            $this->bitacora->registrarEvento('MENU_CREAR', 'exito', [
                'tipo_recurso' => 'menu',
                'id_recurso' => $result['id'] ?? null,
                'descripcion' => 'Menú creado exitosamente'
            ]);
            $this->sendSuccessResponse(['id' => $result['id']], $result['message']);
        } else {
            // Actualizar menú existente
            $result = $this->menuModel->updateMenu(intval($_POST['id']), $data);
            
            // Establecer código de estado HTTP apropiado
            if (!$result['success']) {
                switch ($result['code']) {
                    case 'DUPLICATE_CONFIRMATION_REQUIRED':
                        // Caso especial: requiere confirmación de duplicado
                        $this->bitacora->registrarEvento('MENU_ACTUALIZAR', 'denegado', [
                            'tipo_recurso' => 'menu',
                            'id_recurso' => intval($_POST['id']),
                            'descripcion' => $result['message']
                        ]);
                        $this->sendConfirmationResponse($result['message'], $result);
                        return;
                    case 'INVALID_ID':
                    case 'REQUIRED_FIELD':
                    case 'NOT_FOUND':
                    case 'ALREADY_EXISTS':
                    case 'DUPLICATE_ORDER':
                    case 'CIRCULAR_REFERENCE':
                        $this->bitacora->registrarEvento('MENU_ACTUALIZAR', 'denegado', [
                            'tipo_recurso' => 'menu',
                            'id_recurso' => intval($_POST['id']),
                            'descripcion' => $result['message']
                        ]);
                        $this->sendErrorResponse($result['message'], 400, $result['code']);
                        return;
                    case 'DB_ERROR':
                    case 'EXCEPTION':
                        $this->bitacora->registrarEvento('MENU_ACTUALIZAR', 'error', [
                            'tipo_recurso' => 'menu',
                            'id_recurso' => intval($_POST['id']),
                            'descripcion' => $result['message']
                        ]);
                        $this->sendErrorResponse($result['message'], 500, $result['code']);
                        return;
                }
            }
            
            $this->bitacora->registrarEvento('MENU_ACTUALIZAR', 'exito', [
                'tipo_recurso' => 'menu',
                'id_recurso' => intval($_POST['id']),
                'descripcion' => $result['message'] ?? 'Menú actualizado exitosamente'
            ]);
            $this->sendSuccessResponse(null, $result['message']);
        }
    }

    /**
     * Elimina un menú
     */
    private function eliminarMenu() 
    {
        if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
            $this->bitacora->registrarEvento('MENU_ELIMINAR', 'denegado', [
                'tipo_recurso' => 'menu',
                'descripcion' => 'ID de menú no proporcionado o inválido'
            ]);
            $this->sendErrorResponse('ID de menú no proporcionado o inválido', 400, 'INVALID_ID');
            return;
        }

        $idMenu = intval($_POST['id']);
        $result = $this->menuModel->deleteMenu($idMenu);
        
        if ($result['success']) {
            $this->bitacora->registrarEvento('MENU_ELIMINAR', 'exito', [
                'tipo_recurso' => 'menu',
                'id_recurso' => $idMenu,
                'descripcion' => $result['message'] ?? 'Menú eliminado exitosamente'
            ]);
            $this->sendSuccessResponse(null, $result['message']);
        } else {
            switch ($result['code']) {
                case 'INVALID_ID':
                case 'NOT_FOUND':
                case 'HAS_CHILDREN':
                    $this->bitacora->registrarEvento('MENU_ELIMINAR', 'denegado', [
                        'tipo_recurso' => 'menu',
                        'id_recurso' => $idMenu,
                        'descripcion' => $result['message']
                    ]);
                    $this->sendErrorResponse($result['message'], 400, $result['code']);
                    return;
                case 'DB_ERROR':
                case 'NO_CHANGES':
                case 'EXCEPTION':
                    $this->bitacora->registrarEvento('MENU_ELIMINAR', 'error', [
                        'tipo_recurso' => 'menu',
                        'id_recurso' => $idMenu,
                        'descripcion' => $result['message']
                    ]);
                    $this->sendErrorResponse($result['message'], 500, $result['code']);
                    return;
                default:
                    $this->bitacora->registrarEvento('MENU_ELIMINAR', 'error', [
                        'tipo_recurso' => 'menu',
                        'id_recurso' => $idMenu,
                        'descripcion' => 'Error desconocido'
                    ]);
                    $this->sendErrorResponse('Error desconocido', 500, 'UNKNOWN_ERROR');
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
            $this->sendErrorResponse('Nombre de menú requerido', 400, 'REQUIRED_FIELD');
            return;
        }

        $nombreMenu = trim($_POST['nombre_menu']);
        $idExcluir = isset($_POST['id']) && is_numeric($_POST['id']) ? intval($_POST['id']) : null;

        // Validar longitud mínima
        if (strlen($nombreMenu) < 2) {
            $this->sendErrorResponse('El nombre del menú debe tener al menos 2 caracteres', 400, 'NAME_TOO_SHORT');
            return;
        }

        // Verificar si el nombre ya existe
        $existe = $this->menuModel->existeNombreMenu($nombreMenu, $idExcluir);
        
        if ($existe) {
            $this->sendErrorResponse('Ya existe un menú con este nombre', 409, 'ALREADY_EXISTS');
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
            $this->sendErrorResponse('Orden requerido', 400, 'REQUIRED_FIELD');
            return;
        }

        $orden = intval($_POST['orden']);
        $menuPadreId = isset($_POST['menu_padre_id']) && $_POST['menu_padre_id'] !== '' ? intval($_POST['menu_padre_id']) : null;
        $idExcluir = isset($_POST['id']) && is_numeric($_POST['id']) ? intval($_POST['id']) : null;

        // Validar que el orden sea positivo
        if ($orden <= 0) {
            $this->sendErrorResponse('El orden debe ser un número positivo', 400, 'ORDER_POSITIVE');
            return;
        }

        // Verificar si el orden ya existe en el mismo nivel
        $existe = $this->menuModel->validarOrdenUnico($orden, $menuPadreId, $idExcluir);
        
        if ($existe) {
            $this->sendSuccessResponse(['disponible' => true], 'Orden disponible');
        } else {
            $tipoMenu = $menuPadreId ? 'submenú' : 'menú principal';
            $this->sendErrorResponse("Ya existe un {$tipoMenu} con este orden", 409, 'DUPLICATE_ORDER');
        }
    }

    /**
     * Sugiere el siguiente número de orden según el nivel
     * - Si no se envía `menu_padre_id`, calcula para menús principales
     * - Si se envía `menu_padre_id`, calcula para submenús de ese padre
     */
    private function sugerirOrden()
    {
        // Sólo POST
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return;
        }

        $menuPadreId = isset($_POST['menu_padre_id']) && $_POST['menu_padre_id'] !== ''
            ? intval($_POST['menu_padre_id'])
            : null;

        try {
            $next = $this->menuModel->getNextOrder($menuPadreId);
            $this->sendSuccessResponse(['next_order' => $next], 'Sugerencia de orden calculada');
        } catch (Exception $e) {
            error_log("Error en sugerirOrden: " . $e->getMessage());
            $this->sendErrorResponse('Error al calcular la sugerencia de orden', 500, 'SERVER_ERROR');
        }
    }

    /**
     * Envía respuesta de confirmación para duplicados
     */
    private function sendConfirmationResponse($message, $data = null) 
    {
        header('Content-Type: application/json; charset=utf-8');
        
        $response = [
            'success' => false,
            'message' => $message,
            'data' => $data !== null ? $data : null,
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
