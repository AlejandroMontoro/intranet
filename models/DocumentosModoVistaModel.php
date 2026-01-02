<?php
require_once __DIR__ . '/../config/config.php';

class DocumentosModoVistaModel
{
    private $conn;

    public function __construct($conexion = null)
    {
        $this->conn = $conexion ?: getDbConnection();
        if ($this->conn->connect_error) {
            throw new Exception('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }

    public function listar()
    {
        $res = mysqli_query($this->conn, "SELECT id_modo_vista, nombre, activo FROM documentos_modos_vista ORDER BY nombre");
        if (!$res) { throw new Exception('Error al listar modos de vista: ' . $this->conn->error); }
        $rows = [];
        while ($row = mysqli_fetch_assoc($res)) { $rows[] = $row; }
        return $rows;
    }

    public function obtener($id)
    {
        $stmt = mysqli_prepare($this->conn, "SELECT id_modo_vista, nombre, activo FROM documentos_modos_vista WHERE id_modo_vista=?");
        if (!$stmt) { return null; }
        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = $res ? mysqli_fetch_assoc($res) : null;
        mysqli_stmt_close($stmt);
        return $row;
    }

    public function crear($nombre, $activo)
    {
        $stmt = mysqli_prepare($this->conn, "INSERT INTO documentos_modos_vista (nombre, activo) VALUES (?,?)");
        if (!$stmt) { throw new Exception('Error de BD'); }
        mysqli_stmt_bind_param($stmt, "si", $nombre, $activo);
        $ok = mysqli_stmt_execute($stmt);
        $id = $ok ? mysqli_insert_id($this->conn) : null;
        mysqli_stmt_close($stmt);
        if (!$ok) { throw new Exception('No se pudo crear'); }
        return $id;
    }

    public function actualizar($id, $nombre, $activo)
    {
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos_modos_vista SET nombre=?, activo=? WHERE id_modo_vista=?");
        if (!$stmt) { throw new Exception('Error de BD'); }
        mysqli_stmt_bind_param($stmt, "sii", $nombre, $activo, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) { throw new Exception('No se pudo actualizar'); }
        return true;
    }

    public function cambiarEstado($id, $activo)
    {
        $stmt = mysqli_prepare($this->conn, "UPDATE documentos_modos_vista SET activo=? WHERE id_modo_vista=?");
        if (!$stmt) { throw new Exception('Error de BD'); }
        mysqli_stmt_bind_param($stmt, "ii", $activo, $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) { throw new Exception('No se pudo actualizar estado'); }
        return true;
    }

    public function eliminar($id)
    {
        $stmt = mysqli_prepare($this->conn, "DELETE FROM documentos_modos_vista WHERE id_modo_vista=?");
        if (!$stmt) { throw new Exception('Error de BD'); }
        mysqli_stmt_bind_param($stmt, "i", $id);
        $ok = mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        if (!$ok) { throw new Exception('No se pudo eliminar'); }
        return true;
    }
}
