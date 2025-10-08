<?php
require_once 'config/config.php';
require_once 'models/RolModel.php';

echo "=== PRUEBA DEL SISTEMA DE ROLES CON NUEVA ESTRUCTURA ===\n\n";

try {
    $rolModel = new RolModel();
    
    // 1. Listar todos los roles actuales
    echo "1. LISTADO ACTUAL DE ROLES:\n";
    echo "----------------------------\n";
    $roles = $rolModel->obtenerTodosLosRoles();
    
    foreach ($roles as $rol) {
        echo "ID: {$rol['id']}\n";
        echo "Nombre: {$rol['nombre']}\n";
        echo "Descripción: {$rol['descripcion']}\n";
        echo "Estatus: {$rol['estatus']}\n";
        echo "Activo (campo legacy): {$rol['activo']}\n";
        echo "Fecha creación: {$rol['fecha_creacion']}\n";
        echo "Total usuarios: {$rol['total_usuarios']}\n";
        echo "----------------------------\n";
    }
    
    // 2. Probar cambio de estado (activo/desactivado)
    echo "\n2. PROBANDO CAMBIO DE ESTADO:\n";
    echo "------------------------------\n";
    
    // Buscar un rol activo para probar
    $rolPrueba = null;
    foreach ($roles as $rol) {
        if ($rol['estatus'] === 'activo') {
            $rolPrueba = $rol;
            break;
        }
    }
    
    if ($rolPrueba) {
        echo "Cambiando estado del rol '{$rolPrueba['nombre']}' (ID: {$rolPrueba['id']}) a desactivado...\n";
        $resultado = $rolModel->cambiarEstadoRol($rolPrueba['id'], 0);
        
        if ($resultado) {
            echo "✓ Estado cambiado exitosamente\n";
            
            // Verificar el cambio
            $rolesActualizados = $rolModel->obtenerTodosLosRoles();
            foreach ($rolesActualizados as $rol) {
                if ($rol['id'] == $rolPrueba['id']) {
                    echo "Nuevo estatus: {$rol['estatus']}\n";
                    echo "Nuevo activo: {$rol['activo']}\n";
                    break;
                }
            }
            
            // Revertir el cambio
            echo "Revirtiendo cambio...\n";
            $rolModel->cambiarEstadoRol($rolPrueba['id'], 1);
            echo "✓ Estado revertido\n";
        } else {
            echo "✗ Error al cambiar estado\n";
        }
    } else {
        echo "No se encontró un rol activo para probar\n";
    }
    
    // 3. Probar cancelación de rol
    echo "\n3. PROBANDO CANCELACIÓN DE ROL:\n";
    echo "--------------------------------\n";
    
    if ($rolPrueba) {
        echo "Cancelando rol '{$rolPrueba['nombre']}' (ID: {$rolPrueba['id']})...\n";
        $resultado = $rolModel->cancelarRol($rolPrueba['id']);
        
        if ($resultado) {
            echo "✓ Rol cancelado exitosamente\n";
            
            // Verificar el cambio
            $rolesActualizados = $rolModel->obtenerTodosLosRoles();
            foreach ($rolesActualizados as $rol) {
                if ($rol['id'] == $rolPrueba['id']) {
                    echo "Nuevo estatus: {$rol['estatus']}\n";
                    echo "Nuevo activo: {$rol['activo']}\n";
                    break;
                }
            }
            
            // Revertir el cambio
            echo "Revirtiendo cancelación...\n";
            $rolModel->cambiarEstadoRol($rolPrueba['id'], 1);
            echo "✓ Cancelación revertida\n";
        } else {
            echo "✗ Error al cancelar rol\n";
        }
    }
    
    echo "\n=== PRUEBA COMPLETADA ===\n";
    
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
?>