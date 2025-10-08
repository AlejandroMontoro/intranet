<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/BaseController.php';

/**
 * Controlador para el Dashboard
 * Maneja las estadísticas y datos del dashboard principal
 */
class DashboardController extends BaseController {
    
    public function __construct() {
        parent::__construct();
    }
    
    /**
     * Procesar las peticiones del dashboard
     */
    public function procesarPeticion() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            $this->sendErrorResponse('Método no permitido', 405);
            return;
        }
        
        $action = $_POST['action'] ?? '';
        
        switch ($action) {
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
                $this->sendErrorResponse('Acción no válida', 400);
        }
    }
    
    /**
     * Obtener estadísticas generales del sistema
     */
    private function obtenerEstadisticas() {
        try {
            // Total de usuarios
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE estatus != 'B'");
            $stmt->execute();
            $total_usuarios = $stmt->get_result()->fetch_assoc()['total'];
            
            // Usuarios activos
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE estatus = 'A'");
            $stmt->execute();
            $usuarios_activos = $stmt->get_result()->fetch_assoc()['total'];
            
            // Total de roles
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM roles WHERE estatus != 'B'");
            $stmt->execute();
            $total_roles = $stmt->get_result()->fetch_assoc()['total'];
            
            // Total de permisos
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM permisos WHERE estatus != 'B'");
            $stmt->execute();
            $total_permisos = $stmt->get_result()->fetch_assoc()['total'];
            
            // Último acceso de usuarios (últimos 7 días)
            $stmt = $this->conn->prepare("SELECT COUNT(*) as total FROM usuarios WHERE ultimo_login >= DATE_SUB(NOW(), INTERVAL 7 DAY) AND estatus = 'A'");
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
                'permisos' => [
                    'total' => (int)$total_permisos
                ],
                'actividad' => [
                    'usuarios_activos_semana' => (int)$usuarios_activos_semana
                ]
            ];
            
            $this->sendSuccessResponse($estadisticas);
            
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            $this->sendErrorResponse('Error al obtener estadísticas del sistema', 500);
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
                FROM usuarios 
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
                FROM roles 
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
                FROM usuarios 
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
            
            $this->sendSuccessResponse($actividades);
            
        } catch (Exception $e) {
            error_log("Error al obtener actividad reciente: " . $e->getMessage());
            $this->sendErrorResponse('Error al obtener actividad reciente', 500);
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
                FROM usuarios 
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
                FROM usuarios 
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
                FROM roles r
                LEFT JOIN usuario_roles ur ON r.id = ur.rol_id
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
            
            $this->sendSuccessResponse($graficos);
            
        } catch (Exception $e) {
            error_log("Error al obtener datos de gráficos: " . $e->getMessage());
            $this->sendErrorResponse('Error al obtener datos de gráficos', 500);
        }
    }
}

// Procesar la petición
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $controller = new DashboardController();
    $controller->procesarPeticion();
}
?>