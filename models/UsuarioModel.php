<?php
/**
 * Modelo de Usuario
 * Maneja las operaciones CRUD para usuarios del sistema
 * 
 * Nueva estructura de tabla usuarios:
 * - id_usuario (INT, PRIMARY KEY, NO AUTO_INCREMENT)
 * - password (VARCHAR) - Contraseña hasheada
 * - nombres (VARCHAR) - Nombres del usuario
 * - apellidos (VARCHAR) - Apellidos del usuario
 * - email (VARCHAR) - Correo electrónico
 * - activo (TINYINT) - Estado del usuario
 * - fecha_creacion (TIMESTAMP) - Fecha de creación
 * - ultimo_login (TIMESTAMP) - Último acceso
 */

require_once __DIR__ . '/../config/config.php';

class UsuarioModel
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
     * Obtiene un usuario por su ID
     * @param int $id_usuario ID del usuario
     * @return array|null Datos del usuario o null si no existe
     */
    public function obtenerPorId($id_usuario) 
    {
        $stmt = $this->conn->prepare("SELECT id_usuario, nombres, apellidos, email, estatus, fecha_creacion, ultimo_login FROM `core_usuarios` WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();

        return $usuario;
    }

    /**
     * Obtiene un usuario por su email
     * @param string $email Email del usuario
     * @return array|null Datos del usuario o null si no existe
     */
    public function obtenerPorEmail($email) 
    {
        $stmt = $this->conn->prepare("SELECT id_usuario, nombres, apellidos, email, estatus, fecha_creacion, ultimo_login FROM `core_usuarios` WHERE email = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();

        return $usuario;
    }

    /**
     * Obtiene todos los usuarios
     * @return array Lista de usuarios
     */
    public function obtenerTodos() 
    {
        $stmt = $this->conn->prepare("SELECT id_usuario, nombres, apellidos, email, estatus, fecha_creacion, ultimo_login FROM `core_usuarios` ORDER BY nombres, apellidos");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $usuarios = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();

        return $usuarios;
    }

    /**
     * Crea un nuevo usuario
     * @param array $datos Datos del usuario
     * @return bool True si se creó exitosamente
     */
    public function crear($datos) 
    {
        $stmt = $this->conn->prepare("INSERT INTO `core_usuarios` (id_usuario, password, nombres, apellidos, email, estatus) VALUES (?, ?, ?, ?, ?, ?)");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        // Hash de la contraseña usando método consistente
        require_once __DIR__ . '/AuthModel.php';
        $passwordHash = AuthModel::hashPassword($datos['password']);

        $estatus = $datos['estatus'] ?? 'A';
        $emailOpt = (isset($datos['email']) && trim((string)$datos['email']) !== '') ? trim((string)$datos['email']) : null;
        
        $stmt->bind_param("isssss", 
            $datos['id_usuario'],
            $passwordHash,
            $datos['nombres'],
            $datos['apellidos'],
            $emailOpt,
            $estatus
        );

        $resultado = $stmt->execute();
        if ($resultado === false) {
            $err = $stmt->error ?: $this->conn->error;
            $stmt->close();
            throw new Exception('Error al ejecutar inserción: ' . $err);
        }
        $stmt->close();

        return $resultado;
    }

    /**
     * Actualiza un usuario existente
     * @param int $id_usuario ID del usuario
     * @param array $datos Datos a actualizar
     * @return bool True si se actualizó exitosamente
     */
    public function actualizar($id_usuario, $datos) 
    {
        $campos = [];
        $valores = [];
        $tipos = '';

        // Construir consulta dinámicamente
        if (isset($datos['nombres'])) {
            $campos[] = 'nombres = ?';
            $valores[] = $datos['nombres'];
            $tipos .= 's';
        }

        if (isset($datos['apellidos'])) {
            $campos[] = 'apellidos = ?';
            $valores[] = $datos['apellidos'];
            $tipos .= 's';
        }

        if (isset($datos['email'])) {
            $campos[] = 'email = ?';
            $valores[] = (trim((string)$datos['email']) !== '') ? trim((string)$datos['email']) : null;
            $tipos .= 's';
        }

        if (isset($datos['password'])) {
            $campos[] = 'password = ?';
            require_once __DIR__ . '/AuthModel.php';
            $valores[] = AuthModel::hashPassword($datos['password']);
            $tipos .= 's';
        }

        if (isset($datos['estatus'])) {
            $campos[] = 'estatus = ?';
            $valores[] = $datos['estatus'];
            $tipos .= 's';
        }

        if (empty($campos)) {
            return false;
        }

        $sql = "UPDATE `core_usuarios` SET " . implode(', ', $campos) . " WHERE id_usuario = ?";
        $valores[] = $id_usuario;
        $tipos .= 'i';

        $stmt = $this->conn->prepare($sql);
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param($tipos, ...$valores);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Elimina un usuario (soft delete)
     * @param int $id_usuario ID del usuario
     * @return bool True si se eliminó exitosamente
     */
    public function eliminar($id_usuario) 
    {
        $stmt = $this->conn->prepare("UPDATE `core_usuarios` SET estatus = 'D' WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Verifica si un usuario existe
     * @param int $id_usuario ID del usuario
     * @return bool True si existe
     */
    public function existe($id_usuario) 
    {
        $stmt = $this->conn->prepare("SELECT 1 FROM `core_usuarios` WHERE id_usuario = ? LIMIT 1");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $existe = $result->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    /**
     * Verifica si un email ya está en uso
     * @param string $email Email a verificar
     * @param int|null $excluir_id ID de usuario a excluir de la verificación
     * @return bool True si el email está en uso
     */
    public function emailEnUso($email, $excluir_id = null) 
    {
        if ($excluir_id) {
        $stmt = $this->conn->prepare("SELECT 1 FROM `core_usuarios` WHERE email = ? AND id_usuario != ? LIMIT 1");
            $stmt->bind_param("si", $email, $excluir_id);
        } else {
        $stmt = $this->conn->prepare("SELECT 1 FROM `core_usuarios` WHERE email = ? LIMIT 1");
            $stmt->bind_param("s", $email);
        }
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->execute();
        $result = $stmt->get_result();
        $existe = $result->num_rows > 0;
        $stmt->close();

        return $existe;
    }

    /**
     * Actualiza la fecha de último login
     * @param int $id_usuario ID del usuario
     * @return bool True si se actualizó exitosamente
     */
    public function actualizarUltimoLogin($id_usuario) 
    {
        $stmt = $this->conn->prepare("UPDATE `core_usuarios` SET ultimo_login = NOW() WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Actualiza el perfil del usuario
     * @param int $id_usuario ID del usuario
     * @param string $nombres Nombres del usuario
     * @param string $apellidos Apellidos del usuario
     * @param string $email Email del usuario
     * @return bool True si se actualizó exitosamente
     */
    public function actualizarPerfil($id_usuario, $nombres, $apellidos, $email) 
    {
        $stmt = $this->conn->prepare("UPDATE `core_usuarios` SET nombres = ?, apellidos = ?, email = ? WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("sssi", $nombres, $apellidos, $email, $id_usuario);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Verifica la contraseña actual del usuario
     * @param int $id_usuario ID del usuario
     * @param string $password Contraseña a verificar
     * @return bool True si la contraseña es correcta
     */
    public function verificarPassword($id_usuario, $password) 
    {
        $stmt = $this->conn->prepare("SELECT password FROM `core_usuarios` WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();

        if (!$usuario) {
            return false;
        }

        return password_verify($password, $usuario['password']);
    }

    /**
     * Cambia la contraseña del usuario
     * @param int $id_usuario ID del usuario
     * @param string $nueva_password Nueva contraseña
     * @return bool True si se cambió exitosamente
     */
    public function cambiarPassword($id_usuario, $nueva_password) 
    {
        require_once __DIR__ . '/AuthModel.php';
        $passwordHash = AuthModel::hashPassword($nueva_password);
        
        $stmt = $this->conn->prepare("UPDATE `core_usuarios` SET password = ? WHERE id_usuario = ?");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("si", $passwordHash, $id_usuario);
        $resultado = $stmt->execute();
        $stmt->close();

        return $resultado;
    }

    /**
     * Obtiene los datos completos del usuario incluyendo información del rol
     * @param int $id_usuario ID del usuario
     * @return array|null Datos completos del usuario
     */
    public function obtenerDatosCompletos($id_usuario) 
    {
        $stmt = $this->conn->prepare("
            SELECT u.id_usuario, u.nombres, u.apellidos, u.email, u.estatus as estado, 
                   u.fecha_creacion, u.ultimo_login as ultimo_acceso,
                   CONCAT(u.nombres, ' ', u.apellidos) as nombre_completo,
                   CONCAT(u.id_usuario) as usuario,
                   'Usuario' as rol_nombre
            FROM `core_usuarios` u
            WHERE u.id_usuario = ?
        ");
        
        if (!$stmt) {
            throw new Exception('Error preparando consulta: ' . $this->conn->error);
        }

        $stmt->bind_param("i", $id_usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuario = $result->fetch_assoc();
        $stmt->close();

        return $usuario;
    }

    /**
     * Verifica si un email existe para otro usuario
     * @param string $email Email a verificar
     * @param int $excluir_id ID del usuario a excluir
     * @return bool True si el email existe para otro usuario
     */
    public function emailExiste($email, $excluir_id) 
    {
        return $this->emailEnUso($email, $excluir_id);
    }

    /**
     * Registra una actividad del usuario
     * @param int $id_usuario ID del usuario
     * @param string $descripcion Descripción de la actividad
     * @return bool True si se registró exitosamente
     */
    public function registrarActividad($id_usuario, $descripcion) 
    {
        // Por ahora solo registramos en logs, en el futuro se puede crear una tabla de actividades
        error_log("Actividad usuario $id_usuario: $descripcion");
        return true;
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
