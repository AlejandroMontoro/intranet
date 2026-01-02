<?php
require_once 'config/config.php';
require_once 'models/DocumentosPresentacionModel.php';

$model = new DocumentosPresentacionModel();
$list = $model->listar();
echo "--- PRESENTATION TYPES ---\n";
foreach ($list as $item) {
    echo "ID: " . $item['id_presentacion'] . " | Name: " . $item['nombre'] . "\n";
}
echo "--------------------------\n";
