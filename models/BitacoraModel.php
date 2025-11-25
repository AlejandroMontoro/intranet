<?php
/**
 * Modelo de Bitácora de Eventos
 * Inserta registros de auditoría con campos requeridos y altamente recomendables
 */

require_once __DIR__ . '/../config/config.php';

class BitacoraModel
{
    private $conn;

    public function __construct($conexion = null)
    {
        $this->conn = $conexion ?: getDbConnection();
        if ($this->conn->connect_error) {
            throw new Exception('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }

    /**
     * Registrar un evento en la bitácora
     * Campos requeridos: accion, estado_evento
     * Campos altamente recomendables: id_usuario, id_rol, tipo_recurso, id_recurso, descripcion,
     *   direccion_ip, agente_usuario, id_sesion, id_solicitud, origen, metodo_http, ruta
     * La fecha_hora se llena con CURRENT_TIMESTAMP desde la BD
     *
     * @param string $accion Código de acción estandarizado (p.ej. USUARIO_CREAR)
     * @param string $estadoEvento exito|error|denegado
     * @param array $ctx Contexto adicional según campos altamente recomendables
     * @return bool true si se insertó, false si hubo error
     */
    public function registrarEvento(string $accion, string $estadoEvento, array $ctx = []): bool
    {
        // Validaciones mínimas
        $accion = trim($accion);
        $estadoEvento = trim($estadoEvento);
        if ($accion === '' || !in_array($estadoEvento, ['exito', 'error', 'denegado'], true)) {
            error_log("BitacoraModel::registrarEvento() - Datos inválidos: accion='$accion', estado='$estadoEvento'");
            return false;
        }

        $sql = "INSERT INTO bitacora_eventos 
                (accion, estado_evento, id_usuario, id_rol, tipo_recurso, id_recurso, descripcion, 
                 direccion_ip, agente_usuario, id_sesion, id_solicitud, origen, metodo_http, ruta)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log('BitacoraModel::registrarEvento() - Error preparando consulta: ' . $this->conn->error);
            return false;
        }

        // Normalizar tipos
        $idUsuario = $ctx['id_usuario'] ?? null;      // int|null
        $idRol = $ctx['id_rol'] ?? null;              // int|null
        $tipoRecurso = $ctx['tipo_recurso'] ?? null;  // string|null
        $idRecurso = $ctx['id_recurso'] ?? null;      // int|null
        $descripcion = $ctx['descripcion'] ?? null;   // string|null
        $ip = $ctx['direccion_ip'] ?? null;           // string|null
        $ua = $ctx['agente_usuario'] ?? null;         // string|null
        $idSesion = $ctx['id_sesion'] ?? null;        // string|null
        $idSolicitud = $ctx['id_solicitud'] ?? null;  // string|null
        $origen = $ctx['origen'] ?? null;             // string|null
        $metodo = $ctx['metodo_http'] ?? null;        // string|null
        $ruta = $ctx['ruta'] ?? null;                 // string|null

        // Normalización defensiva para asegurar consistencia:
        // - tipo_recurso: si viene vacío, '0' o numérico, se setea a NULL; en otro caso se recorta y estandariza en minúsculas
        if ($tipoRecurso !== null) {
            if (is_string($tipoRecurso)) {
                $tipoRecurso = trim($tipoRecurso);
                if ($tipoRecurso === '' || $tipoRecurso === '0' || ctype_digit($tipoRecurso)) {
                    $tipoRecurso = null;
                } else {
                    $tipoRecurso = substr(strtolower($tipoRecurso), 0, 64);
                }
            } else {
                $tipoRecurso = null;
            }
        }

        // id_rol e id_recurso: convertir a enteros si son numéricos, de lo contrario NULL
        if ($idRol !== null && !is_int($idRol)) {
            $idRol = is_numeric($idRol) ? intval($idRol) : null;
        }
        if ($idRecurso !== null && !is_int($idRecurso)) {
            $idRecurso = is_numeric($idRecurso) ? intval($idRecurso) : null;
        }

        // descripcion: vacía -> NULL para evitar strings en blanco
        if ($descripcion !== null && is_string($descripcion)) {
            $descripcion = trim($descripcion);
            if ($descripcion === '') {
                $descripcion = null;
            }
        }

        // Tipos: ssii s i s s s s s s s
        //               ^ espacios aquí solo para lectura
        $stmt->bind_param(
            'ssiiisssssssss',
            $accion,
            $estadoEvento,
            $idUsuario,
            $idRol,
            $tipoRecurso,
            $idRecurso,
            $descripcion,
            $ip,
            $ua,
            $idSesion,
            $idSolicitud,
            $origen,
            $metodo,
            $ruta
        );

        $ok = $stmt->execute();
        if (!$ok) {
            error_log('BitacoraModel::registrarEvento() - Error al insertar: ' . $stmt->error);
        }
        $stmt->close();
        return $ok;
    }

    /**
     * Obtener eventos recientes por usuario
     * @param int $idUsuario ID del usuario
     * @param int $limite Número máximo de eventos a retornar
     * @return array Lista de eventos
     */
    public function obtenerEventosPorUsuario(int $idUsuario, int $limite = 10): array
    {
        $eventos = [];

        // Validación básica de parámetros
        if ($idUsuario <= 0) {
            return $eventos;
        }
        // Asegurar límite razonable
        $limite = max(1, min($limite, 50));

        $sql = "SELECT accion, estado_evento, descripcion, origen, metodo_http, ruta, tipo_recurso, id_recurso, fecha_hora 
                FROM bitacora_eventos 
                WHERE id_usuario = ? 
                ORDER BY fecha_hora DESC 
                LIMIT ?";

        $stmt = $this->conn->prepare($sql);
        if (!$stmt) {
            error_log('BitacoraModel::obtenerEventosPorUsuario() - Error preparando consulta: ' . $this->conn->error);
            return $eventos;
        }

        $stmt->bind_param('ii', $idUsuario, $limite);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $eventos[] = $row;
        }
        $stmt->close();

        return $eventos;
    }
}