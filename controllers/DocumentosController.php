<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/BaseController.php';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../models/DocumentosModel.php';
require_once __DIR__ . '/../helpers/BitacoraServicio.php';

class DocumentosController extends BaseController
{
    private $model;
    private $bitacora;
    private $aclDisponible;

    private function tipoExiste($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            return false;
        }
        $stmt = mysqli_prepare($this->conn, "SELECT 1 FROM documentos_tipo WHERE id_tipo = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ok = $res && mysqli_fetch_row($res);
        mysqli_stmt_close($stmt);
        return (bool)$ok;
    }

    private function estadoExiste($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            return false;
        }
        $stmt = mysqli_prepare($this->conn, "SELECT 1 FROM documentos_estado WHERE id_estado = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ok = $res && mysqli_fetch_row($res);
        mysqli_stmt_close($stmt);
        return (bool)$ok;
    }

    private function documentoExiste($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            return false;
        }
        $stmt = mysqli_prepare($this->conn, "SELECT 1 FROM documentos WHERE id_documento = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ok = $res && mysqli_fetch_row($res);
        mysqli_stmt_close($stmt);
        return (bool)$ok;
    }

    private function carpetaExiste($id)
    {
        if (!is_numeric($id) || intval($id) <= 0) {
            return false;
        }
        $id = intval($id);
        $stmt = mysqli_prepare($this->conn, "SELECT 1 FROM documentos_carpetas WHERE id_carpeta = ?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $ok = $res && mysqli_fetch_row($res);
        mysqli_stmt_close($stmt);
        return (bool)$ok;
    }

    public function __construct()
    {
        parent::__construct();
        $this->model = new DocumentosModel($this->conn);
        $this->bitacora = new BitacoraServicio();
        $this->aclDisponible = null;
    }

    private function aclDisponible()
    {
        if ($this->aclDisponible !== null) {
            return (bool)$this->aclDisponible;
        }
        $ok = true;
        $rs = mysqli_query($this->conn, "SHOW TABLES LIKE 'documentos_roles'");
        $ok = $ok && ($rs && mysqli_fetch_row($rs));
        $rc = mysqli_query($this->conn, "SHOW COLUMNS FROM documentos LIKE 'es_publico'");
        $ok = $ok && ($rc && mysqli_fetch_row($rc));
        $this->aclDisponible = $ok ? 1 : 0;
        return (bool)$this->aclDisponible;
    }

    private function parseRoleIds($raw)
    {
        $out = [];
        if ($raw === null) {
            return $out;
        }
        if (is_array($raw)) {
            foreach ($raw as $x) {
                if (is_numeric($x) && intval($x) > 0) {
                    $out[] = intval($x);
                }
            }
            $out = array_values(array_unique($out));
            sort($out);
            return $out;
        }
        $decoded = json_decode((string)$raw, true);
        if (is_array($decoded)) {
            foreach ($decoded as $x) {
                if (is_numeric($x) && intval($x) > 0) {
                    $out[] = intval($x);
                }
            }
            $out = array_values(array_unique($out));
            sort($out);
            return $out;
        }
        $parts = preg_split('/[\s,;]+/', (string)$raw);
        foreach ($parts as $p) {
            if (preg_match('/^\d+$/', $p) && intval($p) > 0) {
                $out[] = intval($p);
            }
        }
        $out = array_values(array_unique($out));
        sort($out);
        return $out;
    }

    private function actualizarAclDocumento($docId, $esPublico, $roles, $userId)
    {
        if (!$this->aclDisponible()) {
            return true;
        }
        $docId = intval($docId);
        $esPublico = $esPublico ? 1 : 0;
        $userId = is_numeric($userId) ? intval($userId) : null;

        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET es_publico=? WHERE id_documento=?");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "ii", $esPublico, $docId);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) {
            return false;
        }

        $del = mysqli_prepare($this->conn, "DELETE FROM documentos_roles WHERE id_documento=?");
        if ($del) {
            mysqli_stmt_bind_param($del, "i", $docId);
            mysqli_stmt_execute($del);
            mysqli_stmt_close($del);
        }

        if ($esPublico) {
            return true;
        }
        $roles = $this->parseRoleIds($roles);
        if (empty($roles)) {
            return true;
        }
        $ins = mysqli_prepare($this->conn, "INSERT INTO documentos_roles (id_documento, id_rol, created_by) VALUES (?,?,?)");
        if (!$ins) {
            return false;
        }
        foreach ($roles as $rid) {
            $rid = intval($rid);
            mysqli_stmt_bind_param($ins, "iii", $docId, $rid, $userId);
            mysqli_stmt_execute($ins);
        }
        mysqli_stmt_close($ins);
        return true;
    }

    private function documentoVisiblePorAcl($docId, $rolId)
    {
        if (intval($rolId) === 1) {
            return true;
        }
        $docId = intval($docId);
        $rolId = intval($rolId);
        $stmt = mysqli_prepare($this->conn, "SELECT es_publico FROM documentos WHERE id_documento=? LIMIT 1");
        if (!$stmt) {
            return false;
        }
        mysqli_stmt_bind_param($stmt, "i", $docId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if (!$row) {
            return false;
        }
        if (intval($row['es_publico'] ?? 0) === 1) {
            return true;
        }
        $st2 = mysqli_prepare($this->conn, "SELECT 1 FROM documentos_roles WHERE id_documento=? AND id_rol=? LIMIT 1");
        if (!$st2) {
            return false;
        }
        mysqli_stmt_bind_param($st2, "ii", $docId, $rolId);
        mysqli_stmt_execute($st2);
        $r2 = mysqli_stmt_get_result($st2);
        $ok = ($r2 && mysqli_fetch_row($r2));
        mysqli_stmt_close($st2);
        return (bool)$ok;
    }

    private function documentoVisibleHybrid($docId, $rolId)
    {
        $rolId = intval($rolId);
        if ($rolId === 1) {
            return true;
        }
        if ($this->aclDisponible()) {
            return $this->documentoVisiblePorAcl($docId, $rolId);
        }
        return true;
    }

    private function obtenerDocIdsAsignadosRol($rolId)
    {
        $out = [];
        if (!$this->aclDisponible()) {
            return $out;
        }
        if (!is_numeric($rolId) || intval($rolId) <= 0) {
            return $out;
        }
        $rolId = intval($rolId);
        $stmt = mysqli_prepare($this->conn, "SELECT id_documento FROM documentos_roles WHERE id_rol=?");
        if (!$stmt) {
            return $out;
        }
        mysqli_stmt_bind_param($stmt, "i", $rolId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        while ($res && ($row = mysqli_fetch_assoc($res))) {
            $id = intval($row['id_documento'] ?? 0);
            if ($id > 0) {
                $out[$id] = true;
            }
        }
        mysqli_stmt_close($stmt);
        return $out;
    }

    public function procesarPeticion()
    {
        if (!$this->requireAuthentication()) {
            return;
        }

        $accion = isset($_POST['accion']) ? $_POST['accion'] : ($_GET['accion'] ?? '');
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        if ($method !== 'POST' && $accion !== 'descargar') {
            $this->bitacora->registrarEvento('DOCUMENTOS_PETICION', 'denegado', [
                'tipo_recurso' => 'documento',
                'descripcion' => 'Método no permitido'
            ]);
            $this->sendErrorResponse('Método no permitido', 405, 'METHOD_NOT_ALLOWED');
            return;
        }
        if ($accion === '') {
            $this->bitacora->registrarEvento('DOCUMENTOS_PETICION', 'denegado', [
                'tipo_recurso' => 'documento',
                'descripcion' => 'Acción no especificada'
            ]);
            $this->sendErrorResponse('Acción no especificada', 400, 'INVALID_REQUEST');
            return;
        }

        try {
            switch ($accion) {
                case 'listar':
                    $this->listar();
                    break;
                case 'catalogos':
                    $this->catalogos();
                    break;
                case 'crear':
                    $this->crear();
                    break;
                case 'actualizar':
                    $this->actualizar();
                    break;
                case 'eliminar':
                    $this->eliminar();
                    break;
                case 'subir_version':
                    $this->subirVersion();
                    break;
                case 'listar_versiones':
                    $this->listarVersiones();
                    break;
                case 'descargar':
                    $this->descargar();
                    break;
                case 'registrar_preview':
                    $this->registrarPreview();
                    break;
                case 'reseed':
                    $this->reseed();
                    break;
                case 'restaurar':
                    $this->restaurar();
                    break;
                case 'diagnostico_usuario_docs':
                    $this->diagnosticoUsuarioDocs();
                    break;
                case 'obtener_acl':
                    $this->obtenerAcl();
                    break;
                default:
                    $this->bitacora->registrarEvento('DOCUMENTOS_PETICION', 'denegado', [
                        'tipo_recurso' => 'documento',
                        'descripcion' => 'Acción no válida'
                    ]);
                    $this->sendErrorResponse('Acción no válida', 400, 'INVALID_ACTION');
                    break;
            }
        } catch (Exception $e) {
            error_log('Error en DocumentosController: ' . $e->getMessage());
            $this->bitacora->registrarEvento('DOCUMENTOS_PETICION', 'error', [
                'tipo_recurso' => 'documento',
                'descripcion' => 'Excepción procesando petición'
            ]);
            $this->sendErrorResponse('Error interno del servidor', 500, 'SERVER_ERROR');
        }
    }

    private function procesarVencimientos()
    {
        try {
            // 1. Obtener ID de estado Vencido
            $idVencido = $this->model->obtenerIdEstadoPorNombre('vencido');
            if (!$idVencido) return;

            // 2. Obtener documentos pendientes de vencer
            $docs = $this->model->listarDocumentosVencidosPendientes($idVencido);

            foreach ($docs as $doc) {
                $id = intval($doc['id_documento']);

                // 3. Actualizar estado en BD
                if ($this->model->actualizarEstadoDocumento($id, $idVencido)) {
                    // 4. Mover archivo físico
                    $this->moverArchivoAVencido($id, $doc);

                    // 5. Bitácora
                    $this->bitacora->registrarEvento('DOCUMENTOS_VENCIMIENTO_AUTO', 'exito', [
                        'tipo_recurso' => 'documento',
                        'id_recurso' => $id,
                        'descripcion' => 'Documento marcado como vencido automáticamente'
                    ]);
                }
            }
        } catch (Exception $e) {
            error_log("Error en procesarVencimientos: " . $e->getMessage());
        }
    }

    private function moverArchivoAVencido($id, $doc)
    {
        if (empty($doc['ruta_fisica'])) return;

        $yyyy = date('Y');
        $mm = date('m');
        $tipoId = intval($doc['id_tipo'] ?? 0);

        // Asegurar que exista la constante o usar fallback
        $baseVencidos = defined('STORAGE_VENCIDOS_PATH') ? STORAGE_VENCIDOS_PATH : (ROOT_PATH . '/storage/documentos_vencidos');

        $vencDir = $baseVencidos . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id;

        if (!is_dir($vencDir)) {
            @mkdir($vencDir, 0755, true);
        }

        $srcAbs = ROOT_PATH . '/' . ltrim($doc['ruta_fisica'], '/');
        $filename = basename($doc['ruta_fisica']);
        $dstAbs = $vencDir . '/' . $filename;

        if (file_exists($srcAbs)) {
            if (@rename($srcAbs, $dstAbs)) {
                $vencRel = 'storage/documentos_vencidos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id . '/' . $filename;
                $this->model->actualizarRutaPostCreacion($id, $vencRel);
            }
        }
    }

    private function listar()
    {
        // Procesar vencimientos antes de listar
        $this->procesarVencimientos();
        if (method_exists($this->model, 'migrarPermisosDescargaDefault')) {
            $this->model->migrarPermisosDescargaDefault();
        }

        // Obtener datos de sesión estandarizados
        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $userId = $_SESSION['user_id'] ?? $_SESSION['user_data']['id_usuario'] ?? 0;

        $isAdmin = (intval($rolId) === 1 || strtolower($nombreRol) === 'administrador');
        $rolIdInt = $rolId !== null ? intval($rolId) : null;

        if ($this->aclDisponible()) {
            if ($isAdmin) {
                $data = $this->model->listarDocumentosAcl();
            } else {
                $data = $rolIdInt !== null ? $this->model->listarDocumentosVisiblesAcl($rolIdInt) : [];
            }
        } else {
            $data = $this->model->listarDocumentos();
        }

        // Obtener IDs de documentos vistos por el usuario actual
        $vistos = [];
        if ($userId > 0) {
            $vistos = $this->getVistosIds($userId);
        }

        if (is_array($data)) {
            $data = array_values(array_filter($data, function ($d) use ($isAdmin) {
                $estadoNombre = strtolower(trim($d['estado'] ?? ''));
                if (!$isAdmin && ($estadoNombre === 'eliminado' || $estadoNombre === 'vencido' || $estadoNombre === 'desactivado')) {
                    return false;
                }
                return true;
            }));
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_LISTAR', 'exito', [
            'tipo_recurso' => 'documento',
            'cantidad' => is_array($data) ? count($data) : null
        ]);

        $this->sendSuccessResponse(['docs' => $data, 'vistos' => $vistos]);
    }

    private function getVistosIds($userId)
    {
        $ids = [];
        $sql = "SELECT DISTINCT id_recurso 
                FROM core_bitacora_eventos 
                WHERE id_usuario = ? 
                  AND accion IN ('DOCUMENTOS_VER', 'DOCUMENTOS_DESCARGAR', 'DOCUMENTOS_PREVISUALIZAR', 'DOCUMENTO_VER', 'DOCUMENTO_DESCARGAR', 'DOCUMENTO_PREVISUALIZAR') 
                  AND estado_evento = 'exito'
                  AND id_recurso IS NOT NULL";

        $stmt = mysqli_prepare($this->conn, $sql);
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $userId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            while ($row = mysqli_fetch_assoc($res)) {
                $ids[] = intval($row['id_recurso']);
            }
            mysqli_stmt_close($stmt);
        }
        return $ids;
    }

    private function diagnosticoUsuarioDocs()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $targetUserId = isset($_POST['usuario_id']) ? intval($_POST['usuario_id']) : 0;
        $sessionUser = $_SESSION['user_data'] ?? [];
        $sessionIsAdmin = (intval($sessionUser['rol_id'] ?? 0) === 1) || (strtolower($sessionUser['nombre_rol'] ?? '') === 'administrador');
        if (!$sessionIsAdmin && $targetUserId > 0 && intval($_SESSION['user_id'] ?? 0) !== $targetUserId) {
            $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
            return;
        }
        if ($targetUserId <= 0) {
            $targetUserId = intval($_SESSION['user_id'] ?? 0);
        }
        if ($targetUserId <= 0) {
            $this->sendErrorResponse('Usuario inválido', 400, 'INVALID_USER');
            return;
        }

        // Obtener rol del usuario objetivo
        $rid = null;
        $rname = null;
        $isAdmin = false;
        $overrideRid = isset($_POST['rol_id']) ? intval($_POST['rol_id']) : 0;
        $stmt = mysqli_prepare($this->conn, "SELECT r.id_rol, r.nombre FROM core_usuarios_roles ur JOIN core_roles r ON r.id_rol=ur.id_rol WHERE ur.id_usuario=? LIMIT 1");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "i", $targetUserId);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $row = $res ? mysqli_fetch_assoc($res) : null;
            mysqli_stmt_close($stmt);
            if ($row) {
                $rid = intval($row['id_rol']);
                $rname = (string)$row['nombre'];
            }
        }
        if ($rid === null && $overrideRid > 0) {
            $rid = $overrideRid;
            $rstmt = mysqli_prepare($this->conn, "SELECT nombre FROM core_roles WHERE id_rol=? LIMIT 1");
            if ($rstmt) {
                mysqli_stmt_bind_param($rstmt, "i", $rid);
                mysqli_stmt_execute($rstmt);
                $rres = mysqli_stmt_get_result($rstmt);
                $rrow = $rres ? mysqli_fetch_assoc($rres) : null;
                mysqli_stmt_close($rstmt);
                if ($rrow) {
                    $rname = (string)$rrow['nombre'];
                }
            }
        }
        $isAdmin = ($rid === 1) || (strtolower($rname) === 'administrador');
        if ($rid === null) {
            $this->sendErrorResponse('Rol no asignado', 400, 'ROLE_NOT_ASSIGNED');
            return;
        }

        // Listar documentos base
        $docs = $this->aclDisponible() ? $this->model->listarDocumentosAcl() : $this->model->listarDocumentos();
        $visible = [];
        $denegados = [];
        $docIdsAclRol = (!$isAdmin && $this->aclDisponible()) ? $this->obtenerDocIdsAsignadosRol($rid) : [];
        $parseVis = function ($raw) {
            $roles = [];
            if ($raw === null || $raw === '') return $roles;
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                foreach ($decoded as $x) {
                    if (is_numeric($x)) $roles[] = intval($x);
                }
                return $roles;
            }
            $parts = preg_split('/[\s,;]+/', (string)$raw);
            foreach ($parts as $p) {
                if (preg_match('/^\d+$/', $p)) $roles[] = intval($p);
            }
            return $roles;
        };
        foreach ($docs as $d) {
            $estado = strtolower(trim($d['estado'] ?? ''));
            $docId = intval($d['id_documento']);
            if (!$isAdmin && ($estado === 'eliminado' || $estado === 'vencido' || $estado === 'desactivado')) {
                $denegados[] = ['id' => $docId, 'motivo' => 'estado_' . $estado, 'nombre' => $d['nombre_original']];
                continue;
            }
            if ($this->aclDisponible()) {
                if ($isAdmin) {
                    $visible[] = ['id' => $docId, 'motivo' => 'admin', 'nombre' => $d['nombre_original']];
                    continue;
                }
                $esPublico = intval($d['es_publico'] ?? 0) === 1;
                if ($esPublico) {
                    $visible[] = ['id' => $docId, 'motivo' => 'acl_publico', 'nombre' => $d['nombre_original']];
                    continue;
                }
                if (isset($docIdsAclRol[$docId])) {
                    $visible[] = ['id' => $docId, 'motivo' => 'acl_rol', 'nombre' => $d['nombre_original']];
                    continue;
                }
                $denegados[] = ['id' => $docId, 'motivo' => 'acl_privado', 'nombre' => $d['nombre_original']];
                continue;
            }

            // Sin ACL: ocultar para no admin; admin ve todo
            if ($isAdmin) {
                $visible[] = ['id' => $docId, 'motivo' => 'admin', 'nombre' => $d['nombre_original']];
            } else {
                // Sin ACL, asumimos visible o denegado?
                // Si ACL no disponible, documentoVisibleHybrid retorna true, asi que aqui deberiamos marcar visible si no hay ACL
                if (!$this->aclDisponible()) {
                    $visible[] = ['id' => $docId, 'motivo' => 'legacy_public', 'nombre' => $d['nombre_original']];
                } else {
                    $denegados[] = ['id' => $docId, 'motivo' => 'acl_privado', 'nombre' => $d['nombre_original']];
                }
            }
        }
        $this->sendSuccessResponse([
            'usuario_id' => $targetUserId,
            'rol_id' => $rid,
            'rol_nombre' => $rname,
            'resumen' => ['visibles' => count($visible), 'denegados' => count($denegados)],
            'visibles' => $visible,
            'denegados' => $denegados
        ], 'Diagnóstico de visibilidad generado');
    }

    private function obtenerAcl()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        if (!$this->aclDisponible()) {
            $this->sendSuccessResponse(['acl_disponible' => false]);
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        if ($id <= 0 || !$this->documentoExiste($id)) {
            $this->sendErrorResponse('Documento inválido', 400, 'INVALID_DOCUMENTO');
            return;
        }
        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $isAdmin = (intval($rolId) === 1 || strtolower($nombreRol) === 'administrador');
        if (!$isAdmin) {
            $rolIdInt = $rolId !== null ? intval($rolId) : null;
            if ($rolIdInt === null || !$this->documentoVisiblePorAcl($id, $rolIdInt)) {
                $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
                return;
            }
        }
        $stmt = mysqli_prepare($this->conn, "SELECT es_publico FROM documentos WHERE id_documento=? LIMIT 1");
        if (!$stmt) {
            $this->sendErrorResponse('Error de BD', 500, 'DB_ERROR');
            return;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if (!$row) {
            $this->sendErrorResponse('Documento no encontrado', 404, 'NOT_FOUND');
            return;
        }
        $roles = [];
        $st2 = mysqli_prepare($this->conn, "SELECT id_rol FROM documentos_roles WHERE id_documento=? ORDER BY id_rol");
        if ($st2) {
            mysqli_stmt_bind_param($st2, "i", $id);
            mysqli_stmt_execute($st2);
            $r2 = mysqli_stmt_get_result($st2);
            while ($r2 && ($r = mysqli_fetch_assoc($r2))) {
                $roles[] = intval($r['id_rol']);
            }
            mysqli_stmt_close($st2);
        }
        $this->sendSuccessResponse([
            'acl_disponible' => true,
            'es_publico' => intval($row['es_publico'] ?? 0),
            'roles' => $roles
        ]);
    }

    private function catalogos()
    {
        $tipos = $this->model->listarTipos();
        $estados = $this->model->listarEstados();
        $this->bitacora->registrarEvento('DOCUMENTOS_CATALOGOS', 'exito', [
            'tipo_recurso' => 'documento',
            'tipos' => is_array($tipos) ? count($tipos) : null,
            'estados' => is_array($estados) ? count($estados) : null,
        ]);
        $this->sendSuccessResponse([
            'tipos' => $tipos,
            'estados' => $estados,
            'carpetas' => $this->listarCarpetasCatalogo(),
            'roles' => $this->listarRolesCatalogo()
        ]);
    }

    private function listarCarpetasCatalogo()
    {
        $rows = [];
        $res = mysqli_query($this->conn, "SELECT id_carpeta, nombre, parent_id FROM documentos_carpetas WHERE activo = 1 ORDER BY nombre");
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = [
                    'id_carpeta' => intval($row['id_carpeta']),
                    'nombre' => (string)$row['nombre'],
                    'parent_id' => $row['parent_id'] // can be null
                ];
            }
        }
        return $rows;
    }

    private function listarRolesCatalogo()
    {
        $roles = [];
        $sql = "SELECT id AS id_rol, nombre FROM core_roles WHERE estatus='A' ORDER BY nombre";
        $res = mysqli_query($this->conn, $sql);
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $roles[] = ['id_rol' => intval($row['id_rol']), 'nombre' => (string)$row['nombre']];
            }
        }
        return $roles;
    }



    private function crear()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $upload = $this->processDocumentoUpload();
        if (!$upload['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => $upload['error']]);
            $this->sendErrorResponse($upload['error'], $upload['http'] ?? 400, 'VALIDATION_ERROR');
            return;
        }

        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $isAdmin = (intval($rolId) === 1 || strtolower((string)$nombreRol) === 'administrador');

        $esPublico = isset($_POST['es_publico']) && intval($_POST['es_publico']) === 1;
        $rolesVisibles = $this->parseRoleIds($_POST['roles'] ?? null);
        if ($this->aclDisponible() && !$esPublico && empty($rolesVisibles)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => 'Debe asignar al menos un rol o marcar público']);
            $this->sendErrorResponse('Debe asignar al menos un rol o marcar el documento como público', 409, 'REQUIRES_ROLE_OR_PUBLIC');
            return;
        }

        $destacado = $isAdmin && isset($_POST['destacado']) && intval($_POST['destacado']) === 1;
        $comunicado = $isAdmin && isset($_POST['comunicado']) && intval($_POST['comunicado']) === 1;
        $idCarpeta = isset($_POST['id_carpeta']) ? intval($_POST['id_carpeta']) : 0;
        $idCarpeta = $idCarpeta > 0 ? $idCarpeta : null;
        if ($idCarpeta !== null && !$this->carpetaExiste($idCarpeta)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => 'Carpeta inválida']);
            $this->sendErrorResponse('Carpeta inválida', 400, 'INVALID_CARPETA');
            return;
        }

        $payload = [
            'nombre_original' => trim($_POST['nombre_original'] ?? ($upload['original'] ?? '')),
            'nombre_portal'   => trim($_POST['nombre_portal'] ?? ''),
            'nombre_fisico'   => $upload['filename'] ?? '',
            'descripcion'     => trim($_POST['descripcion'] ?? ''),
            'version'         => trim($_POST['version'] ?? '1.0'),
            'fecha_vigencia'  => trim($_POST['fecha_vigencia'] ?? ''),
            'ruta_fisica'     => $upload['ruta'] ?? '',
            'id_usuario_alta' => intval($_SESSION['user_id'] ?? 0),
            'permisos'        => $_POST['permisos'] ?? null,
            'destacado'       => $destacado ? 1 : 0,
            'comunicado'      => $comunicado ? 1 : 0,
            'excluir_dashboard' => 0,
            'id_tipo'         => isset($_POST['id_tipo']) ? intval($_POST['id_tipo']) : null,
            'id_estado'       => isset($_POST['id_estado']) ? intval($_POST['id_estado']) : null,
            'id_carpeta'      => $idCarpeta
        ];
        if (!$this->tipoExiste($payload['id_tipo'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => 'Tipo inválido']);
            $this->sendErrorResponse('Tipo inválido', 400, 'INVALID_TIPO');
            return;
        }
        if (!$this->estadoExiste($payload['id_estado'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => 'Estado inválido']);
            $this->sendErrorResponse('Estado inválido', 400, 'INVALID_ESTADO');
            return;
        }
        $res = $this->model->crearDocumento($payload);
        if (!$res['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'denegado', ['tipo_recurso' => 'documento', 'descripcion' => $res['message']]);
            $this->sendErrorResponse($res['message'], $res['http'] ?? 400, $res['code'] ?? 'INVALID_DATA');
            return;
        }
        $newId = $res['id'] ?? null;
        if ($newId) {
            $yyyy = date('Y');
            $mm = date('m');
            $tipoId = intval($payload['id_tipo']);
            $finalDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId;
            if (!is_dir($finalDir)) {
                @mkdir($finalDir, 0755, true);
            }
            $srcAbs = ROOT_PATH . '/' . $upload['ruta'];
            $filename = $upload['filename'];
            $dstAbs = $finalDir . '/' . $filename;
            if (@rename($srcAbs, $dstAbs)) {
                $finalRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId . '/' . $filename;
                $this->model->actualizarRutaPostCreacion($newId, $finalRel);
            }

            if ($this->aclDisponible()) {
                $userId = intval($_SESSION['user_id'] ?? 0);
                $this->actualizarAclDocumento($newId, $esPublico, $rolesVisibles, $userId);
            }
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_CREAR', 'exito', ['tipo_recurso' => 'documento', 'id_recurso' => $res['id'] ?? null]);
        $this->sendSuccessResponse(['id' => $res['id']], 'Documento creado exitosamente');
    }

    private function actualizar()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        $docPrev = $this->model->obtenerDocumento($id);

        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $isAdmin = (intval($rolId) === 1 || strtolower((string)$nombreRol) === 'administrador');

        $destacado = $isAdmin ? (isset($_POST['destacado']) && intval($_POST['destacado']) === 1) : (intval($docPrev['destacado'] ?? 0) === 1);
        $comunicado = $isAdmin ? (isset($_POST['comunicado']) && intval($_POST['comunicado']) === 1) : (intval($docPrev['comunicado'] ?? 0) === 1);

        $idCarpeta = isset($_POST['id_carpeta']) ? intval($_POST['id_carpeta']) : 0;
        $idCarpeta = $idCarpeta > 0 ? $idCarpeta : null;
        if ($idCarpeta !== null && !$this->carpetaExiste($idCarpeta)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Carpeta inválida']);
            $this->sendErrorResponse('Carpeta inválida', 400, 'INVALID_CARPETA');
            return;
        }

        $payload = [
            'nombre_original' => trim($_POST['nombre_original'] ?? ''),
            'nombre_portal'   => trim($_POST['nombre_portal'] ?? ''),
            'descripcion'     => trim($_POST['descripcion'] ?? ''),
            'version'         => trim($_POST['version'] ?? ''),
            'fecha_vigencia'  => trim($_POST['fecha_vigencia'] ?? ''),
            'destacado'       => $destacado ? 1 : 0,
            'comunicado'      => $comunicado ? 1 : 0,
            'excluir_dashboard' => 0,
            'id_tipo'         => isset($_POST['id_tipo']) ? intval($_POST['id_tipo']) : null,
            'id_estado'       => isset($_POST['id_estado']) ? intval($_POST['id_estado']) : null,
            'permisos'        => $_POST['permisos'] ?? null,
            'id_carpeta'      => $idCarpeta
        ];
        if (!$this->documentoExiste($id)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Documento inválido']);
            $this->sendErrorResponse('Documento inválido', 400, 'INVALID_DOCUMENTO');
            return;
        }
        if (!$this->tipoExiste($payload['id_tipo'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Tipo inválido']);
            $this->sendErrorResponse('Tipo inválido', 400, 'INVALID_TIPO');
            return;
        }
        if (!$this->estadoExiste($payload['id_estado'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Estado inválido']);
            $this->sendErrorResponse('Estado inválido', 400, 'INVALID_ESTADO');
            return;
        }

        $actualizarAcl = $this->aclDisponible() && (array_key_exists('es_publico', $_POST) || array_key_exists('roles', $_POST));
        $esPublico = isset($_POST['es_publico']) && intval($_POST['es_publico']) === 1;
        $rolesVisibles = $this->parseRoleIds($_POST['roles'] ?? null);
        if ($actualizarAcl && !$esPublico && empty($rolesVisibles)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Debe asignar al menos un rol o marcar público']);
            $this->sendErrorResponse('Debe asignar al menos un rol o marcar el documento como público', 409, 'REQUIRES_ROLE_OR_PUBLIC');
            return;
        }

        $res = $this->model->actualizarDocumento($id, $payload);
        if (!$res['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => $res['message']]);
            $this->sendErrorResponse($res['message'], $res['http'] ?? 400, $res['code'] ?? 'INVALID_DATA');
            return;
        }
        if ($actualizarAcl) {
            $userId = intval($_SESSION['user_id'] ?? 0);
            $this->actualizarAclDocumento($id, $esPublico, $rolesVisibles, $userId);
        }

        $this->bitacora->registrarEvento('DOCUMENTOS_ACTUALIZAR', 'exito', ['tipo_recurso' => 'documento', 'id_recurso' => $id]);
        $nuevoEstadoNombre = $this->model->obtenerEstadoNombrePorId($payload['id_estado']);
        if ($docPrev && !empty($docPrev['ruta_fisica']) && is_string($nuevoEstadoNombre) && strtolower($nuevoEstadoNombre) === 'vencido') {
            $yyyy = date('Y');
            $mm = date('m');
            $tipoId = intval($payload['id_tipo'] ?? $docPrev['id_tipo'] ?? 0);
            $vencDir = STORAGE_VENCIDOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id;
            if (!is_dir($vencDir)) {
                @mkdir($vencDir, 0755, true);
            }
            $srcAbs = ROOT_PATH . '/' . ltrim($docPrev['ruta_fisica'], '/');
            $filename = basename($docPrev['ruta_fisica']);
            $dstAbs = $vencDir . '/' . $filename;
            if (@rename($srcAbs, $dstAbs)) {
                $vencRel = 'storage/documentos_vencidos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id . '/' . $filename;
                $this->model->actualizarRutaPostCreacion($id, $vencRel);
            }
        }
        $this->sendSuccessResponse(null, 'Documento actualizado');
    }

    private function eliminar()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        $doc = $this->model->obtenerDocumento($id);
        $res = $this->model->eliminarDocumento($id);
        if (!$res['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_ELIMINAR', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => $res['message']]);
            $this->sendErrorResponse($res['message'], $res['http'] ?? 400, $res['code'] ?? 'INVALID_ID');
            return;
        }
        if ($doc && !empty($doc['ruta_fisica'])) {
            $yyyy = date('Y');
            $mm = date('m');
            $tipoId = intval($doc['id_tipo'] ?? 0);
            $elimDir = STORAGE_ELIMINADOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id;
            if (!is_dir($elimDir)) {
                @mkdir($elimDir, 0755, true);
            }
            $srcAbs = ROOT_PATH . '/' . ltrim($doc['ruta_fisica'], '/');
            $filename = basename($doc['ruta_fisica']);
            $dstAbs = $elimDir . '/' . $filename;
            if (@rename($srcAbs, $dstAbs)) {
                $elimRel = 'storage/documentos_eliminados/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id . '/' . $filename;
                $this->model->actualizarRutaPostCreacion($id, $elimRel);
            }
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_ELIMINAR', 'exito', ['tipo_recurso' => 'documento', 'id_recurso' => $id]);
        $this->sendSuccessResponse(null, 'Documento eliminado');
    }

    private function descargar()
    {
        $id = isset($_GET['id_documento']) ? intval($_GET['id_documento']) : (isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0);
        if ($id <= 0) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'ID inválido'
            ]);
            $this->sendErrorResponse('ID inválido', 400, 'INVALID_ID');
            return;
        }
        $stmt = mysqli_prepare($this->conn, "SELECT d.id_documento, d.ruta_fisica, d.permisos, e.nombre AS estado FROM documentos d LEFT JOIN documentos_estado e ON e.id_estado = d.id_estado WHERE d.id_documento=? LIMIT 1");
        if (!$stmt) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'error', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'Error de BD'
            ]);
            $this->sendErrorResponse('Error de BD', 500, 'DB_ERROR');
            return;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        if (!$row || empty($row['ruta_fisica'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'Documento no encontrado'
            ]);
            $this->sendErrorResponse('No encontrado', 404, 'NOT_FOUND');
            return;
        }
        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $isAdmin = (intval($rolId) === 1 || strtolower((string)$nombreRol) === 'administrador');
        $estadoNombre = strtolower(trim($row['estado'] ?? ''));
        if (!$isAdmin && ($estadoNombre === 'eliminado' || $estadoNombre === 'vencido')) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'No autorizado por estado'
            ]);
            $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
            return;
        }
        if (!$isAdmin) {
            $rolIdInt = intval($rolId);
            $okVis = $this->documentoVisibleHybrid($id, $rolIdInt);
            if (!$okVis) {
                $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                    'tipo_recurso' => 'documento',
                    'id_recurso' => $id,
                    'descripcion' => 'No autorizado'
                ]);
                $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
                return;
            }
        }
        $inline = isset($_GET['inline']) ? intval($_GET['inline']) : 0;
        $rawPerm = isset($row['permisos']) ? (string)$row['permisos'] : '';
        $allowDownload = true;
        if ($rawPerm !== '') {
            $p = json_decode($rawPerm, true);
            if (is_array($p) && array_key_exists('descarga', $p)) {
                $allowDownload = intval($p['descarga']) === 1;
            }
        }
        if (!$isAdmin && !$inline && !$allowDownload) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'Descarga no permitida'
            ]);
            $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
            return;
        }
        $abs = ROOT_PATH . '/' . ltrim($row['ruta_fisica'], '/');
        if (!is_file($abs)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'Archivo no encontrado'
            ]);
            $this->sendErrorResponse('Archivo no encontrado', 404, 'FILE_NOT_FOUND');
            return;
        }
        $filename = basename($abs);

        // Log solo si no es un rango parcial (para evitar spam de logs en video streaming)
        if (!isset($_SERVER['HTTP_RANGE'])) {
            $this->bitacora->registrarEvento('DOCUMENTOS_DESCARGAR', 'exito', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => $inline ? 'Vista previa (inline)' : 'Descarga'
            ]);
        }

        // Determinar MIME type con fallback manual para tipos comunes
        $ext = strtolower(pathinfo($abs, PATHINFO_EXTENSION));
        $mimes = [
            'mp4' => 'video/mp4',
            'webm' => 'video/webm',
            'ogg' => 'video/ogg',
            'mov' => 'video/quicktime',
            'm4v' => 'video/x-m4v',
            'pdf' => 'application/pdf',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            // Office
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls' => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'ppt' => 'application/vnd.ms-powerpoint',
            'pptx' => 'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            // Text
            'txt' => 'text/plain',
            'csv' => 'text/csv'
        ];
        $mime = $mimes[$ext] ?? (mime_content_type($abs) ?: 'application/octet-stream');

        if ($inline) {
            if (function_exists('header_remove')) {
                @header_remove('X-Frame-Options');
            }
            header('X-Frame-Options: SAMEORIGIN');
            header("Content-Security-Policy: frame-ancestors 'self'");
            header('Content-Disposition: inline; filename="' . $filename . '"');

            // Si es video, usar streaming con rangos
            if (strpos($mime, 'video/') === 0) {
                $this->streamFile($abs, $mime);
                return;
            }
        } else {
            header('Content-Disposition: attachment; filename="' . $filename . '"');
        }

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . filesize($abs));
        header("Accept-Ranges: bytes"); // Importante incluso para no-videos
        readfile($abs);
        exit;
    }

    private function streamFile($path, $mimeType)
    {
        $fileSize = filesize($path);
        $length = $fileSize;
        $start = 0;
        $end = $fileSize - 1;

        if (isset($_SERVER['HTTP_RANGE'])) {
            $c_start = $start;
            $c_end = $end;

            list(, $range) = explode('=', $_SERVER['HTTP_RANGE'], 2);
            if (strpos($range, ',') !== false) {
                header('HTTP/1.1 416 Requested Range Not Satisfiable');
                header("Content-Range: bytes $start-$end/$fileSize");
                exit;
            }
            if ($range == '-') {
                $c_start = $fileSize - substr($range, 1);
            } else {
                $range = explode('-', $range);
                $c_start = $range[0];
                $c_end = (isset($range[1]) && is_numeric($range[1])) ? $range[1] : $fileSize;
            }
            $c_end = ($c_end > $end) ? $end : $c_end;
            if ($c_start > $c_end || $c_start > $fileSize - 1 || $c_end >= $fileSize) {
                header('HTTP/1.1 416 Requested Range Not Satisfiable');
                header("Content-Range: bytes $start-$end/$fileSize");
                exit;
            }
            $start = $c_start;
            $end = $c_end;
            $length = $end - $start + 1;
            header('HTTP/1.1 206 Partial Content');
            header("Content-Range: bytes $start-$end/$fileSize");
        }

        header("Content-Type: $mimeType");
        header("Content-Length: $length");
        header("Accept-Ranges: bytes");
        header('Content-Disposition: inline; filename="' . basename($path) . '"');

        $fp = fopen($path, 'rb');
        fseek($fp, $start);
        $buffer = 1024 * 8;
        while (!feof($fp) && ($p = ftell($fp)) <= $end) {
            if ($p + $buffer > $end) {
                $buffer = $end - $p + 1;
            }
            set_time_limit(0);
            echo fread($fp, $buffer);
            flush();
        }
        fclose($fp);
        exit;
    }

    private function registrarPreview()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        if ($id <= 0 || !$this->documentoExiste($id)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_PREVISUALIZAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'ID inválido'
            ]);
            $this->sendErrorResponse('ID inválido', 400, 'INVALID_ID');
            return;
        }
        $stmt = mysqli_prepare($this->conn, "SELECT d.permisos, e.nombre AS estado FROM documentos d LEFT JOIN documentos_estado e ON e.id_estado = d.id_estado WHERE d.id_documento=? LIMIT 1");
        if (!$stmt) {
            $this->bitacora->registrarEvento('DOCUMENTOS_PREVISUALIZAR', 'error', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'Error de BD'
            ]);
            $this->sendErrorResponse('Error de BD', 500, 'DB_ERROR');
            return;
        }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        $rolId = $_SESSION['rol_id'] ?? $_SESSION['user_data']['rol_id'] ?? null;
        $nombreRol = $_SESSION['nombre_rol'] ?? $_SESSION['user_data']['nombre_rol'] ?? '';
        $isAdmin = (intval($rolId) === 1 || strtolower((string)$nombreRol) === 'administrador');
        $estadoNombre = strtolower(trim($row['estado'] ?? ''));
        if (!$isAdmin && ($estadoNombre === 'eliminado' || $estadoNombre === 'vencido')) {
            $this->bitacora->registrarEvento('DOCUMENTOS_PREVISUALIZAR', 'denegado', [
                'tipo_recurso' => 'documento',
                'id_recurso' => $id,
                'descripcion' => 'No autorizado por estado'
            ]);
            $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
            return;
        }
        if (!$isAdmin) {
            $rolIdInt = intval($rolId);
            $okVis = $this->documentoVisibleHybrid($id, $rolIdInt);
            if (!$okVis) {
                $this->bitacora->registrarEvento('DOCUMENTOS_PREVISUALIZAR', 'denegado', [
                    'tipo_recurso' => 'documento',
                    'id_recurso' => $id,
                    'descripcion' => 'No autorizado'
                ]);
                $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
                return;
            }
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_PREVISUALIZAR', 'exito', [
            'tipo_recurso' => 'documento',
            'id_recurso' => $id,
            'descripcion' => 'Vista previa abierta'
        ]);
        $this->sendSuccessResponse(null, 'Vista previa registrada');
    }

    private function reseed()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $rolId = $_SESSION['user_data']['rol_id'] ?? null;
        $isAdmin = (intval($rolId) === 1 || (isset($_SESSION['user_data']['nombre_rol']) && strtolower($_SESSION['user_data']['nombre_rol']) === 'administrador'));
        if (!$isAdmin) {
            $this->sendErrorResponse('No autorizado', 403, 'NOT_AUTHORIZED');
            return;
        }
        $yyyy = date('Y');
        $mm = date('m');
        $this->conn->autocommit(false);
        try {
            mysqli_query($this->conn, "DELETE FROM documentos_roles");
            mysqli_query($this->conn, "DELETE FROM documentos_versiones");
            mysqli_query($this->conn, "DELETE FROM documentos");
            $dirs = [STORAGE_DOCUMENTOS_PATH, STORAGE_ELIMINADOS_PATH, STORAGE_VENCIDOS_PATH];
            foreach ($dirs as $dir) {
                $this->borrarDirectorio($dir);
                @mkdir($dir, 0755, true);
            }

            $tipos = $this->model->listarTipos();
            $estadoActivoId = $this->model->obtenerEstadoIdPorNombre('Activo');
            if (!$estadoActivoId) {
                $estadoActivoId = 1;
            }

            $carps = [];
            $rs = mysqli_query($this->conn, "SELECT id_carpeta, nombre FROM documentos_carpetas WHERE activo=1 ORDER BY nombre");
            if (!$rs) {
                $rs = mysqli_query($this->conn, "SELECT id_carpeta, nombre FROM documentos_carpetas ORDER BY nombre");
            }
            while ($rs && ($row = mysqli_fetch_assoc($rs))) {
                $carps[] = $row;
            }


            $exts = ['pdf', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'txt', 'jpg', 'png', 'mp4'];
            $usuario = intval($_SESSION['user_id'] ?? 1);

            foreach ($carps as $carp) {
                foreach ($tipos as $tipo) {
                    for ($i = 0; $i < 5; $i++) {
                        $ext = $exts[$i % count($exts)];
                        $nombre = 'Demo ' . ($tipo['nombre'] ?? ('Tipo' . $tipo['id_tipo'])) . ' - ' . ($carp['nombre'] ?? ('Carpeta' . $carp['id_carpeta'])) . ' #' . ($i + 1);
                        $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', $nombre);
                        $filename = $safeBase . '_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
                        $tipoId = intval($tipo['id_tipo']);
                        $baseDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId;
                        if (!is_dir($baseDir)) {
                            @mkdir($baseDir, 0755, true);
                        }
                        $provRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $filename;
                        $payload = [
                            'nombre_original' => $nombre,
                            'nombre_fisico'   => $filename,
                            'descripcion'     => 'Documento de prueba',
                            'version'         => '1.0',
                            'fecha_vigencia'  => date('Y-m-d', strtotime('+180 days')),
                            'ruta_fisica'     => $provRel,
                            'id_usuario_alta' => $usuario,
                            'permisos'        => null,
                            'id_tipo'         => $tipoId,
                            'id_estado'       => $estadoActivoId,
                            'id_carpeta'      => intval($carp['id_carpeta'])
                        ];
                        $res = $this->model->crearDocumento($payload);
                        if (!$res || !$res['success'] || empty($res['id'])) {
                            throw new Exception('Error al crear documento');
                        }
                        $newId = intval($res['id']);
                        $finalDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId;
                        if (!is_dir($finalDir)) {
                            @mkdir($finalDir, 0755, true);
                        }
                        $finalRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $newId . '/' . $filename;
                        $finalAbs = ROOT_PATH . '/' . $finalRel;
                        $dir = dirname($finalAbs);
                        if (!is_dir($dir)) {
                            @mkdir($dir, 0755, true);
                        }
                        $this->crearArchivoDemo($finalAbs, $ext);
                        $this->model->actualizarRutaPostCreacion($newId, $finalRel);
                    }
                }
            }

            $this->conn->commit();
            $this->bitacora->registrarEvento('DOCUMENTOS_RESEED', 'exito', ['tipo_recurso' => 'documento', 'descripcion' => 'Dataset de prueba generado']);
            $this->sendSuccessResponse(['ok' => true], 'Datos de prueba generados');
        } catch (Exception $e) {
            $this->conn->rollback();
            $this->bitacora->registrarEvento('DOCUMENTOS_RESEED', 'error', ['tipo_recurso' => 'documento', 'descripcion' => 'Error generando dataset']);
            $this->sendErrorResponse('Error al generar datos de prueba', 500, 'SERVER_ERROR');
        }
    }

    private function crearArchivoDemo($abs, $ext)
    {
        $data = '';
        if ($ext === 'pdf') {
            $data = "%PDF-1.4\n% demo\n1 0 obj<<>>endobj\ntrailer<<>>\n%%EOF";
        } elseif (in_array($ext, ['jpg', 'jpeg'])) {
            $data = "\xFF\xD8\xFF\xE0demo";
        } elseif ($ext === 'png') {
            $data = "\x89PNG\r\n\x1A\n";
        } elseif ($ext === 'txt') {
            $data = "Documento de prueba";
        } elseif ($ext === 'mp4') {
            $data = str_repeat("\0", 1024);
        } else {
            $data = "Contenido de prueba";
        }
        @file_put_contents($abs, $data);
    }

    private function borrarDirectorio($dir)
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') continue;
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->borrarDirectorio($path);
                @rmdir($path);
            } else {
                @unlink($path);
            }
        }
    }

    private function listarVersiones()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        if ($id <= 0) {
            $this->sendErrorResponse('ID inválido', 400, 'INVALID_ID');
            return;
        }
        $data = $this->model->listarVersiones($id);
        $this->bitacora->registrarEvento('DOCUMENTOS_LISTAR_VERSIONES', 'exito', [
            'tipo_recurso' => 'documento',
            'id_recurso' => $id,
            'cantidad' => is_array($data) ? count($data) : null
        ]);
        $this->sendSuccessResponse($data);
    }

    private function subirVersion()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        $version = trim($_POST['version'] ?? '');
        $usuario = intval($_SESSION['user_id'] ?? 0);
        if (!$this->documentoExiste($id)) {
            $this->bitacora->registrarEvento('DOCUMENTOS_SUBIR_VERSION', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Documento inválido']);
            $this->sendErrorResponse('Documento inválido', 400, 'INVALID_DOCUMENTO');
            return;
        }
        if ($version === '') {
            $this->bitacora->registrarEvento('DOCUMENTOS_SUBIR_VERSION', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => 'Versión requerida']);
            $this->sendErrorResponse('Versión requerida', 400, 'REQUIRED_FIELD');
            return;
        }
        $upload = $this->processDocumentoUpload(true);
        if (!$upload['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_SUBIR_VERSION', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => $upload['error']]);
            $this->sendErrorResponse($upload['error'], $upload['http'] ?? 400, 'VALIDATION_ERROR');
            return;
        }
        $res = $this->model->subirVersion($id, $version, $upload['ruta'], $usuario);
        if (!$res['success']) {
            $this->bitacora->registrarEvento('DOCUMENTOS_SUBIR_VERSION', 'denegado', ['tipo_recurso' => 'documento', 'id_recurso' => $id, 'descripcion' => $res['message']]);
            $this->sendErrorResponse($res['message'], $res['http'] ?? 400, $res['code'] ?? 'INVALID_DATA');
            return;
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_SUBIR_VERSION', 'exito', ['tipo_recurso' => 'documento', 'id_recurso' => $id]);
        $this->sendSuccessResponse(null, 'Versión registrada');
    }

    private function processDocumentoUpload($isVersion = false)
    {
        $key = 'archivo';
        if (!isset($_FILES[$key])) {
            return ['success' => false, 'error' => 'Archivo no proporcionado', 'http' => 400];
        }
        $file = $_FILES[$key];
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'error' => 'Error al subir archivo', 'http' => 400];
        }
        $allowed = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-excel',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'text/plain',
            'image/jpeg',
            'image/png',
            'video/mp4',
            'video/mpeg',
            'video/quicktime',
            'video/webm'
        ];
        if (!in_array($file['type'], $allowed)) {
            return ['success' => false, 'error' => 'Tipo de archivo no permitido', 'http' => 400];
        }
        // if ($file['size'] > 10 * 1024 * 1024) {
        //     return ['success'=>false,'error'=>'El archivo supera 10MB','http'=>400];
        // }
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $safeBase = preg_replace('/[^a-zA-Z0-9_\-]/', '_', pathinfo($file['name'], PATHINFO_FILENAME));
        $unique = $safeBase . '_' . date('YmdHis') . '_' . mt_rand(1000, 9999) . '.' . $ext;
        $yyyy = date('Y');
        $mm = date('m');
        $tipoId = isset($_POST['id_tipo']) ? intval($_POST['id_tipo']) : (isset($_POST['id_tipo_documento']) ? intval($_POST['id_tipo_documento']) : 0);
        $docId = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        if ($isVersion && $docId > 0) {
            $docInfo = $this->model->obtenerDocumento($docId);
            if ($docInfo && isset($docInfo['id_tipo'])) {
                $tipoId = intval($docInfo['id_tipo']);
            }
        }
        $baseDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId;
        if ($isVersion && $docId > 0) {
            $baseDir .= '/' . $docId;
        }
        if (!is_dir($baseDir)) {
            @mkdir($baseDir, 0755, true);
        }
        $uploadPath = $baseDir . '/' . $unique;
        $relative = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . ($isVersion && $docId > 0 ? ('/' . $docId) : '') . '/' . $unique;
        $dir = dirname($uploadPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        if (!move_uploaded_file($file['tmp_name'], $uploadPath)) {
            return ['success' => false, 'error' => 'No se pudo guardar el archivo', 'http' => 500];
        }
        return [
            'success' => true,
            'filename' => $unique,
            'ruta' => $relative,
            'original' => $file['name']
        ];
    }

    private function restaurar()
    {
        if (!$this->validateHttpMethod('POST')) {
            return;
        }
        $id = isset($_POST['id_documento']) ? intval($_POST['id_documento']) : 0;
        if ($id <= 0 || !$this->documentoExiste($id)) {
            $this->sendErrorResponse('ID inválido', 400, 'INVALID_ID');
            return;
        }
        $doc = $this->model->obtenerDocumento($id);
        if (!$doc || empty($doc['ruta_fisica'])) {
            $this->sendErrorResponse('No encontrado', 404, 'NOT_FOUND');
            return;
        }
        $yyyy = date('Y');
        $mm = date('m');
        $tipoId = intval($doc['id_tipo'] ?? 0);
        $dstDir = STORAGE_DOCUMENTOS_PATH . '/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id;
        if (!is_dir($dstDir)) {
            @mkdir($dstDir, 0755, true);
        }
        $srcAbs = ROOT_PATH . '/' . ltrim($doc['ruta_fisica'], '/');
        $filename = basename($doc['ruta_fisica']);
        $dstAbs = $dstDir . '/' . $filename;
        if (!is_file($srcAbs)) {
            $this->sendErrorResponse('Archivo no encontrado', 404, 'FILE_NOT_FOUND');
            return;
        }
        if (!@rename($srcAbs, $dstAbs)) {
            $this->sendErrorResponse('No se pudo restaurar archivo', 500, 'FILE_MOVE_ERROR');
            return;
        }
        $finalRel = 'storage/documentos/' . $yyyy . '/' . $mm . '/' . $tipoId . '/' . $id . '/' . $filename;
        $this->model->actualizarRutaPostCreacion($id, $finalRel);
        $estadoDesactId = $this->model->obtenerEstadoIdPorNombre('Desactivado');
        if ($estadoDesactId) {
            $this->model->actualizarEstado($id, $estadoDesactId);
        }
        $this->bitacora->registrarEvento('DOCUMENTOS_RESTAURAR', 'exito', ['tipo_recurso' => 'documento', 'id_recurso' => $id]);
        $this->sendSuccessResponse(null, 'Documento restaurado');
    }
}

if (isset($_SERVER['SCRIPT_FILENAME']) && realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'])) {
    $controller = new DocumentosController();
    $controller->procesarPeticion();
}
