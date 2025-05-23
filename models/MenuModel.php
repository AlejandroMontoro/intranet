<?php
require_once '../config/config.php';

class MenuModel {
    private $conn;

    public function __construct($conexion = null) {
        $this->conn = $conexion ?: getDbConnection();

        if ($this->conn->connect_error) {
            die(json_encode(array('success' => false, 'message' => 'Error de conexión: ' . $this->conn->connect_error)));
        }
    }

    public function getAllMenus() {
        $sql = "SELECT * FROM menus WHERE estatus = 'A' ORDER BY orden";
        $result = mysqli_query($this->conn, $sql);
        
        $menus = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $menus[] = $row;
        }
        return $menus;
    }

    public function getMenuById($id) {
        $stmt = mysqli_prepare($this->conn, "SELECT * FROM menus WHERE id = ?");
        if (!$stmt) return null;

        mysqli_stmt_bind_param($stmt, "i", $id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        return mysqli_fetch_assoc($result);
    }

    public function insertMenu($data) {
        $sql = "INSERT INTO menus (nombre_menu, icono, orden, menu_padre_id, es_submenu, data_url) VALUES (?, ?, ?, ?, ?, ?)";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) throw new Exception("Error en preparación: " . $this->conn->error);

        mysqli_stmt_bind_param($stmt, "ssiiis", 
            $data['nombre_menu'],
            $data['icono'],
            $data['orden'],
            $data['menu_padre_id'],
            $data['es_submenu'],
            $data['data_url']
        );

        if (mysqli_stmt_execute($stmt)) {
            return mysqli_insert_id($this->conn);
        } else {
            throw new Exception("Error al insertar menú: " . mysqli_stmt_error($stmt));
        }
    }

    public function updateMenu($id, $data) {
        $sql = "UPDATE menus SET nombre_menu = ?, icono = ?, orden = ?, menu_padre_id = ?, es_submenu = ?, data_url = ? WHERE id = ?";
        $stmt = mysqli_prepare($this->conn, $sql);
        if (!$stmt) throw new Exception("Error en preparación: " . $this->conn->error);

        mysqli_stmt_bind_param($stmt, "ssiiisi", 
            $data['nombre_menu'],
            $data['icono'],
            $data['orden'],
            $data['menu_padre_id'],
            $data['es_submenu'],
            $data['data_url'],
            $id
        );

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error al actualizar menú: " . mysqli_stmt_error($stmt));
        }

        return true;
    }

    public function deleteMenu($id) {
        $stmt = mysqli_prepare($this->conn, "DELETE FROM menus WHERE id = ?");
        if (!$stmt) throw new Exception("Error en preparación: " . $this->conn->error);

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception("Error al eliminar menú: " . mysqli_stmt_error($stmt));
        }

        return true;
    }
}
