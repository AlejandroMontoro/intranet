<?php
/**
 * Helper para manejo de avatares
 */

if (!function_exists('getAvatarColor')) {
    /**
     * Obtiene un color de avatar basado en el ID del usuario
     * 
     * @param int $id ID del usuario
     * @return string Clase CSS del color de fondo
     */
    function getAvatarColor($id) {
        $colores = ['bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-danger', 'bg-secondary'];
        return $colores[$id % count($colores)];
    }
}

if (!function_exists('getAvatarColorJS')) {
    /**
     * Genera el código JavaScript para la función getAvatarColor
     * 
     * @return string Código JavaScript de la función
     */
    function getAvatarColorJS() {
        return "
        function getAvatarColor(id) {
            const colors = ['bg-primary', 'bg-success', 'bg-info', 'bg-warning', 'bg-danger', 'bg-secondary'];
            return colors[id % colors.length];
        }";
    }
}