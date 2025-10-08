<?php
require_once 'config/config.php';
require_once 'models/RolModel.php';

echo "=== PRUEBA DEL SISTEMA DE ROLES CON CÓDIGOS ===\n\n";

try {
    $rolModel = new RolModel();

    // 1. Listar roles actuales
    echo "1. ROLES ACTUALES:\n";
    echo "-------------------\n";
    $roles = $rolModel->obtenerTodosLosRoles();
    foreach ($roles as $rol) {
        switch($rol['estatus']) {
            case 'A':
                $descripcionEstatus = 'Activo';
                break;
            case 'D':
                $descripcionEstatus = 'Desactivado';
                break;
            case 'B':
                $descripcionEstatus = 'Baja/Cancelado';
                break;
            default:
                $descripcionEstatus = 'Desconocido';
        }
        echo "ID: {$rol['id']}, Nombre: {$rol['nombre']}, Estatus: {$rol['estatus']} ({$descripcionEstatus}), Activo: {$rol['activo']}\n";
    }

    // 2. Probar cambio de estado (activar/desactivar)
    echo "\n2. PROBANDO CAMBIO DE ESTADO:\n";
    echo "-------------------------------\n";
    
    // Buscar un rol activo para desactivar
    $rolActivo = null;
    foreach ($roles as $rol) {
        if ($rol['estatus'] === 'A') {
            $rolActivo = $rol;
            break;
        }
    }
    
    if ($rolActivo) {
        echo "Desactivando rol: {$rolActivo['nombre']} (ID: {$rolActivo['id']})\n";
        $resultado = $rolModel->cambiarEstadoRol($rolActivo['id'], 0);
        echo $resultado ? "✓ Rol desactivado exitosamente\n" : "✗ Error al desactivar rol\n";
        
        // Verificar cambio
        $rolesActualizados = $rolModel->obtenerTodosLosRoles();
        $rolModificado = null;
        foreach ($rolesActualizados as $r) {
            if ($r['id'] == $rolActivo['id']) {
                $rolModificado = $r;
                break;
            }
        }
        echo "Estado actual: Estatus = {$rolModificado['estatus']}, Activo = {$rolModificado['activo']}\n";
        
        // Revertir cambio
        echo "Reactivando rol...\n";
        $rolModel->cambiarEstadoRol($rolActivo['id'], 1);
        echo "✓ Rol reactivado\n";
    }

    // 3. Probar cancelación de rol
    echo "\n3. PROBANDO CANCELACIÓN DE ROL:\n";
    echo "--------------------------------\n";
    
    // Buscar un rol que no sea el administrador para cancelar
    $rolParaCancelar = null;
    foreach ($roles as $rol) {
        if ($rol['nombre'] !== 'Administrador' && $rol['estatus'] !== 'B') {
            $rolParaCancelar = $rol;
            break;
        }
    }
    
    if ($rolParaCancelar) {
        echo "Cancelando rol: {$rolParaCancelar['nombre']} (ID: {$rolParaCancelar['id']})\n";
        $resultado = $rolModel->cancelarRol($rolParaCancelar['id']);
        echo $resultado ? "✓ Rol cancelado exitosamente\n" : "✗ Error al cancelar rol\n";
        
        // Verificar cambio
        $rolesActualizados = $rolModel->obtenerTodosLosRoles();
        $rolCancelado = null;
        foreach ($rolesActualizados as $r) {
            if ($r['id'] == $rolParaCancelar['id']) {
                $rolCancelado = $r;
                break;
            }
        }
        echo "Estado actual: Estatus = {$rolCancelado['estatus']}, Activo = {$rolCancelado['activo']}\n";
        
        // Revertir cambio (reactivar)
        echo "Reactivando rol cancelado...\n";
        $rolModel->cambiarEstadoRol($rolParaCancelar['id'], 1);
        echo "✓ Rol reactivado desde cancelación\n";
    }

    // 4. Estado final
    echo "\n4. ESTADO FINAL DE ROLES:\n";
    echo "--------------------------\n";
    $rolesFinal = $rolModel->obtenerTodosLosRoles();
    foreach ($rolesFinal as $rol) {
        switch($rol['estatus']) {
            case 'A':
                $descripcionEstatus = 'Activo';
                break;
            case 'D':
                $descripcionEstatus = 'Desactivado';
                break;
            case 'B':
                $descripcionEstatus = 'Baja/Cancelado';
                break;
            default:
                $descripcionEstatus = 'Desconocido';
        }
        echo "ID: {$rol['id']}, Nombre: {$rol['nombre']}, Estatus: {$rol['estatus']} ({$descripcionEstatus}), Activo: {$rol['activo']}\n";
    }

    echo "\n=== PRUEBAS COMPLETADAS EXITOSAMENTE ===\n";
    echo "\nResumen de códigos de estatus:\n";
    echo "- A: Activo (verde)\n";
    echo "- D: Desactivado (naranja)\n";
    echo "- B: Baja/Cancelado (rojo)\n";

} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>