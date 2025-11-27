<?php
/**
 * Controlador de Bitácora de Usuarios
 * Lista eventos de auditoría relacionados con usuarios/autenticación/sesión/perfil
 */

session_start();
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/messages.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class BitacoraUsuariosController extends BaseController {
    private $bitacora;

    public function __construct() {
        parent::__construct();
        $this->bitacora = new BitacoraServicio();
    }

    /**
     * Procesa la petición
     */
    public function procesarPeticion() {
        if (!$this->requireAuthentication()) {
            return;
        }

        // Permitir POST y GET para flexibilidad. Canónico: 'accion'
        $accion = $_POST['accion'] ?? $_GET['accion'] ?? '';
        if ($accion === '') {
            $accion = 'listar';
        }

        try {
            switch ($accion) {
                case 'listar':
                    $this->listarEventos();
                    break;
                default:
                    $this->bitacora->registrarEvento('BITACORA_USUARIOS_CONSULTAR', 'denegado', [
                        'tipo_recurso' => 'bitacora',
                        'descripcion' => getMsg('common.invalidAction', 'Acción no válida')
                    ]);
                    $this->sendErrorResponse(getMsg('common.invalidAction', 'Acción no válida'), 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log('Error en BitacoraUsuariosController: ' . $e->getMessage());
            $this->bitacora->registrarEvento('BITACORA_USUARIOS_CONSULTAR', 'error', [
                'tipo_recurso' => 'bitacora',
                'descripcion' => getMsg('common.serverError', 'Excepción procesando petición')
            ]);
            $this->sendErrorResponse(getMsg('common.serverError', 'Error interno del servidor'), 500, 'SERVER_ERROR');
        }
    }

    /**
     * Lista eventos de la bitácora relacionados con usuarios
     * Filtros opcionales: usuario_id, estado, fecha_inicio, fecha_fin
     */
    private function listarEventos() {
        if (!$this->requireAuthentication()) {
            return;
        }

        $usuarioId = isset($_POST['usuario_id']) ? trim($_POST['usuario_id']) : (isset($_GET['usuario_id']) ? trim($_GET['usuario_id']) : '');
        $estado = isset($_POST['estado']) ? trim($_POST['estado']) : (isset($_GET['estado']) ? trim($_GET['estado']) : '');
        $fechaInicio = isset($_POST['fecha_inicio']) ? trim($_POST['fecha_inicio']) : (isset($_GET['fecha_inicio']) ? trim($_GET['fecha_inicio']) : '');
        $fechaFin = isset($_POST['fecha_fin']) ? trim($_POST['fecha_fin']) : (isset($_GET['fecha_fin']) ? trim($_GET['fecha_fin']) : '');

        $where = [];
        $types = '';
        $values = [];

        // Determinar si el usuario actual es administrador
        $isAdmin = false;
        if (defined('ROL_ID') && ROL_ID === 1) {
            $isAdmin = true;
        } elseif (defined('ROL_NOMBRE') && strtolower(ROL_NOMBRE) === 'administrador') {
            $isAdmin = true;
        } elseif (isset($_SESSION['user_data']['rol_id']) && (int)$_SESSION['user_data']['rol_id'] === 1) {
            $isAdmin = true;
        }

        // Alcance según rol: admin ve todos los eventos; otros ven eventos generales
        if (!$isAdmin) {
            $where[] = "(e.tipo_recurso IN ('usuario','autenticacion','sesion','perfil','bitacora','dashboard')
                          OR e.accion LIKE 'USUARIO_%'
                          OR e.accion LIKE 'LOGIN_%'
                          OR e.accion = 'LOGOUT'
                          OR e.accion LIKE 'RECOVERY_%'
                          OR e.accion LIKE 'DASHBOARD_%'
                          OR e.accion LIKE 'CONFIG_MANTENIMIENTO_%'
                          OR e.accion IN ('CONFIG_CONSULTAR','CONFIG_LOGO_SUBIR'))";
        }

        // Filtro por usuario
        if ($usuarioId !== '') {
            $where[] = 'e.id_usuario = ?';
            $types .= 'i';
            $values[] = (int)$usuarioId;
        }

        // Filtro por estado
        if ($estado !== '' && in_array($estado, ['exito', 'error', 'denegado'], true)) {
            $where[] = 'e.estado_evento = ?';
            $types .= 's';
            $values[] = $estado;
        }

        // Rango de fechas
        if ($fechaInicio !== '' && $fechaFin !== '') {
            $where[] = 'e.fecha_hora BETWEEN ? AND ?';
            $types .= 'ss';
            $values[] = $fechaInicio;
            $values[] = $fechaFin;
        } elseif ($fechaInicio !== '') {
            $where[] = 'e.fecha_hora >= ?';
            $types .= 's';
            $values[] = $fechaInicio;
        } elseif ($fechaFin !== '') {
            $where[] = 'e.fecha_hora <= ?';
            $types .= 's';
            $values[] = $fechaFin;
        } else {
            // Por defecto: últimos 30 días
            $where[] = 'e.fecha_hora >= DATE_SUB(NOW(), INTERVAL 30 DAY)';
        }

        $sql = "SELECT 
                    e.fecha_hora,
                    e.accion,
                    e.estado_evento,
                    e.descripcion,
                    e.tipo_recurso,
                    e.ruta,
                    e.origen,
                    e.direccion_ip,
                    e.id_usuario,
                    u.nombres,
                    u.apellidos
            FROM `core_bitacora_eventos` e
            LEFT JOIN `core_usuarios` u ON u.id_usuario = e.id_usuario
                WHERE " . (count($where) ? implode(' AND ', $where) : '1=1') . "
                ORDER BY e.fecha_hora DESC
                LIMIT 200"; // Límite razonable para UI

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            $this->sendErrorResponse(getMsg('common.errorPreparingQuery', 'Error preparando consulta'), 500, 'ERROR_PREPARING_QUERY');
            return;
        }

        if ($types !== '') {
            $stmt->bind_param($types, ...$values);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            // Estado visual como badge
            $estadoBadge = '<span class="badge bg-info">Info</span>';
            if ($row['estado_evento'] === 'exito') {
                $estadoBadge = '<span class="badge bg-success">Éxito</span>';
            } elseif ($row['estado_evento'] === 'error') {
                $estadoBadge = '<span class="badge bg-danger">Error</span>';
            } elseif ($row['estado_evento'] === 'denegado') {
                $estadoBadge = '<span class="badge bg-warning text-dark">Denegado</span>';
            }

            $nombreUsuario = ($row['nombres'] || $row['apellidos'])
                ? trim(($row['nombres'] ?? '') . ' ' . ($row['apellidos'] ?? ''))
                : ('ID ' . (int)($row['id_usuario'] ?? 0));

            $data[] = [
                'fecha' => $row['fecha_hora'],
                'usuario_id' => (int)($row['id_usuario'] ?? 0),
                'usuario' => htmlspecialchars($nombreUsuario),
                'accion' => htmlspecialchars($row['accion'] ?? ''),
                'estado' => $estadoBadge,
                'descripcion' => htmlspecialchars($row['descripcion'] ?? ''),
                'recurso' => htmlspecialchars($row['tipo_recurso'] ?? ''),
                'ruta' => htmlspecialchars($row['ruta'] ?? ''),
                'ip' => htmlspecialchars($row['direccion_ip'] ?? '')
            ];
        }
        $stmt->close();

        $this->bitacora->registrarEvento('BITACORA_USUARIOS_CONSULTAR', 'exito', [
            'tipo_recurso' => 'bitacora',
            'descripcion' => $isAdmin ? 'Listado de eventos (admin, todos)' : 'Listado de eventos (general)'
        ]);

        $this->sendSuccessResponse($data);
    }
}

// Procesar la petición
$controller = new BitacoraUsuariosController();
$controller->procesarPeticion();
?>