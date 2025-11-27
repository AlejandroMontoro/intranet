<?php
/**
 * Modelo de Configuración del Sistema
 * Maneja las operaciones de configuración con optimizaciones de rendimiento
 * 
 * Optimizaciones implementadas:
 * - Cache de configuración en memoria
 * - Consultas optimizadas con prepared statements
 * - Validación eficiente de datos
 */

require_once __DIR__ . '/../config/config.php';

class ConfiguracionSistemaModel {
    private $conn;
    private static $configCache = null; // Cache estático para configuración
    private static $cacheTimestamp = null;
    private static $cacheTimeout = 300; // 5 minutos de cache
    
    public function __construct($conexion = null) {
        // Si no se proporciona una conexión, usar la función getDbConnection
        $this->conn = $conexion ?: getDbConnection();
    }

    /**
     * Obtiene la configuración del sistema con cache
     * Optimización: Cache en memoria para evitar consultas repetitivas
     * 
     * @param bool $forceRefresh Forzar actualización del cache
     * @return array|null Configuración del sistema
     */
    public function obtenerConfiguracion($forceRefresh = false) {
        // Verificar si tenemos cache válido
        if (!$forceRefresh && self::$configCache !== null && self::$cacheTimestamp !== null) {
            $cacheAge = time() - self::$cacheTimestamp;
            if ($cacheAge < self::$cacheTimeout) {
                return self::$configCache;
            }
        }
        
        // Consulta optimizada con prepared statement y campos específicos
        $stmt = $this->conn->prepare("SELECT id, nombre_sistema, descripcion_sistema, logo_sistema,
                                             session_timeout_minutos, modo_mantenimiento, mensaje_mantenimiento,
                                             version_sistema, email_administrador, email_cc, color_menu
                                      FROM `core_configuracion_sistema`
                                      WHERE estatus = 'A'
                                      LIMIT 1");
        
        if (!$stmt) {
            error_log("Error preparando consulta en obtenerConfiguracion(): " . $this->conn->error);
            return null;
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $config = $result->fetch_assoc();
        $stmt->close();
        
        // Actualizar cache
        if ($config) {
            self::$configCache = $config;
            self::$cacheTimestamp = time();
        }
        
        return $config;
    }

    /**
     * Actualiza la configuración del sistema
     * Optimización: Transacción para consistencia y validación previa
     * 
     * @param array $data Datos de configuración
     * @return bool True si la actualización fue exitosa
     */
    public function actualizarConfiguracion($data) {
        // Validar datos de entrada
        if (!$this->validarDatosConfiguracion($data)) {
            return false;
        }
        
        // Iniciar transacción para consistencia
        $this->conn->autocommit(false);
        
        try {
            // Verificar si logo_sistema está vacío y obtener valor actual si es necesario
            if (empty($data['logo_sistema'])) {
                $configActual = $this->obtenerConfiguracion(true); // Forzar refresh
                $data['logo_sistema'] = $configActual['logo_sistema'] ?? '';
            }
            
            // Preparar consulta optimizada (dinámica si existe color_menu)
            $updateFields = [
                'nombre_sistema = ?',
                'descripcion_sistema = ?',
                'logo_sistema = ?',
                'session_timeout_minutos = ?',
                'modo_mantenimiento = ?',
                'mensaje_mantenimiento = ?',
                'version_sistema = ?',
                'email_administrador = ?',
                'email_cc = ?'
            ];
            $paramTypes = 'sssiisssss';
            $email_administrador = $data['email_administrador'] ?? null;
            $email_cc = $data['email_cc'] ?? null;
            $params = [
                &$data['nombre_sistema'],
                &$data['descripcion_sistema'],
                &$data['logo_sistema'],
                &$data['session_timeout_minutos'],
                &$data['modo_mantenimiento'],
                &$data['mensaje_mantenimiento'],
                &$data['version_sistema'],
                &$email_administrador,
                &$email_cc,
                &$data['color_menu']
            ];

            // color_menu es fijo en la actualización
            $updateFields[] = 'color_menu = ?';
            $sql = 'UPDATE `core_configuracion_sistema` SET ' . implode(', ', $updateFields) . " WHERE id = 1 AND estatus = 'A'";
            $stmt = $this->conn->prepare($sql);

            if (!$stmt) {
                throw new Exception('Error preparando consulta: ' . $this->conn->error);
            }

            // bind_param dinámico
            array_unshift($params, $paramTypes);
            call_user_func_array([$stmt, 'bind_param'], $this->refValues($params));

            $resultado = $stmt->execute();
            $stmt->close();
            
            if ($resultado) {
                // Confirmar transacción
                $this->conn->commit();
                
                // Limpiar cache para forzar actualización en próxima consulta
                self::$configCache = null;
                self::$cacheTimestamp = null;
                
                return true;
            } else {
                throw new Exception("Error ejecutando actualización");
            }
            
        } catch (Exception $e) {
            // Revertir transacción en caso de error
            $this->conn->rollback();
            error_log("Error actualizando configuración: " . $e->getMessage());
            return false;
        } finally {
            // Restaurar autocommit
            $this->conn->autocommit(true);
        }
    }
    
    /**
     * Valida los datos de configuración
     * Optimización: Validación eficiente antes de la consulta
     * 
     * @param array $data Datos a validar
     * @return bool True si los datos son válidos
     */
    private function validarDatosConfiguracion($data) {
        $camposRequeridos = [
            'nombre_sistema',
            // 'descripcion_sistema' no es obligatorio según el controlador
            'session_timeout_minutos',
            'modo_mantenimiento',
            'version_sistema'
        ];
        
        // Verificar campos requeridos
        foreach ($camposRequeridos as $campo) {
            if (!isset($data[$campo]) || (is_string($data[$campo]) && trim($data[$campo]) === '')) {
                error_log("Campo requerido faltante o vacío: $campo");
                return false;
            }
        }
        
        // Validaciones específicas
        if (!is_numeric($data['session_timeout_minutos']) || $data['session_timeout_minutos'] < 1) {
            error_log("session_timeout_minutos debe ser un número mayor a 0");
            return false;
        }
        
        if (!in_array($data['modo_mantenimiento'], ['0', '1', 0, 1])) {
            error_log("modo_mantenimiento debe ser 0 o 1");
            return false;
        }
        
        // Validar email_administrador si está presente
        if (isset($data['email_administrador']) && !empty($data['email_administrador'])) {
            if (!filter_var($data['email_administrador'], FILTER_VALIDATE_EMAIL)) {
                error_log("email_administrador debe ser un email válido");
                return false;
            }
        }
        
        // Validar email_cc si está presente
        if (isset($data['email_cc']) && !empty($data['email_cc'])) {
            $emails = array_map('trim', explode(',', $data['email_cc']));
            foreach ($emails as $email) {
                if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    error_log("email_cc contiene un email inválido: $email");
                    return false;
                }
            }
        }
        
        return true;
    }
    
    /**
     * Obtiene configuraciones específicas por clave
     * Optimización: Consulta específica para configuraciones individuales
     * 
     * @param string $clave Clave de configuración
     * @return mixed Valor de la configuración o null si no existe
     */
    public function obtenerConfiguracionPorClave($clave) {
        $config = $this->obtenerConfiguracion();
        return $config[$clave] ?? null;
    }
    
    /**
     * Verifica si el sistema está en modo mantenimiento
     * Optimización: Consulta rápida para verificación de estado
     * 
     * @return bool True si está en mantenimiento
     */
    public function estaEnMantenimiento() {
        $stmt = $this->conn->prepare("SELECT modo_mantenimiento FROM `core_configuracion_sistema` WHERE estatus = 'A' LIMIT 1");
        
        if (!$stmt) {
            return false;
        }
        
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();
        
        return ($row && $row['modo_mantenimiento'] == 1);
    }
    
    /**
     * Limpia el cache de configuración
     * Útil para forzar actualización después de cambios externos
     */
    public static function limpiarCache() {
        self::$configCache = null;
        self::$cacheTimestamp = null;
    }

    // Eliminadas funciones de verificación/creación de columna para mantener el código sin lógica DDL

    /**
     * Convierte arreglo en referencias para bind_param dinámico
     */
    private function refValues($arr){
        $refs = [];
        foreach ($arr as $key => $value) {
            $refs[$key] = &$arr[$key];
        }
        return $refs;
    }
    
    /**
     * Obtiene el email del administrador para notificaciones
     * 
     * @return string|null Email del administrador o null si no está configurado
     */
    public function obtenerEmailAdministrador() {
        return $this->obtenerConfiguracionPorClave('email_administrador');
    }
    
    /**
     * Obtiene los emails de copia para notificaciones
     * 
     * @return array Array de emails de copia (vacío si no hay configurados)
     */
    public function obtenerEmailsCC() {
        $emailsCC = $this->obtenerConfiguracionPorClave('email_cc');
        
        if (empty($emailsCC)) {
            return [];
        }
        
        // Convertir string separado por comas a array y limpiar espacios
        $emails = array_map('trim', explode(',', $emailsCC));
        
        // Filtrar emails vacíos
        return array_filter($emails, function($email) {
            return !empty($email);
        });
    }
    
    /**
     * Obtiene todos los emails de notificación (administrador + CC)
     * 
     * @return array Array con todos los emails para notificaciones
     */
    public function obtenerTodosLosEmailsNotificacion() {
        $emails = [];
        
        // Agregar email del administrador
        $emailAdmin = $this->obtenerEmailAdministrador();
        if (!empty($emailAdmin)) {
            $emails[] = $emailAdmin;
        }
        
        // Agregar emails de copia
        $emailsCC = $this->obtenerEmailsCC();
        $emails = array_merge($emails, $emailsCC);
        
        // Eliminar duplicados y retornar
        return array_unique($emails);
    }
    
    /**
     * Destructor - manejo de conexión
     */
    public function __destruct() {
        // La conexión se maneja a nivel de aplicación
    }
}

/*
RECOMENDACIONES DE ÍNDICES PARA OPTIMIZACIÓN:

Para mejorar el rendimiento de las consultas de configuración:

1. Índice en estatus (para filtros de configuraciones activas):
   CREATE INDEX idx_configuracion_estatus ON configuracion_sistema(estatus);

2. Índice compuesto para consultas frecuentes:
   CREATE INDEX idx_configuracion_activa ON configuracion_sistema(estatus, id);

3. Si se implementa configuración por módulos:
   CREATE INDEX idx_configuracion_modulo ON configuracion_sistema(modulo, estatus);

OPTIMIZACIONES ADICIONALES IMPLEMENTADAS:

1. Cache en memoria: Reduce consultas repetitivas a la base de datos
2. Transacciones: Garantiza consistencia en actualizaciones
3. Validación previa: Evita consultas innecesarias con datos inválidos
4. Consultas específicas: Solo selecciona campos necesarios
5. Prepared statements: Mejora seguridad y rendimiento
6. Manejo de errores: Logging detallado para debugging
*/
