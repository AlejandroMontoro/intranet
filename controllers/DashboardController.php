<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

/**
 * Controlador para el Dashboard
 * Maneja las estadísticas y datos del dashboard principal
 */
class DashboardController extends BaseController {
    private $bitacora;
    
    public function __construct() {
        parent::__construct();
        $this->bitacora = new BitacoraServicio();
    }
    
    /**
     * Procesar las peticiones del dashboard
     */
    public function procesarPeticion() {
        // Requiere sesión activa para consultar datos del dashboard
        if (!$this->requireAuthentication()) {
            return;
        }

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->bitacora->registrarEvento('DASHBOARD_PETICION', 'denegado', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => 'Método no permitido'
            ]);
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return;
        }
        
        // Parámetro canónico: 'accion' (solo)
        $accion = $_POST['accion'] ?? '';
        
        switch ($accion) {
            case 'estadisticas':
                $this->obtenerEstadisticas();
                break;
            case 'actividad_reciente':
                $this->obtenerActividadReciente();
                break;
            case 'graficos':
                $this->obtenerDatosGraficos();
                break;
            default:
                $this->bitacora->registrarEvento('DASHBOARD_PETICION', 'denegado', [
                    'tipo_recurso' => 'dashboard',
                    'descripcion' => 'Acción no válida'
                ]);
                $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
        }
    }
    
    /**
     * Obtener estadísticas generales del sistema
     */
    private function obtenerEstadisticas() {
        try {
            // Total de usuarios
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM `core_usuarios` WHERE estatus != 'B'");
            $stmt->execute();
            $total_usuarios = $stmt->get_result()->fetch_assoc()['total'];
            
            // Usuarios activos
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM `core_usuarios` WHERE estatus = 'A'");
            $stmt->execute();
            $usuarios_activos = $stmt->get_result()->fetch_assoc()['total'];
            
            // Total de roles
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM `core_roles` WHERE estatus != 'B'");
            $stmt->execute();
            $total_roles = $stmt->get_result()->fetch_assoc()['total'];
            
            
            // Último acceso de usuarios (últimos 7 días)
        $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM `core_usuarios` WHERE ultimo_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND estatus = 'A'");
            $stmt->execute();
            $usuarios_activos_semana = $stmt->get_result()->fetch_assoc()['total'];
            
            // Estructurar datos según lo que espera el JavaScript
            $estadisticas = [
                'usuarios' => [
                    'total' => (int)$total_usuarios,
                    'activos' => (int)$usuarios_activos
                ],
                'roles' => [
                    'total' => (int)$total_roles
                ],
                'actividad' => [
                    'usuarios_activos_semana' => (int)$usuarios_activos_semana
                ]
            ];
            
            $this->bitacora->registrarEvento('DASHBOARD_ESTADISTICAS', 'exito', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => 'Consulta de estadísticas generales'
            ]);
            $this->sendSuccessResponse($estadisticas);
            
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            $this->bitacora->registrarEvento('DASHBOARD_ESTADISTICAS', 'error', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener estadísticas del sistema', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtener actividad reciente del sistema
     */
    private function obtenerActividadReciente() {
        try {
            $actividades = [];
            
            // Obtener usuarios creados recientemente
            $stmt = $this->conn->prepare("
                SELECT 
                    'Usuario creado' as accion,
                    CONCAT(nombres, ' ', apellidos) as detalle,
                    fecha_creacion as fecha,
                    'success' as tipo
            FROM `core_usuarios`
                WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                AND estatus != 'B'
                ORDER BY fecha_creacion DESC 
                LIMIT 5
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $actividades[] = $row;
            }
            
            // Obtener roles creados recientemente
            $stmt = $this->conn->prepare("
                SELECT 
                    'Rol creado' as accion,
                    nombre as detalle,
                    fecha_creacion as fecha,
                    'primary' as tipo
            FROM `core_roles`
                WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 30 DAY) 
                AND estatus != 'B'
                ORDER BY fecha_creacion DESC 
                LIMIT 3
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $actividades[] = $row;
            }
            
            // Obtener últimos accesos
            $stmt = $this->conn->prepare("
                SELECT 
                    'Último acceso' as accion,
                    CONCAT(nombres, ' ', apellidos) as detalle,
                    ultimo_login as fecha,
                    'info' as tipo
            FROM `core_usuarios`
                WHERE ultimo_login IS NOT NULL 
                AND estatus = 'A'
                ORDER BY ultimo_login DESC 
                LIMIT 5
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            while ($row = $result->fetch_assoc()) {
                $actividades[] = $row;
            }
            
            // Ordenar por fecha descendente
            usort($actividades, function($a, $b) {
                return strtotime($b['fecha']) - strtotime($a['fecha']);
            });
            
            // Limitar a 10 actividades más recientes
            $actividades = array_slice($actividades, 0, 10);
            
            $this->bitacora->registrarEvento('DASHBOARD_ACTIVIDAD', 'exito', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => 'Consulta de actividad reciente'
            ]);
            $this->sendSuccessResponse($actividades);
            
        } catch (Exception $e) {
            error_log("Error al obtener actividad reciente: " . $e->getMessage());
            $this->bitacora->registrarEvento('DASHBOARD_ACTIVIDAD', 'error', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener actividad reciente', 500, 'SERVER_ERROR');
        }
    }
    
    /**
     * Obtener datos para gráficos
     */
    private function obtenerDatosGraficos() {
        try {
            $graficos = [];
            
            // Gráfico de usuarios por mes (últimos 6 meses)
            $stmt = $this->conn->prepare("
                SELECT 
                    DATE_FORMAT(fecha_creacion, '%Y-%m') as mes,
                    COUNT(*) as cantidad
            FROM `core_usuarios`
                WHERE fecha_creacion >= DATE_SUB(NOW(), INTERVAL 6 MONTH) 
                AND estatus != 'B'
                GROUP BY DATE_FORMAT(fecha_creacion, '%Y-%m')
                ORDER BY mes ASC
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $usuarios_por_mes = [];
            while ($row = $result->fetch_assoc()) {
                $usuarios_por_mes[] = $row;
            }
            $graficos['usuarios_por_mes'] = $usuarios_por_mes;
            
            // Distribución de usuarios por estatus
            $stmt = $this->conn->prepare("
                SELECT 
                    CASE 
                        WHEN estatus = 'A' THEN 'Activos'
                        WHEN estatus = 'D' THEN 'Desactivados'
                        ELSE 'Otros'
                    END as estatus_nombre,
                    COUNT(*) as cantidad
            FROM `core_usuarios`
                WHERE estatus != 'B'
                GROUP BY estatus
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $usuarios_por_estatus = [];
            while ($row = $result->fetch_assoc()) {
                $usuarios_por_estatus[] = $row;
            }
            $graficos['usuarios_por_estatus'] = $usuarios_por_estatus;
            
            // Distribución de roles
            $stmt = $this->conn->prepare("
                SELECT 
                    r.nombre,
                    COUNT(ur.usuario_id) as cantidad_usuarios
        FROM `core_roles` r
        LEFT JOIN `core_usuario_roles` ur ON r.id = ur.rol_id
                WHERE r.estatus = 'A'
                GROUP BY r.id, r.nombre
                ORDER BY cantidad_usuarios DESC
                LIMIT 5
            ");
            $stmt->execute();
            $result = $stmt->get_result();
            $roles_distribucion = [];
            while ($row = $result->fetch_assoc()) {
                $roles_distribucion[] = $row;
            }
            $graficos['roles_distribucion'] = $roles_distribucion;
            
            $this->bitacora->registrarEvento('DASHBOARD_GRAFICOS', 'exito', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => 'Consulta de datos para gráficos'
            ]);
            $this->sendSuccessResponse($graficos);
            
        } catch (Exception $e) {
            error_log("Error al obtener datos de gráficos: " . $e->getMessage());
            $this->bitacora->registrarEvento('DASHBOARD_GRAFICOS', 'error', [
                'tipo_recurso' => 'dashboard',
                'descripcion' => $e->getMessage()
            ]);
            $this->sendErrorResponse('Error al obtener datos de gráficos', 500, 'SERVER_ERROR');
        }
    }
}

// Procesar la petición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new DashboardController();
    $controller->procesarPeticion();
}
?>