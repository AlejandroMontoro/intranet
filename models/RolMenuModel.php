<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Modelo para gestión de asignaciones de menús a roles
 * Maneja las operaciones CRUD para la tabla rol_menu
 */

class RolMenuModel
{
    private $conn;
    
    public function __construct()
    {
        $this->conn = getDbConnection();
    }
    
    /**
     * Obtiene todos los roles disponibles
     * @return array Lista de roles
     */
    public function getAllRoles()
    {
        try {
            $sql = "SELECT id, nombre, descripcion, estatus, fecha_creacion 
                    FROM `core_roles` 
                    WHERE estatus = 'A' 
                    ORDER BY nombre";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener roles: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene todos los menús disponibles organizados jerárquicamente
     * @return array Lista de menús con estructura jerárquica
     */
    public function getAllMenus()
    {
        try {
            $sql = "SELECT 
                        m.id, 
                        m.nombre_menu, 
                        m.url, 
                        m.icono, 
                        m.menu_padre_id, 
                        m.orden, 
                        m.estatus,
                        CASE 
                            WHEN m.menu_padre_id IS NULL THEN m.nombre_menu
                            ELSE CONCAT('└─ ', m.nombre_menu, ' (', p.nombre_menu, ')')
                        END as nombre_display,
                        CASE 
                            WHEN m.menu_padre_id IS NULL THEN 'Principal'
                            ELSE 'Submenú'
                        END as tipo_menu
                    FROM `core_menus` m
                    LEFT JOIN `core_menus` p ON m.menu_padre_id = p.id
                    WHERE m.estatus = 'A' 
                    ORDER BY 
                        COALESCE(m.menu_padre_id, m.id), 
                        CASE WHEN m.menu_padre_id IS NULL THEN 0 ELSE 1 END,
                        m.orden, 
                        m.nombre_menu";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener menús: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene todas las asignaciones con información de roles y menús
     * @return array Lista de asignaciones completas
     */
    public function getAllAssignments()
    {
        try {
            $sql = "SELECT 
                        rm.rol_id,
                        rm.menu_id,
                        r.nombre as rol_nombre,
                        r.descripcion as rol_descripcion,
                        m.nombre_menu as menu_nombre,
                        m.url as menu_url,
                        m.data_url,
                        m.icono as menu_icono,
                        m.orden as menu_orden,
                        CASE 
                            WHEN m.menu_padre_id IS NULL THEN 'Principal'
                            ELSE 'Submenu'
                        END as nivel,
                        rm.fecha_registro
                    FROM `core_rol_menu` rm
                    INNER JOIN `core_roles` r ON rm.rol_id = r.id
                    INNER JOIN `core_menus` m ON rm.menu_id = m.id
                    WHERE r.estatus = 'A' AND m.estatus = 'A'
                    ORDER BY r.nombre, m.orden, m.nombre_menu";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener asignaciones: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene los menús asignados a un rol específico
     * @param int $rolId ID del rol
     * @return array Lista de IDs de menús asignados
     */
    public function getMenusByRole($rolId)
    {
        try {
            $sql = "SELECT m.id, m.nombre_menu, m.url, m.icono, m.orden 
                    FROM `core_menus` m 
                    INNER JOIN `core_rol_menu` rm ON m.id = rm.menu_id 
                    WHERE rm.rol_id = ? AND m.estatus = 'A' 
                    ORDER BY m.orden, m.nombre_menu";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $rolId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener menús por rol: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Obtiene los roles que tienen acceso a un menú específico
     * @param int $menuId ID del menú
     * @return array Lista de roles con acceso al menú
     */
    public function getRolesByMenu($menuId)
    {
        try {
            $sql = "SELECT rm.rol_id, r.nombre, r.descripcion
                    FROM `core_rol_menu` rm
                    INNER JOIN `core_roles` r ON rm.rol_id = r.id
                    WHERE rm.menu_id = ? AND r.estatus = 'A'
                    ORDER BY r.nombre";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $menuId);
            $stmt->execute();
            $result = $stmt->get_result();
            
            return $result->fetch_all(MYSQLI_ASSOC);
        } catch (Exception $e) {
            error_log("Error al obtener roles por menú: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Asigna un menú a un rol
     * @param int $rolId ID del rol
     * @param int $menuId ID del menú
     * @param int $usuarioRegistra ID del usuario que registra
     * @return array Resultado con success, message y code
     */
    public function assignMenuToRole($rolId, $menuId, $usuarioRegistra = 1)
    {
        try {
            // Verificar si ya existe la asignación
            if ($this->isMenuAssignedToRole($rolId, $menuId)) {
                return [
                    'success' => false,
                    'message' => 'Este menú ya está asignado al rol seleccionado',
                    'code' => 'ALREADY_ASSIGNED'
                ];
            }
            
            $sql = "INSERT INTO `core_rol_menu` (rol_id, menu_id, usuario_registra, fecha_registro) 
                    VALUES (?, ?, ?, NOW())";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("iii", $rolId, $menuId, $usuarioRegistra);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Menú asignado correctamente al rol',
                    'code' => 'SUCCESS'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al guardar la asignación en la base de datos',
                    'code' => 'DB_ERROR'
                ];
            }
        } catch (Exception $e) {
            error_log("Error al asignar menú a rol: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno del servidor al procesar la asignación',
                'code' => 'EXCEPTION'
            ];
        }
    }
    
    /**
     * Remueve la asignación de un menú a un rol
     * @param int $rolId ID del rol
     * @param int $menuId ID del menú
     * @return bool True si se removió correctamente
     */
    public function removeMenuFromRole($rolId, $menuId)
    {
        try {
            $sql = "DELETE FROM `core_rol_menu` 
                    WHERE rol_id = ? AND menu_id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $rolId, $menuId);
            
            return $stmt->execute() && $stmt->affected_rows > 0;
        } catch (Exception $e) {
            error_log("Error al remover menú de rol: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualiza masivamente las asignaciones de menús para un rol
     * @param int $rolId ID del rol
     * @param array $menuIds Array de IDs de menús a asignar
     * @param int $usuarioRegistra ID del usuario que registra
     * @return bool True si se actualizó correctamente
     */
    public function updateRoleMenus($rolId, $menuIds, $usuarioRegistra = 1)
    {
        try {
            $this->conn->begin_transaction();
            
            // Eliminar todas las asignaciones actuales del rol
            $sql = "DELETE FROM `core_rol_menu` WHERE rol_id = ?";
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("i", $rolId);
            $stmt->execute();
            
            // Asignar los nuevos menús
            if (!empty($menuIds)) {
                $sql = "INSERT INTO `core_rol_menu` (rol_id, menu_id, usuario_registra, fecha_registro) 
                        VALUES (?, ?, ?, NOW())";
                
                $stmt = $this->conn->prepare($sql);
                
                foreach ($menuIds as $menuId) {
                    $stmt->bind_param("iii", $rolId, $menuId, $usuarioRegistra);
                    $stmt->execute();
                }
            }
            
            $this->conn->commit();
            return true;
        } catch (Exception $e) {
            $this->conn->rollback();
            error_log("Error al actualizar menús del rol: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Verifica si un menú está asignado a un rol
     * @param int $rolId ID del rol
     * @param int $menuId ID del menú
     * @return bool True si está asignado
     */
    public function isMenuAssignedToRole($rolId, $menuId)
    {
        try {
            $sql = "SELECT COUNT(*) as count 
                    FROM `core_rol_menu` 
                    WHERE rol_id = ? AND menu_id = ?";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->bind_param("ii", $rolId, $menuId);
            $stmt->execute();
            
            $result = $stmt->get_result()->fetch_assoc();
            return $result['count'] > 0;
        } catch (Exception $e) {
            error_log("Error al verificar asignación: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Obtiene estadísticas de asignaciones
     * @return array Estadísticas del sistema
     */
    public function getAssignmentStats()
    {
        try {
            $stats = [];
            
            // Total de roles activos
            $sql = "SELECT COUNT(*) as total FROM `core_roles` WHERE estatus = 'A'";
            $result = $this->conn->query($sql);
            $stats['total_roles'] = $result->fetch_assoc()['total'];
            
            // Total de menús activos
            $sql = "SELECT COUNT(*) as total FROM `core_menus` WHERE estatus = 'A'";
            $result = $this->conn->query($sql);
            $stats['total_menus'] = $result->fetch_assoc()['total'];
            
            // Total de asignaciones
            $sql = "SELECT COUNT(*) as total FROM `core_rol_menu`";
            $result = $this->conn->query($sql);
            $stats['total_assignments'] = $result->fetch_assoc()['total'];
            
            // Roles sin menús asignados
            $sql = "SELECT COUNT(*) as total 
                    FROM `core_roles` r 
                    WHERE r.estatus = 'A' 
                    AND r.id NOT IN (SELECT DISTINCT rol_id FROM `core_rol_menu`)";
            $result = $this->conn->query($sql);
            $stats['roles_without_menus'] = $result->fetch_assoc()['total'];
            
            return $stats;
        } catch (Exception $e) {
            error_log("Error al obtener estadísticas: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Construye la jerarquía de menús
     * @param array $menus Lista plana de menús
     * @param int $parentId ID del menú padre (null para raíz)
     * @return array Estructura jerárquica de menús
     */
    private function buildMenuHierarchy($menus, $parentId = null)
    {
        $hierarchy = [];
        
        foreach ($menus as $menu) {
            if ($menu['menu_padre_id'] == $parentId) {
                $menu['children'] = $this->buildMenuHierarchy($menus, $menu['id']);
                $hierarchy[] = $menu;
            }
        }
        
        return $hierarchy;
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
        $stmt = $this->conn->prepare("SELECT * FROM `core_menus` WHERE id = ? AND estatus = 'A'");
        if (!$stmt) {
            throw new Exception('Error en preparación de consulta: ' . $this->conn->error);
        }
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $result = $stmt->get_result();
        $menu = $result->fetch_assoc();
        $stmt->close();
        return $menu;
    }
    
    /**
     * Destructor de la clase
     */
    public function __destruct()
    {
        if ($this->conn && !$this->conn->connect_error) {
            $this->conn->close();
        }
    }
}
?>