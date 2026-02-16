<?php
require_once __DIR__ . '/../config/config.php';

class DocumentosModel
{
    private $conn;

    public function __construct($conexion = null)
    {
        $this->conn = $conexion ?: getDbConnection();
        if ($this->conn->connect_error) {
            throw new Exception('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }

    public function listarDocumentos()
    {
        $sql = "SELECT d.id_documento, d.nombre_original, d.nombre_portal, d.descripcion, d.version, d.fecha_alta, d.fecha_vigencia, d.ruta_fisica, d.permisos, d.id_estado, d.id_tipo,
                       d.comunicado, d.id_carpeta, s.nombre AS carpeta,
                       t.nombre AS tipo, e.nombre AS estado 
                FROM documentos d 
                LEFT JOIN documentos_carpetas s ON s.id_carpeta = d.id_carpeta
                LEFT JOIN documentos_tipo t ON d.id_tipo = t.id_tipo 
                LEFT JOIN documentos_estado e ON d.id_estado = e.id_estado 
                ORDER BY d.fecha_alta DESC LIMIT 1000";
        $result = mysqli_query($this->conn, $sql);
        if (!$result) {
            throw new Exception('Error al listar documentos: ' . $this->conn->error);
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function listarDocumentosAcl()
    {
        $sql = "SELECT d.id_documento, d.nombre_original, d.nombre_portal, d.descripcion, d.version, d.fecha_alta, d.fecha_vigencia, d.ruta_fisica, d.permisos, d.id_estado, d.id_tipo,
                       d.es_publico, d.destacado, d.excluir_dashboard, d.comunicado,
                       d.id_carpeta, s.nombre AS carpeta,
                       t.nombre AS tipo, e.nombre AS estado 
                FROM documentos d 
                LEFT JOIN documentos_carpetas s ON s.id_carpeta = d.id_carpeta
                LEFT JOIN documentos_tipo t ON d.id_tipo = t.id_tipo 
                LEFT JOIN documentos_estado e ON d.id_estado = e.id_estado 
                ORDER BY d.fecha_alta DESC LIMIT 1000";
        $result = mysqli_query($this->conn, $sql);
        if (!$result) {
            throw new Exception('Error al listar documentos: ' . $this->conn->error);
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) {
            $rows[] = $row;
        }
        return $rows;
    }

    public function listarDocumentosVisiblesAcl($rolId)
    {
        if (!is_numeric($rolId) || intval($rolId) <= 0) {
            return [];
        }
        $rolId = intval($rolId);
        $sql = "SELECT d.id_documento, d.nombre_original, d.nombre_portal, d.descripcion, d.version, d.fecha_alta, d.fecha_vigencia, d.ruta_fisica, d.permisos, d.id_estado, d.id_tipo,
                       d.es_publico, d.destacado, d.excluir_dashboard, d.comunicado,
                       d.id_carpeta, s.nombre AS carpeta,
                       t.nombre AS tipo, e.nombre AS estado 
                FROM documentos d 
                LEFT JOIN documentos_roles dr ON dr.id_documento = d.id_documento AND dr.id_rol = ?
                LEFT JOIN documentos_carpetas s ON s.id_carpeta = d.id_carpeta
                LEFT JOIN documentos_tipo t ON d.id_tipo = t.id_tipo 
                LEFT JOIN documentos_estado e ON d.id_estado = e.id_estado 
                WHERE (d.es_publico = 1 OR dr.id_rol IS NOT NULL)
                ORDER BY d.fecha_alta DESC LIMIT 1000";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }
        mysqli_stmt_bind_param($stmt, "i", $rolId);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $rows[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    public function listarTipos()
    {
        $result = mysqli_query($this->conn, "SELECT id_tipo, nombre FROM documentos_tipo WHERE activo=1 ORDER BY nombre");
        if (!$result) {
            $result = mysqli_query($this->conn, "SELECT id_tipo, nombre FROM documentos_tipo WHERE estatus='A' ORDER BY nombre");
            if (!$result) {
                $result = mysqli_query($this->conn, "SELECT id_tipo, nombre FROM documentos_tipo ORDER BY nombre");
                if (!$result) { throw new Exception('Error al listar tipos: ' . $this->conn->error); }
            }
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) { $rows[] = $row; }
        return $rows;
    }

    public function listarEstados()
    {
        $result = mysqli_query($this->conn, "SELECT id_estado, nombre FROM documentos_estado WHERE activo=1 ORDER BY nombre");
        if (!$result) {
            $result = mysqli_query($this->conn, "SELECT id_estado, nombre FROM documentos_estado WHERE estatus='A' ORDER BY nombre");
            if (!$result) {
                $result = mysqli_query($this->conn, "SELECT id_estado, nombre FROM documentos_estado ORDER BY nombre");
                if (!$result) { throw new Exception('Error al listar estados: ' . $this->conn->error); }
            }
        }
        $rows = [];
        while ($row = mysqli_fetch_assoc($result)) { $rows[] = $row; }
        return $rows;
    }

    

    public function crearDocumento($data)
    {
        if (empty($data['nombre_original']) || empty($data['nombre_fisico']) || empty($data['ruta_fisica'])) {
            return ['success'=>false,'message'=>'Datos requeridos faltantes','code'=>'REQUIRED_FIELD','http'=>400];
        }
        if (empty($data['id_usuario_alta'])) {
            return ['success'=>false,'message'=>'Usuario no válido','code'=>'NOT_AUTHORIZED','http'=>401];
        }
        $sql = "INSERT INTO documentos (nombre_original, nombre_portal, nombre_fisico, descripcion, version, fecha_vigencia, ruta_fisica, id_usuario_alta, permisos, destacado, excluir_dashboard, id_tipo, id_estado) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) {
            return ['success'=>false,'message'=>'Error de BD','code'=>'DB_ERROR','http'=>500];
        }
        $desc = $data['descripcion'] ?? null;
        $portal = $data['nombre_portal'] ?? null;
        $ver = $data['version'] ?? '1.0';
        $vig = $data['fecha_vigencia'] !== '' ? $data['fecha_vigencia'] : null;
        $perm = $data['permisos'] ?? null;
        $destacado = isset($data['destacado']) ? intval($data['destacado']) : 0;
        $excluirDashboard = isset($data['excluir_dashboard']) ? intval($data['excluir_dashboard']) : 0;
        $tipo = $data['id_tipo'];
        $est = $data['id_estado'];
        $idCarpeta = !empty($data['id_carpeta']) ? intval($data['id_carpeta']) : null;
        
        // Fix: Include id_carpeta in INSERT query and comunicado flag
        $sql = "INSERT INTO documentos (nombre_original, nombre_portal, nombre_fisico, descripcion, version, fecha_vigencia, ruta_fisica, id_usuario_alta, permisos, destacado, excluir_dashboard, comunicado, id_tipo, id_estado, id_carpeta) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) {
            return ['success'=>false,'message'=>'Error de BD','code'=>'DB_ERROR','http'=>500];
        }
        
        mysqli_stmt_bind_param($stmt, "sssssssisiiiiii",
            $data['nombre_original'],
            $portal,
            $data['nombre_fisico'],
            $desc,
            $ver,
            $vig,
            $data['ruta_fisica'],
            $data['id_usuario_alta'],
            $perm,
            $destacado,
            $excluirDashboard,
            intval($data['comunicado'] ?? 0),
            $tipo,
            $est,
            $idCarpeta
        );
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['success'=>false,'message'=>'No se pudo crear el documento','code'=>'DB_ERROR','http'=>500];
        }
        $id = mysqli_insert_id($this->conn);
        mysqli_stmt_close($stmt);
        if (!empty($id)) {
            $this->registrarVersion($id, $ver, $data['ruta_fisica'], $data['id_usuario_alta']);
        }
        return ['success'=>true,'id'=>$id];
    }

    public function actualizarDocumento($id, $data)
    {
        if (!is_numeric($id) || $id <= 0) {
            return ['success'=>false,'message'=>'ID inválido','code'=>'INVALID_ID','http'=>400];
        }
        $sql = "UPDATE documentos SET nombre_original=?, nombre_portal=?, descripcion=?, version=?, fecha_vigencia=?, destacado=?, excluir_dashboard=?, comunicado=?, id_tipo=?, id_estado=?, permisos=? WHERE id_documento=?";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) {
            return ['success'=>false,'message'=>'Error de BD','code'=>'DB_ERROR','http'=>500];
        }
        $vig = $data['fecha_vigencia'] !== '' ? $data['fecha_vigencia'] : null;
        $destacado = isset($data['destacado']) ? intval($data['destacado']) : 0;
        $excluirDashboard = isset($data['excluir_dashboard']) ? intval($data['excluir_dashboard']) : 0;
        $tipo = $data['id_tipo'];
        $est = $data['id_estado'];
        $portal = $data['nombre_portal'] ?? null;
        $ver = $data['version'] ?? null;
        $perm = $data['permisos'] ?? null;
        mysqli_stmt_bind_param($stmt, "sssssiiiiisi",
            $data['nombre_original'],
            $portal,
            $data['descripcion'],
            $ver,
            $vig,
            $destacado,
            $excluirDashboard,
            intval($data['comunicado'] ?? 0),
            $tipo,
            $est,
            $perm,
            $id
        );
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['success'=>false,'message'=>'No se pudo actualizar','code'=>'DB_ERROR','http'=>500];
        }
        mysqli_stmt_close($stmt);
        return ['success'=>true];
    }

    public function actualizarEstado($id, $id_estado)
    {
        if (!is_numeric($id) || $id <= 0 || !is_numeric($id_estado) || $id_estado <= 0) {
            return false;
        }
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET id_estado=? WHERE id_documento=?");
        if (!$stmt) { return false; }
        mysqli_stmt_bind_param($stmt, "ii", $id_estado, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return (bool)$ok;
    }

    public function eliminarDocumento($id)
    {
        if (!is_numeric($id) || $id <= 0) {
            return ['success'=>false,'message'=>'ID inválido','code'=>'INVALID_ID','http'=>400];
        }
        $estadoEliminadoId = $this->obtenerEstadoIdPorNombre('Eliminado');
        if ($estadoEliminadoId === null) {
            return ['success'=>false,'message'=>'Estado Eliminado no encontrado','code'=>'INVALID_ESTADO','http'=>400];
        }
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET id_estado=? WHERE id_documento=?");
        if (!$stmt) {
            return ['success'=>false,'message'=>'Error de BD','code'=>'DB_ERROR','http'=>500];
        }
        mysqli_stmt_bind_param($stmt, "ii", $estadoEliminadoId, $id);
        if (!mysqli_stmt_execute($stmt)) {
            $err = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            return ['success'=>false,'message'=>'No se pudo eliminar','code'=>'DB_ERROR','http'=>500];
        }
        mysqli_stmt_close($stmt);
        return ['success'=>true];
    }

    public function obtenerDocumento($id)
    {
        if (!is_numeric($id) || $id <= 0) { return null; }
        $stmt = mysqli_prepare($this->conn, "SELECT id_documento, id_tipo, ruta_fisica, nombre_fisico, destacado, comunicado, excluir_dashboard, id_carpeta FROM documentos WHERE id_documento=?");
        if (!$stmt) { return null; }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ?: null;
    }

    public function actualizarRutaPostCreacion($id, $ruta)
    {
        if (!is_numeric($id) || $id <= 0 || empty($ruta)) {
            return false;
        }
        $ok = false;
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET ruta_fisica=? WHERE id_documento=?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "si", $ruta, $id);
            $ok = mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        $stmt2 = mysqli_prepare($this->conn, "UPDATE documentos_versiones SET ruta_fisica=? WHERE id_documento=? AND id_version=(SELECT MAX(id_version) FROM documentos_versiones WHERE id_documento=?)");
        if ($stmt2) {
            mysqli_stmt_bind_param($stmt2, "sii", $ruta, $id, $id);
            mysqli_stmt_execute($stmt2);
            mysqli_stmt_close($stmt2);
        }
        return $ok;
    }

    public function obtenerEstadoIdPorNombre($nombre)
    {
        $stmt = mysqli_prepare($this->conn, "SELECT id_estado FROM documentos_estado WHERE LOWER(nombre)=LOWER(?) LIMIT 1");
        if (!$stmt) { return null; }
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ? intval($row['id_estado']) : null;
    }

    public function obtenerEstadoNombrePorId($id)
    { 
        if (!is_numeric($id) || $id <= 0) { return null; }
        $stmt = mysqli_prepare($this->conn, "SELECT nombre FROM documentos_estado WHERE id_estado=? LIMIT 1");
        if (!$stmt) { return null; }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ? (string)$row['nombre'] : null;
    }

    public function obtenerIdEstadoPorNombre($nombre)
    {
        $nombre = strtolower(trim($nombre));
        $stmt = mysqli_prepare($this->conn, "SELECT id_estado FROM documentos_estado WHERE LOWER(nombre) = ? LIMIT 1");
        if (!$stmt) return null;
        mysqli_stmt_bind_param($stmt, "s", $nombre);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row ? intval($row['id_estado']) : null;
    }

    public function listarDocumentosVencidosPendientes($idVencido)
    {
        // Buscar documentos con vigencia pasada, que no sean vencidos ni eliminados
        $sql = "SELECT d.id_documento, d.ruta_fisica, d.id_tipo, d.id_estado, e.nombre as estado_nombre 
                FROM documentos d
                LEFT JOIN documentos_estado e ON d.id_estado = e.id_estado
                WHERE d.fecha_vigencia IS NOT NULL 
                  AND d.fecha_vigencia < NOW() 
                  AND d.id_estado != ?";
                  
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) return [];
        
        mysqli_stmt_bind_param($stmt, "i", $idVencido);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        while ($row = mysqli_fetch_assoc($res)) {
            // Excluir eliminados
            if (strtolower($row['estado_nombre'] ?? '') !== 'eliminado') {
                $rows[] = $row;
            }
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    public function actualizarEstadoDocumento($id, $idEstado)
    {
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET id_estado = ? WHERE id_documento = ?");
        if (!$stmt) return false;
        mysqli_stmt_bind_param($stmt, "ii", $idEstado, $id);
        $res = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $res;
    }

    public function migrarPermisosDescargaDefault()
    {
        $sql1 = "UPDATE documentos SET permisos='{\"descarga\":1}' WHERE permisos IS NULL OR TRIM(permisos)=''";
        mysqli_query($this->conn, $sql1);
        $stmt = mysqli_prepare($this->conn, "SELECT id_documento, permisos FROM documentos WHERE permisos IS NOT NULL AND TRIM(permisos)<>'' AND permisos NOT LIKE '%\"descarga\"%'");
        if ($stmt) {
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            if ($res) {
                while ($row = mysqli_fetch_assoc($res)) {
                    $id = intval($row['id_documento']);
                    $raw = (string)$row['permisos'];
                    $merged = null;
                    $decoded = json_decode($raw, true);
                    if (is_array($decoded)) {
                        $decoded['descarga'] = 1;
                        $merged = json_encode($decoded);
                    } else {
                        $merged = '{"descarga":1}';
                    }
                    $u = mysqli_prepare($this->conn, "UPDATE documentos SET permisos=? WHERE id_documento=?");
                    if ($u) {
                        mysqli_stmt_bind_param($u, "si", $merged, $id);
                        mysqli_stmt_execute($u);
                        mysqli_stmt_close($u);
                    }
                }
            }
            mysqli_stmt_close($stmt);
        }
    }


    public function listarVersiones($idDocumento)
    {
        if (!is_numeric($idDocumento) || $idDocumento <= 0) {
            return [];
        }
        $stmt = mysqli_prepare($this->conn, "SELECT id_version, id_documento, version, ruta_fisica, fecha_subida, usuario FROM documentos_versiones WHERE id_documento=? ORDER BY fecha_subida DESC, id_version DESC");
        if (!$stmt) { return []; }
        mysqli_stmt_bind_param($stmt, "i", $idDocumento);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $rows = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) { $rows[] = $row; }
        }
        mysqli_stmt_close($stmt);
        return $rows;
    }

    public function subirVersion($idDocumento, $version, $ruta, $usuario)
    {
        if (!is_numeric($idDocumento) || $idDocumento <= 0 || empty($version) || empty($ruta) || !is_numeric($usuario) || $usuario <= 0) {
            return ['success'=>false,'message'=>'Datos inválidos','code'=>'INVALID_DATA','http'=>400];
        }
        $ok = $this->registrarVersion($idDocumento, $version, $ruta, $usuario);
        if (!$ok) {
            return ['success'=>false,'message'=>'No se pudo registrar versión','code'=>'DB_ERROR','http'=>500];
        }
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos SET version=?, ruta_fisica=? WHERE id_documento=?");
        if ($stmt) {
            mysqli_stmt_bind_param($stmt, "ssi", $version, $ruta, $idDocumento);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);
        }
        return ['success'=>true];
    }

    private function registrarVersion($idDocumento, $version, $ruta, $usuario)
    {
        $stmt = mysqli_prepare($this->conn, "INSERT INTO documentos_versiones (id_documento, version, ruta_fisica, usuario) VALUES (?,?,?,?)");
        if (!$stmt) { return false; }
        mysqli_stmt_bind_param($stmt, "issi", $idDocumento, $version, $ruta, $usuario);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        return $ok;
    }
}
