<?php
require_once '../config/config.php';

class ConfiguracionSistemaModel {
    private $conn;

    public function __construct($conexion = null) {
        // Si no se proporciona una conexión, usar la función getDbConnection
        $this->conn = $conexion ?: getDbConnection();
    }

    public function obtenerConfiguracion() {
        $sql = "SELECT * FROM configuracion_sistema WHERE estatus = 'A' LIMIT 1";
        $result = mysqli_query($this->conn, $sql);
        return mysqli_fetch_assoc($result);
    }

    public function actualizarConfiguracion($data) {
        // Verificar si logo_sistema está vacío
        if (empty($data['logo_sistema'])) {
            // Obtener el valor actual del logo
            $configActual = $this->obtenerConfiguracion();
            $data['logo_sistema'] = $configActual['logo_sistema'];
        }
        
        $sql = "UPDATE configuracion_sistema SET 
                    nombre_sistema = ?, 
                    descripcion_sistema = ?, 
                    logo_sistema = ?, 
                    session_timeout_minutos = ?, 
                    modo_mantenimiento = ?, 
                    mensaje_mantenimiento = ?, 
                    version_sistema = ?, 
                    usuario_ultima_modificacion = ?
                WHERE id = 1";

        $stmt = mysqli_prepare($this->conn, $sql);
        mysqli_stmt_bind_param($stmt, "sssiissi", 
            $data['nombre_sistema'],
            $data['descripcion_sistema'],
            $data['logo_sistema'],
            $data['session_timeout_minutos'],
            $data['modo_mantenimiento'],
            $data['mensaje_mantenimiento'],
            $data['version_sistema'],
            $data['usuario_ultima_modificacion']
        );

        return mysqli_stmt_execute($stmt);
    }
}
