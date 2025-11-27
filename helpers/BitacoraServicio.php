<?php
/**
 * Servicio de Bitácora (auditoría)
 * Provee un método simple para registrar eventos con datos requeridos y recomendables
 */

require_once __DIR__ . '/../models/BitacoraModel.php';

class BitacoraServicio
{
    private $model;

    public function __construct()
    {
        $this->model = new BitacoraModel();
    }

    /**
     * Registrar evento en bitácora
     * @param string $accion Código de acción (ej. USUARIO_CREAR, LOGIN_EXITO)
     * @param string $estadoEvento exito|error|denegado
     * @param array $ctx Campos adicionales (tipo_recurso, id_recurso, descripcion, id_usuario, id_rol, origen)
     * @return bool true si se insertó el registro
     */
    public function registrarEvento(string $accion, string $estadoEvento, array $ctx = []): bool
    {
        // Completar contexto con datos del entorno
        $ctx = $this->completarContexto($ctx);
        return $this->model->registrarEvento($accion, $estadoEvento, $ctx);
    }

    /**
     * Completa el contexto con valores recomendables desde sesión y servidor
     */
    private function completarContexto(array $ctx): array
    {
        // Usuario y rol
        if (!isset($ctx['id_usuario'])) {
            $ctx['id_usuario'] = $_SESSION['usuario_id'] ?? $_SESSION['user_id'] ?? null;
        }
        if (!isset($ctx['id_rol'])) {
            $ctx['id_rol'] = (defined('ROL_ID') ? ROL_ID : ($_SESSION['rol_id'] ?? null));
        }

        // Red y agente
        if (!isset($ctx['direccion_ip'])) {
            $ctx['direccion_ip'] = $this->obtenerIpCliente();
        }
        if (!isset($ctx['agente_usuario'])) {
            $ctx['agente_usuario'] = $_SERVER['HTTP_USER_AGENT'] ?? null;
        }

        // Sesión y solicitud
        if (!isset($ctx['id_sesion'])) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                $ctx['id_sesion'] = session_id();
            }
        }
        if (!isset($ctx['id_solicitud'])) {
            $ctx['id_solicitud'] = $_SERVER['HTTP_X_REQUEST_ID'] ?? bin2hex(random_bytes(8));
        }

        // Origen
        if (!isset($ctx['origen'])) {
            $ctx['origen'] = 'web';
        }

        // HTTP
        if (!isset($ctx['metodo_http'])) {
            $ctx['metodo_http'] = $_SERVER['REQUEST_METHOD'] ?? null;
        }
        if (!isset($ctx['ruta'])) {
            $ctx['ruta'] = $_SERVER['REQUEST_URI'] ?? null;
        }

        return $ctx;
    }

    /**
     * Obtiene la IP del cliente de forma robusta, respetando encabezados comunes de proxy
     * y normalizando casos locales (IPv6 ::1 -> 127.0.0.1)
     */
    private function obtenerIpCliente(): ?string
    {
        // Orden de preferencia: Cloudflare, X-Forwarded-For, X-Real-IP, REMOTE_ADDR
        $candidatos = [
            'HTTP_CF_CONNECTING_IP',
            'HTTP_X_FORWARDED_FOR',
            'HTTP_X_REAL_IP',
            'REMOTE_ADDR'
        ];

        foreach ($candidatos as $key) {
            if (!empty($_SERVER[$key])) {
                $valor = $_SERVER[$key];
                // Si viene una lista en X-Forwarded-For, tomar el primer IP
                if ($key === 'HTTP_X_FORWARDED_FOR') {
                    $partes = explode(',', $valor);
                    $valor = trim($partes[0]);
                }

                // Validar IP (IPv4/IPv6)
                $ip = filter_var($valor, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_IPV6);
                if ($ip) {
                    // Normalizar loopback IPv6 a IPv4 por legibilidad en auditoría
                    if ($ip === '::1') {
                        return '127.0.0.1';
                    }
                    return $ip;
                }
            }
        }

        // Fallback seguro
        return null;
    }
}