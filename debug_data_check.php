<?php
require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/models/DocumentosCarpetaModel.php';

header('Content-Type: application/json');
$model = new DocumentosCarpetaModel();
$data = $model->listar();
echo json_encode(['success' => true, 'data' => $data]);
