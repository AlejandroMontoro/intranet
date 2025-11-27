<?php
require_once __DIR__ . '/../config/config.php';

class RolModel {
    private $pdo;
    
    public function __construct() {
        try {
            $this->pdo = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            error_log("Error de conexión en RolModel: " . $e->getMessage());
            throw new Exception("Error de conexión a la base de datos");
        }
    }
    
    /**
     * Obtener todos los roles con información adicional
     */
    public function obtenerTodosLosRoles() {
        try {
            $sql = "SELECT 
                        r.id,
                        r.nombre,
                        r.descripcion,
                        r.estatus,
                        r.fecha_creacion,
                        COUNT(ur.usuario_id) as total_usuarios
                    FROM `core_roles` r
                    LEFT JOIN `core_usuario_roles` ur ON r.id = ur.rol_id
                    GROUP BY r.id, r.nombre, r.descripcion, r.estatus, r.fecha_creacion
                    ORDER BY r.nombre ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener roles: " . $e->getMessage());
            throw new Exception("Error al obtener la lista de roles");
        }
    }
    
    /**
     * Obtener un rol por ID
     */
    public function obtenerRolPorId($id) {
        try {
            $sql = "SELECT * FROM `core_roles` WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$id]);
            return $stmt->fetch();
        } catch (PDOException $e) {
            error_log("Error al obtener rol por ID: " . $e->getMessage());
            throw new Exception("Error al obtener el rol");
        }
    }
    
    /**
     * Crear un nuevo rol
     */
    public function crearRol($nombre, $descripcion, $estatus = 'A') {
        try {
            // Verificar si el nombre del rol ya existe
            if ($this->existeNombreRol($nombre)) {
                throw new Exception("Ya existe un rol con ese nombre");
            }
            
            $sql = "INSERT INTO `core_roles` (nombre, descripcion, estatus) VALUES (?, ?, ?)";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$nombre, $descripcion, $estatus]);
            
            return $this->pdo->lastInsertId();
        } catch (PDOException $e) {
            error_log("Error al crear rol: " . $e->getMessage());
            throw new Exception("Error al crear el rol");
        }
    }
    
    /**
     * Actualizar un rol existente
     */
    public function actualizarRol($id, $nombre, $descripcion, $estatus) {
        try {
            // Verificar si el nombre del rol ya existe (excluyendo el rol actual)
            if ($this->existeNombreRol($nombre, $id)) {
                throw new Exception("Ya existe un rol con ese nombre");
            }
            
            $sql = "UPDATE `core_roles` SET nombre = ?, descripcion = ?, estatus = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$nombre, $descripcion, $estatus, $id]);
        } catch (PDOException $e) {
            error_log("Error al actualizar rol: " . $e->getMessage());
            throw new Exception("Error al actualizar el rol");
        }
    }
    
    /**
     * Eliminar un rol (solo si no tiene usuarios asignados)
     */
    public function eliminarRol($id) {
        try {
            // Verificar si el rol tiene usuarios asignados
            $usuariosAsignados = $this->contarUsuariosDelRol($id);
            if ($usuariosAsignados > 0) {
                throw new Exception("No se puede eliminar el rol porque tiene usuarios asignados");
            }
            
            // Eliminación lógica: cambiar estatus a 'B' (Baja) en lugar de DELETE físico
            $sql = "UPDATE `core_roles` SET estatus = 'B' WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error al eliminar rol: " . $e->getMessage());
            throw new Exception("Error al eliminar el rol");
        }
    }
    
    /**
     * Cambiar estado de un rol (activo/desactivado)
     */
    public function cambiarEstadoRol($id, $estatus) {
        try {
            // Validar que el estatus sea válido
            if (!in_array($estatus, ['A', 'D'])) {
                throw new Exception("Estatus inválido. Use 'A' para activo o 'D' para desactivado");
            }
            
            $sql = "UPDATE `core_roles` SET estatus = ? WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$estatus, $id]);
        } catch (PDOException $e) {
            error_log("Error al cambiar estado del rol: " . $e->getMessage());
            throw new Exception("Error al cambiar el estado del rol");
        }
    }

    /**
     * Cancelar un rol (cambiar a estado cancelado)
     */
    public function cancelarRol($id) {
        try {
            $sql = "UPDATE `core_roles` SET estatus = 'B' WHERE id = ?";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([$id]);
        } catch (PDOException $e) {
            error_log("Error al cancelar rol: " . $e->getMessage());
            throw new Exception("Error al cancelar el rol");
        }
    }
    
    /**
     * Verificar si existe un nombre de rol
     */
    private function existeNombreRol($nombre, $excluirId = null) {
        try {
            $sql = "SELECT COUNT(*) FROM `core_roles` WHERE nombre = ?";
            $params = [$nombre];
            
            if ($excluirId !== null) {
                $sql .= " AND id != ?";
                $params[] = $excluirId;
            }
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute($params);
            return $stmt->fetchColumn() > 0;
        } catch (PDOException $e) {
            error_log("Error al verificar nombre de rol: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Contar usuarios asignados a un rol
     */
    public function contarUsuariosDelRol($rolId) {
        try {
            $sql = "SELECT COUNT(*) FROM `core_usuario_roles` WHERE rol_id = ?";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$rolId]);
            return $stmt->fetchColumn();
        } catch (PDOException $e) {
            error_log("Error al contar usuarios del rol: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Obtener usuarios asignados a un rol
     */
    public function obtenerUsuariosDelRol($rolId) {
        try {
            // Primero obtener el nombre del rol
            $sqlRol = "SELECT nombre FROM `core_roles` WHERE id = ?";
            $stmtRol = $this->pdo->prepare($sqlRol);
            $stmtRol->execute([$rolId]);
            $rol = $stmtRol->fetch();
            
            if (!$rol) {
                throw new Exception("Rol no encontrado");
            }
            
            // Luego obtener los usuarios
            $sql = "SELECT 
                        u.id_usuario,
                        CONCAT(u.nombres, ' ', u.apellidos) as nombre,
                        u.email,
                        ur.fecha_asignacion
                    FROM `core_usuario_roles` ur
                    INNER JOIN `core_usuarios` u ON ur.usuario_id = u.id_usuario
                    WHERE ur.rol_id = ?
                    ORDER BY u.nombres, u.apellidos";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$rolId]);
            $usuarios = $stmt->fetchAll();
            
            return [
                'rol_nombre' => $rol['nombre'],
                'usuarios' => $usuarios
            ];
        } catch (PDOException $e) {
            error_log("Error al obtener usuarios del rol: " . $e->getMessage());
            throw new Exception("Error al obtener los usuarios del rol");
        }
    }
    
    /**
     * Obtener roles activos para selects
     */
    public function obtenerRolesActivos() {
        try {
            $sql = "SELECT id, nombre FROM `core_roles` WHERE estatus = 'A' ORDER BY nombre ASC";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener roles activos: " . $e->getMessage());
            throw new Exception("Error al obtener los roles activos");
        }
    }
    
    /**
     * Obtener roles de un usuario específico
     */
    public function obtenerRolesUsuario($idUsuario) {
        try {
            $sql = "SELECT r.id, r.nombre, r.descripcion 
                    FROM `core_roles` r 
                    INNER JOIN `core_usuario_roles` ur ON r.id = ur.rol_id 
                    WHERE ur.usuario_id = ? AND r.estatus = 'A'
                    ORDER BY r.nombre ASC";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([$idUsuario]);
            return $stmt->fetchAll();
        } catch (PDOException $e) {
            error_log("Error al obtener roles del usuario {$idUsuario}: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Asignar roles a un usuario
     */
    public function asignarRolesUsuario($idUsuario, $roles) {
        try {
            // Iniciar transacción
            $this->pdo->beginTransaction();
            
            // Primero eliminar roles existentes
            $sqlDelete = "DELETE FROM `core_usuario_roles` WHERE usuario_id = ?";
            $stmtDelete = $this->pdo->prepare($sqlDelete);
            $stmtDelete->execute([$idUsuario]);
            
            // Luego insertar los nuevos roles
            if (!empty($roles)) {
                $sqlInsert = "INSERT INTO `core_usuario_roles` (usuario_id, rol_id) VALUES (?, ?)";
                $stmtInsert = $this->pdo->prepare($sqlInsert);
                
                foreach ($roles as $rolId) {
                    $stmtInsert->execute([$idUsuario, $rolId]);
                }
            }
            
            // Confirmar transacción
            $this->pdo->commit();
            return true;
        } catch (PDOException $e) {
            // Revertir transacción en caso de error
            $this->pdo->rollBack();
            error_log("Error al asignar roles al usuario {$idUsuario}: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Actualizar roles de un usuario
     */
    public function actualizarRolesUsuario($idUsuario, $roles) {
        return $this->asignarRolesUsuario($idUsuario, $roles);
    }
}
?>