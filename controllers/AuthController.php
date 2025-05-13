<?php
session_start();
require_once '../config/config.php'; // Conexión a la base de datos
require_once '../models/AuthModel.php'; // Aquí va la lógica de validación del usuario

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usuario = $_POST['usuario'] ?? '';
    $password = $_POST['password'] ?? '';

    $auth = new AuthModel(); // Instancia de modelo
    $usuarioValido = $auth->validarUsuario($usuario, $password);

    if ($usuarioValido) {
        // Guardar datos en sesión
        $_SESSION['user_id'] = $usuarioValido['id']; // Cambiado a user_id para consistencia con config.php
        $_SESSION['usuario'] = $usuario;
        $_SESSION['last_activity'] = time(); // Para control de tiempo de sesión
        
        // Redireccionar al dashboard principal en lugar de empresas/dashboard.php
        header("Location: ../includes/menu.php");
        exit();
    } else {
        // Redirecciona con error
        header("Location: ../views/auth/login.php?error=1");
        exit();
    }
}
