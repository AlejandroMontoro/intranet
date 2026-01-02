<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../controllers/DocumentosController.php';

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$_SESSION['user_data'] = [ 'rol_id' => 1, 'nombre_rol' => 'Administrador' ];
$_SESSION['user_id'] = 1;

$usuarioId = isset($argv[1]) ? intval($argv[1]) : (isset($_GET['usuario_id']) ? intval($_GET['usuario_id']) : 30388);
$rolIdOverride = isset($argv[2]) ? intval($argv[2]) : (isset($_GET['rol_id']) ? intval($_GET['rol_id']) : 0);
$_SERVER['REQUEST_METHOD'] = 'POST';
$_POST['accion'] = 'diagnostico_usuario_docs';
$_POST['usuario_id'] = $usuarioId;
if ($rolIdOverride > 0) { $_POST['rol_id'] = $rolIdOverride; }

$ctrl = new DocumentosController();
$ctrl->procesarPeticion();
