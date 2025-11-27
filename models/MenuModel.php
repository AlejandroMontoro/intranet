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
        $sql = "SELECT * FROM `core_menus` WHERE estatus = 'A' ORDER BY orden";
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
        
        $stmt = mysqli_prepare($this->conn, "SELECT * FROM `core_menus` WHERE id = ? AND estatus = 'A'");
        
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
            
            // Validar que el menú padre existe si se especifica
            if (!empty($data['menu_padre_id'])) {
                $menuPadre = $this->getMenuById($data['menu_padre_id']);
                if (!$menuPadre) {
                    return [
                        'success' => false,
                        'message' => 'El menú padre especificado no existe',
                        'code' => 'PARENT_NOT_FOUND'
                    ];
                }
            }
            
            // Validar que el orden no esté duplicado en el mismo nivel
            if (!$this->validarOrdenUnico($data['orden'], $data['menu_padre_id'] ?? null)) {
                $nivelTexto = empty($data['menu_padre_id']) ? 'menús principales' : 'submenús del mismo menú padre';
                return [
                    'success' => false,
                    'message' => "Ya existe un menú con el orden {$data['orden']} en el nivel de {$nivelTexto}",
                    'code' => 'DUPLICATE_ORDER'
                ];
            }
            
        $sql = "INSERT INTO `core_menus` (nombre_menu, icono, orden, menu_padre_id, es_submenu, data_url, estatus) VALUES (?, ?, ?, ?, ?, ?, 'A')";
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
            
            // Validar anti-ciclos si se está cambiando el menú padre
            if (!empty($data['menu_padre_id'])) {
                if (!$this->validarAntiCiclos($id, $data['menu_padre_id'])) {
                    return [
                        'success' => false,
                        'message' => 'No se puede asignar este menú padre porque crearía una referencia circular en la jerarquía',
                        'code' => 'CIRCULAR_REFERENCE'
                    ];
                }
            }
            
            // Validar que el orden no esté duplicado en el mismo nivel (excluyendo el menú actual)
            if (!$this->validarOrdenUnico($data['orden'], $data['menu_padre_id'] ?? null, $id)) {
                $nivelTexto = empty($data['menu_padre_id']) ? 'menús principales' : 'submenús del mismo menú padre';
                return [
                    'success' => false,
                    'message' => "Ya existe un menú con el orden {$data['orden']} en el nivel de {$nivelTexto}",
                    'code' => 'DUPLICATE_ORDER'
                ];
            }
            
        $sql = "UPDATE `core_menus` SET nombre_menu = ?, icono = ?, orden = ?, menu_padre_id = ?, es_submenu = ?, data_url = ? WHERE id = ? AND estatus = 'A'";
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
     * @return array Resultado con success, message y code
     */
    public function deleteMenu($id) 
    {
        try {
            if (!is_numeric($id) || $id <= 0) {
                return [
                    'success' => false,
                    'message' => 'ID de menú inválido',
                    'code' => 'INVALID_ID'
                ];
            }
            
            // Verificar que el menú existe
            $menu = $this->getMenuById($id);
            if (!$menu) {
                return [
                    'success' => false,
                    'message' => 'El menú no existe',
                    'code' => 'NOT_FOUND'
                ];
            }
            
            // Verificar si tiene submenús
            if ($this->hasSubmenus($id)) {
                return [
                    'success' => false,
                    'message' => "No se puede eliminar el menú '{$menu['nombre_menu']}' porque tiene submenús asociados. Elimine primero los submenús.",
                    'code' => 'HAS_CHILDREN'
                ];
            }
            
        $stmt = mysqli_prepare($this->conn, "UPDATE `core_menus` SET estatus = 'B' WHERE id = ?");
            
            if (!$stmt) {
                return [
                    'success' => false,
                    'message' => 'Error en la preparación de la consulta',
                    'code' => 'DB_ERROR'
                ];
            }

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (!mysqli_stmt_execute($stmt)) {
                $error = mysqli_stmt_error($stmt);
                mysqli_stmt_close($stmt);
                return [
                    'success' => false,
                    'message' => 'Error al eliminar el menú: ' . $error,
                    'code' => 'DB_ERROR'
                ];
            }
            
            $affected = mysqli_stmt_affected_rows($stmt);
            mysqli_stmt_close($stmt);
            
            if ($affected > 0) {
                return [
                    'success' => true,
                    'message' => "Menú '{$menu['nombre_menu']}' eliminado correctamente",
                    'code' => 'SUCCESS'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'No se pudo eliminar el menú',
                    'code' => 'NO_CHANGES'
                ];
            }
            
        } catch (Exception $e) {
            error_log("Error al eliminar menú: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno del servidor',
                'code' => 'EXCEPTION'
            ];
        }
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
        
        $sql = "SELECT m.* FROM `core_menus` m
            INNER JOIN `core_rol_menu` rm ON m.id = rm.menu_id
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
        $stmt = mysqli_prepare($this->conn, "SELECT COUNT(*) as count FROM `core_menus` WHERE menu_padre_id = ? AND estatus = 'A'");
        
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
    public function existeNombreMenu($nombre, $excluirId = null) 
    {
        try {
        $sql = "SELECT COUNT(*) as count FROM `core_menus` WHERE nombre_menu = ? AND estatus = 'A'";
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
     * Valida que no se cree un ciclo en la jerarquía de menús
     * @param int $menuId ID del menú que se está editando
     * @param int $menuPadreId ID del menú padre propuesto
     * @return bool true si es válido (no hay ciclo), false si hay ciclo
     */
    private function validarAntiCiclos($menuId, $menuPadreId) 
    {
        try {
            // Si no hay menú padre, no puede haber ciclo
            if (empty($menuPadreId)) {
                return true;
            }
            
            // Si el menú padre es el mismo menú, es un ciclo directo
            if ($menuId == $menuPadreId) {
                return false;
            }
            
            // Verificar si el menú padre propuesto es descendiente del menú actual
            return !$this->esDescendiente($menuId, $menuPadreId);
            
        } catch (Exception $e) {
            error_log("Error al validar anti-ciclos: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verifica si un menú es descendiente de otro (recursivamente)
     * @param int $menuAncestro ID del menú ancestro
     * @param int $menuDescendiente ID del menú que se verifica si es descendiente
     * @return bool true si es descendiente, false si no
     */
    private function esDescendiente($menuAncestro, $menuDescendiente) 
    {
        try {
            // Obtener el menú padre del posible descendiente
        $sql = "SELECT menu_padre_id FROM `core_menus` WHERE id = ? AND estatus = 'A'";
            $stmt = mysqli_prepare($this->conn, $sql);
            
            if (!$stmt) {
                error_log("Error al preparar consulta esDescendiente: " . $this->conn->error);
                return false;
            }
            
            mysqli_stmt_bind_param($stmt, "i", $menuDescendiente);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            
            // Si no tiene padre, no es descendiente
            if (!$row || empty($row['menu_padre_id'])) {
                return false;
            }
            
            $padreActual = $row['menu_padre_id'];
            
            // Si el padre actual es el ancestro buscado, es descendiente
            if ($padreActual == $menuAncestro) {
                return true;
            }
            
            // Verificar recursivamente hacia arriba en la jerarquía
            return $this->esDescendiente($menuAncestro, $padreActual);
            
        } catch (Exception $e) {
            error_log("Error al verificar descendiente: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Valida que el orden sea único en el mismo nivel jerárquico
     * @param int $orden Orden a validar
     * @param int $menuPadreId ID del menú padre (null para menús principales)
     * @param int $excluirId ID del menú a excluir (para actualizaciones)
     * @return bool true si el orden es válido, false si está duplicado
     */
    public function validarOrdenUnico($orden, $menuPadreId = null, $excluirId = null) 
    {
        try {
        $sql = "SELECT COUNT(*) as count FROM `core_menus` WHERE orden = ? AND estatus = 'A'";
            $params = [$orden];
            $types = "i";
            
            // Agregar condición para el mismo nivel jerárquico
            if ($menuPadreId === null) {
                $sql .= " AND (menu_padre_id IS NULL OR menu_padre_id = 0)";
            } else {
                $sql .= " AND menu_padre_id = ?";
                $params[] = $menuPadreId;
                $types .= "i";
            }
            
            // Excluir el menú actual en caso de actualización
            if ($excluirId !== null) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
                $types .= "i";
            }
            
            $stmt = mysqli_prepare($this->conn, $sql);
            if (!$stmt) {
                error_log("Error preparando consulta de orden único: " . $this->conn->error);
                return true; // En caso de error, permitir la operación
            }
            
            mysqli_stmt_bind_param($stmt, $types, ...$params);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            
            return $row['count'] == 0;
            
        } catch (Exception $e) {
            error_log("Error al validar orden único: " . $e->getMessage());
            return true; // En caso de error, permitir la operación
        }
    }
    
    /**
     * Obtiene el siguiente orden disponible en el mismo nivel jerárquico
     * @param int|null $menuPadreId ID del menú padre o null para menús principales
     * @return int Siguiente número de orden (>= 1)
     */
    public function getNextOrder($menuPadreId = null)
    {
        try {
            if ($menuPadreId === null) {
        $sql = "SELECT MAX(orden) AS max_orden FROM `core_menus` WHERE estatus = 'A' AND (menu_padre_id IS NULL OR menu_padre_id = 0)";
                $stmt = mysqli_prepare($this->conn, $sql);
                if (!$stmt) {
                    error_log("Error preparando consulta getNextOrder (principal): " . $this->conn->error);
                    return 1;
                }
            } else {
        $sql = "SELECT MAX(orden) AS max_orden FROM `core_menus` WHERE estatus = 'A' AND menu_padre_id = ?";
                $stmt = mysqli_prepare($this->conn, $sql);
                if (!$stmt) {
                    error_log("Error preparando consulta getNextOrder (submenu): " . $this->conn->error);
                    return 1;
                }
                mysqli_stmt_bind_param($stmt, "i", $menuPadreId);
            }
            
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
            $row = mysqli_fetch_assoc($result);
            mysqli_stmt_close($stmt);
            
            $max = isset($row['max_orden']) && $row['max_orden'] !== null ? intval($row['max_orden']) : 0;
            return $max > 0 ? $max + 1 : 1;
            
        } catch (Exception $e) {
            error_log("Error al obtener siguiente orden: " . $e->getMessage());
            return 1; // fallback seguro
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
