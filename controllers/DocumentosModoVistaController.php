<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/DocumentosModoVistaModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class DocumentosModoVistaController extends BaseController
{
    private $model;
    private $bitacora;

    public function __construct()
    {
        parent::__construct();
        $this->model = new DocumentosModoVistaModel($this->conn);
        $this->bitacora = new BitacoraServicio();
    }

    public function procesarPeticion()
    {
        if (!$this->requireAuthentication()) { return; }
        $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
        try {
            switch ($accion) {
                case 'listar':
                    $this->listar();
                    break;
                case 'obtener':
                    $this->obtener();
                    break;
                case 'crear':
                    $this->crear();
                    break;
                case 'actualizar':
                    $this->actualizar();
                    break;
                case 'eliminar':
                    $this->eliminar();
                    break;
                case 'cambiar_estado':
                    $this->cambiar_estado();
                    break;
                default:
                    $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log('Error en DocumentosModoVistaController: ' . $e->getMessage());
            $this->sendErrorResponse($e->getMessage(), 500, 'SERVER_ERROR');
        }
    }

    private function listar()
    {
        $data = $this->model->listar();
        $this->sendSuccessResponse($data);
    }

    private function obtener()
    {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { $this->sendErrorResponse('ID requerido', 400, 'REQUIRED_FIELD'); return; }
        $row = $this->model->obtener($id);
        if (!$row) { $this->sendErrorResponse('No encontrado', 404, 'NOT_FOUND'); return; }
        $this->sendSuccessResponse($row);
    }

    private function crear()
    {
        $nombre = trim($_POST['nombre'] ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;
        if ($nombre === '') { $this->sendErrorResponse('Nombre requerido', 400, 'REQUIRED_FIELD'); return; }
        $id = $this->model->crear($nombre, $activo);
        $this->sendSuccessResponse(['id'=>$id], 'Modo de vista creado');
    }

    private function actualizar()
    {
        $id = intval($_POST['id'] ?? 0);
        $nombre = trim($_POST['nombre'] ?? '');
        $activo = isset($_POST['activo']) ? 1 : 0;
        if ($id <= 0 || $nombre === '') { $this->sendErrorResponse('Datos inválidos', 400, 'INVALID_DATA'); return; }
        $this->model->actualizar($id, $nombre, $activo);
        $this->sendSuccessResponse(null, 'Modo de vista actualizado');
    }

    private function eliminar()
    {
        $id = intval($_POST['id'] ?? 0);
        if ($id <= 0) { $this->sendErrorResponse('ID requerido', 400, 'REQUIRED_FIELD'); return; }
        $this->model->eliminar($id);
        $this->sendSuccessResponse(null, 'Modo de vista eliminado');
    }

    private function cambiar_estado()
    {
        $id = intval($_POST['id'] ?? 0);
        $activo = intval($_POST['activo'] ?? -1);
        if ($id <= 0 || ($activo !== 0 && $activo !== 1)) { $this->sendErrorResponse('Datos inválidos', 400, 'INVALID_DATA'); return; }
        $this->model->cambiarEstado($id, $activo);
        $this->sendSuccessResponse(null, 'Estado actualizado');
    }
}

$controller = new DocumentosModoVistaController();
$controller->procesarPeticion();

