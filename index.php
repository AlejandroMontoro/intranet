<?php
session_start();

// Aquí podrías validar si la sesión está activa
if (isset($_SESSION['usuario'])) {
    // Usuario autenticado, redirige al dashboard
    header("Location: includes/menu.php");
    exit();
} else {
    // Usuario no autenticado, redirige al login
    header("Location: views/auth/login.php");
    exit();
}
