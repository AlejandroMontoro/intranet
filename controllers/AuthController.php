<?php
session_start();
require_once '../config/config.php'; // Conexión a la base de datos
require_once '../models/AuthModel.php'; // Aquí va la lógica de validación del usuario

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $password = $_POST['password'] ?? '';
    $isAjax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';

    $auth = new AuthModel(); // Instancia de modelo
    $usuarioValido = $auth->validarUsuario($usuario, $password);

    if ($usuarioValido) {
        // Guardar datos en sesión
        $_SESSION['user_id'] = $usuarioValido['id']; // Cambiado a user_id para consistencia con config.php
        $_SESSION['usuario'] = $usuario;
        $_SESSION['last_activity'] = time(); // Para control de tiempo de sesión
        
        if ($isAjax) {
            // Respuesta JSON para peticiones AJAX
            header('Content-Type: application/json');
            echo json_encode([
                'success' => true,
                'message' => 'Inicio de sesión exitoso',
                'redirect' => '../../includes/menu.php'
            ]);
            exit();
        } else {
            // Redirección tradicional para peticiones normales
            header("Location: ../includes/menu.php");
            exit();
        }
    } else {
        if ($isAjax) {
            // Respuesta JSON para peticiones AJAX
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'message' => 'Usuario o contraseña incorrectos',
                'error_code' => 1
            ]);
            exit();
        } else {
            // Redirección tradicional para peticiones normales
            header("Location: ../views/auth/login.php?error=1");
            exit();
        }
    }
}
