<?php
// Este archivo ha sido limpiado como parte de la refactorización para eliminar dependencias de localización.
// Se mantiene por compatibilidad si algún archivo antiguo lo requiere, pero no debe usarse.

$MESSAGES_PHP = [];

if (!function_exists('getMsg')) {
    function getMsg($path, $default = '') {
        return $default !== '' ? $default : $path;
    }
}
