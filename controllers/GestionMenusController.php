<?php
require_once '../config/config.php';
require_once '../models/MenuModel.php';

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(array('success' => false, 'message' => 'Método no permitido'));
    exit;
}

$accion = isset($_POST['accion']) ? $_POST['accion'] : '';
$model = new MenuModel();

switch ($accion) {
    case 'obtener':
        $id = isset($_POST['id']) ? intval($_POST['id']) : 0;
        $resultado = $id > 0 ? $model->getMenuById($id) : $model->getAllMenus();
        echo json_encode(array('success' => true, 'data' => $resultado));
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

        try {
            if (empty($_POST['id'])) {
                $id = $model->insertMenu($data);
                echo json_encode(array('success' => true, 'id' => $id, 'message' => 'Menú agregado correctamente'));
            } else {
                $model->updateMenu(intval($_POST['id']), $data);
                echo json_encode(array('success' => true, 'message' => 'Menú actualizado correctamente'));
            }
        } catch (Exception $e) {
            echo json_encode(array('success' => false, 'message' => $e->getMessage()));
        }
        break;

    case 'eliminar':
        if (!isset($_POST['id']) || !is_numeric($_POST['id'])) {
            echo json_encode(array('success' => false, 'message' => 'ID no proporcionado o inválido'));
            break;
        }

        try {
            $model->deleteMenu(intval($_POST['id']));
            echo json_encode(array('success' => true, 'message' => 'Menú eliminado correctamente'));
        } catch (Exception $e) {
            echo json_encode(array('success' => false, 'message' => $e->getMessage()));
        }
        break;

    default:
        echo json_encode(array('success' => false, 'message' => 'Acción no válida'));
        break;
}
