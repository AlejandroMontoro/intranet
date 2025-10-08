<?php
/**
 * Modelo de Menús
 * Maneja las operaciones CRUD para los menús del sistema
 */

require_once __DIR__ . '/../config/config.php';

/**
 * Clase para manejar la gestión de menús
 */
class MenuModel 
{
    private $conn;

    /**
     * Constructor de la clase
     * @param mysqli|null $conexion Conexión a la base de datos (opcional)
     */
    public function __construct($conexion = null) 
    {
        $this->conn = $conexion ?: getDbConnection();

        if ($this->conn->connect_error) {
            throw new Exception('Error de conexión a la base de datos: ' . $this->conn->connect_error);
        }
    }

    /**
     * Obtiene todos los menús activos ordenados por orden
     * @return array Lista de menús
     */
    public function getAllMenus() 
    {
        $sql = "SELECT * FROM menus WHERE estatus = 'A' ORDER BY orden";
        $result = mysqli_query($this->conn, $sql);
        
        if (!$result) {
            throw new Exception('Error al obtener menús: ' . $this->conn->error);
        }
        
        $menus = array();
        while ($row = mysqli_fetch_assoc($result)) {
            $menus[] = $row;
        }
        
        return $menus;
    }

    /**
     * Obtiene un menú específico por su ID
     * @param int $id ID del menú
     * @return array|null Datos del menú o null si no existe
     */
    public function getMenuById($id) 
    {
        if (!is_numeric($id) || $id <= 0) {
            return null;
        }
        
        $stmt = mysqli_prepare($this->conn, "SELECT * FROM menus WHERE id = ? AND estatus = 'A'");
        
        if (!$stmt) {
            throw new Exception('Error en preparación de consulta: ' . $this->conn->error);
        }

        mysqli_stmt_bind_param($stmt, "i", $id);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Error al ejecutar consulta: ' . mysqli_stmt_error($stmt));
        }
        
        $result = mysqli_stmt_get_result($stmt);
        $menu = mysqli_fetch_assoc($result);
        
        mysqli_stmt_close($stmt);
        
        return $menu;
    }

    /**
     * Inserta un nuevo menú
     * @param array $data Datos del menú
     * @return array Resultado con success, message y code
     */
    public function insertMenu($data) 
    {
        try {
            // Validar datos requeridos
            if (empty($data['nombre_menu'])) {
                return [
                    'success' => false,
                    'message' => 'El nombre del menú es requerido',
                    'code' => 'REQUIRED_FIELD'
                ];
            }
            
            // Validar orden
            if (!isset($data['orden']) || !is_numeric($data['orden'])) {
                return [
                    'success' => false,
                    'message' => 'El orden debe ser un número válido',
                    'code' => 'INVALID_ORDER'
                ];
            }
            
            // Verificar si el nombre del menú ya existe
            if ($this->existeNombreMenu($data['nombre_menu'])) {
                return [
                    'success' => false,
                    'message' => 'Ya existe un menú con ese nombre',
                    'code' => 'ALREADY_EXISTS'
                ];
            }
            
            $sql = "INSERT INTO menus (nombre_menu, icono, orden, menu_padre_id, es_submenu, data_url, estatus) VALUES (?, ?, ?, ?, ?, ?, 'A')";
            $stmt = mysqli_prepare($this->conn, $sql);
            
            if (!$stmt) {
                return [
                    'success' => false,
                    'message' => 'Error en la preparación de la consulta',
                    'code' => 'DB_ERROR'
                ];
            }

            $icono = $data['icono'] ?? '';
            $es_submenu = $data['es_submenu'] ?? 0;
            $data_url = $data['data_url'] ?? null;
            
            mysqli_stmt_bind_param($stmt, "ssiiis", 
                $data['nombre_menu'],
                $icono,
                $data['orden'],
                $data['menu_padre_id'],
                $es_submenu,
                $data_url
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                return [
                    'success' => false,
                    'message' => 'Error al insertar el menú en la base de datos',
                    'code' => 'DB_ERROR'
                ];
            }
            
            $insertId = mysqli_insert_id($this->conn);
            mysqli_stmt_close($stmt);
            
            return [
                'success' => true,
                'message' => 'Menú creado exitosamente',
                'code' => 'SUCCESS',
                'id' => $insertId
            ];
            
        } catch (Exception $e) {
            error_log("Error en MenuModel::insertMenu(): " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno del servidor',
                'code' => 'EXCEPTION'
            ];
        }
    }

    /**
     * Actualiza un menú existente
     * @param int $id ID del menú
     * @param array $data Datos del menú
     * @return array Resultado con success, message y code
     */
    public function updateMenu($id, $data) 
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                return [
                    'success' => false,
                    'message' => 'ID de menú inválido',
                    'code' => 'INVALID_ID'
                ];
            }
            
            // Validar datos requeridos
            if (empty($data['nombre_menu'])) {
                return [
                    'success' => false,
                    'message' => 'El nombre del menú es requerido',
                    'code' => 'REQUIRED_FIELD'
                ];
            }
            
            // Verificar que el menú existe y obtener datos actuales
            $menuActual = $this->getMenuById($id);
            if (!$menuActual) {
                return [
                    'success' => false,
                    'message' => 'El menú no existe',
                    'code' => 'NOT_FOUND'
                ];
            }
            
            // Solo validar duplicados si el nombre realmente ha cambiado
            if ($menuActual['nombre_menu'] !== $data['nombre_menu']) {
                // Verificar si el nombre del menú ya existe (excluyendo el menú actual)
                $nombreExiste = $this->existeNombreMenu($data['nombre_menu'], $id);
                
                // Si existe duplicado y no se ha confirmado, devolver información para confirmación
                if ($nombreExiste && !isset($data['confirmar_duplicado'])) {
                    return [
                        'success' => false,
                        'message' => 'Ya existe un menú con ese nombre',
                        'code' => 'DUPLICATE_CONFIRMATION_REQUIRED',
                        'requires_confirmation' => true
                    ];
                }
            }
            
            $sql = "UPDATE menus SET nombre_menu = ?, icono = ?, orden = ?, menu_padre_id = ?, es_submenu = ?, data_url = ? WHERE id = ? AND estatus = 'A'";
            $stmt = mysqli_prepare($this->conn, $sql);
            
            if (!$stmt) {
                return [
                    'success' => false,
                    'message' => 'Error en la preparación de la consulta',
                    'code' => 'DB_ERROR'
                ];
            }

            $icono = $data['icono'] ?? '';
            $es_submenu = $data['es_submenu'] ?? 0;
            $data_url = $data['data_url'] ?? null;
            
            mysqli_stmt_bind_param($stmt, "ssiiisi", 
                $data['nombre_menu'],
                $icono,
                $data['orden'],
                $data['menu_padre_id'],
                $es_submenu,
                $data_url,
                $id
            );

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el menú en la base de datos',
                    'code' => 'DB_ERROR'
                ];
            }
            
            $affected = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            
            // Tanto si se actualizaron filas como si no hubo cambios, es un éxito
            if ($affected > 0) {
                return [
                    'success' => true,
                    'message' => 'Menú actualizado exitosamente',
                    'code' => 'SUCCESS'
                ];
            } else {
                // No hubo cambios, pero eso también es válido
                return [
                    'success' => true,
                    'message' => 'Menú guardado exitosamente',
                    'code' => 'SUCCESS'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error en MenuModel::updateMenu(): " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno del servidor',
                'code' => 'EXCEPTION'
            ];
        }
    }

    /**
     * Elimina un menú (soft delete)
     * @param int $id ID del menú
     * @return bool True si la eliminación fue exitosa
     * @throws Exception Si hay error en la eliminación
     */
    public function deleteMenu($id) 
    {
        if (!is_numeric($id) || $id <= 0) {
            throw new Exception('ID de menú inválido');
        }
        
        // Verificar que el menú existe
        if (!$this->getMenuById($id)) {
            throw new Exception('El menú no existe');
        }
        
        // Verificar si tiene submenús
        if ($this->hasSubmenus($id)) {
            throw new Exception('No se puede eliminar un menú que tiene submenús');
        }
        
        $stmt = mysqli_prepare($this->conn, "UPDATE menus SET estatus = 'B' WHERE id = ?");
        
        if (!$stmt) {
            throw new Exception("Error en preparación: " . $this->conn->error);
        }

        mysqli_stmt_bind_param($stmt, "i", $id);

        if (!mysqli_stmt_execute($stmt)) {
            $error = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception("Error al eliminar menú: " . $error);
        }
        
        $affected = mysqli_stmt_affected_rows($stmt);
        mysqli_stmt_close($stmt);
        
        return $affected > 0;
    }
    
    /**
     * Obtiene los menús asignados a un rol específico
     * @param int $rolId ID del rol
     * @return array Lista de menús del rol
     */
    public function getMenusByRole($rolId) 
    {
        if (!is_numeric($rolId) || $rolId <= 0) {
            return array();
        }
        
        $sql = "SELECT m.* FROM menus m 
                INNER JOIN rol_menu rm ON m.id = rm.menu_id 
                WHERE rm.rol_id = ? AND m.estatus = 'A' 
                ORDER BY m.menu_padre_id, m.orden";
        
        $stmt = mysqli_prepare($this->conn, $sql);
        
        if (!$stmt) {
            throw new Exception('Error en preparación de consulta: ' . $this->conn->error);
        }

        mysqli_stmt_bind_param($stmt, "i", $rolId);
        
        if (!mysqli_stmt_execute($stmt)) {
            throw new Exception('Error al ejecutar consulta: ' . mysqli_stmt_error($stmt));
        }
        
        $result = mysqli_stmt_get_result($stmt);
        $menus = array();
        
        while ($row = mysqli_fetch_assoc($result)) {
            $menus[] = $row;
        }
        
        mysqli_stmt_close($stmt);
        
        return $menus;
    }

    /**
     * Verifica si un menú tiene submenús
     * @param int $menuId ID del menú padre
     * @return bool True si tiene submenús
     */
    private function hasSubmenus($menuId) 
    {
        $stmt = mysqli_prepare($this->conn, "SELECT COUNT(*) as count FROM menus WHERE menu_padre_id = ? AND estatus = 'A'");
        
        if (!$stmt) {
            return false;
        }
        
        mysqli_stmt_bind_param($stmt, "i", $menuId);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($result);
        
        mysqli_stmt_close($stmt);
        
        return $row['count'] > 0;
    }
    
    /**
     * Verificar si existe un nombre de menú
     * @param string $nombre Nombre del menú
     * @param int $excluirId ID del menú a excluir (para actualizaciones)
     * @return bool True si existe, false si no
     */
    private function existeNombreMenu($nombre, $excluirId = null) 
    {
        try {
            $sql = "SELECT COUNT(*) as count FROM menus WHERE nombre_menu = ? AND estatus = 'A'";
            $params = [$nombre];
            
            if ($excluirId !== null) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
            }
            
            $stmt = mysqli_prepare($this->conn, $sql);
            if (!$stmt) {
                error_log("Error al preparar consulta existeNombreMenu: " . $this->conn->error);
                return false;
            }
            
            if ($excluirId !== null) {
                mysqli_stmt_bind_param($stmt, "si", $nombre, $excluirId);
            } else {
                mysqli_stmt_bind_param($stmt, "s", $nombre);
            }
            
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            
            mysqli_stmt_close($stmt);
            
            return $row['count'] > 0;
        } catch (Exception $e) {
            error_log("Error al verificar nombre de menú: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Destructor - cierra la conexión si fue creada por esta clase
     */
    public function __destruct() 
    {
        // Solo cerrar si la conexión fue creada por esta clase
        // En un entorno de producción, esto se manejaría mejor con un pool de conexiones
    }
}
