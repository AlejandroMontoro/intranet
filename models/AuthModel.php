<?php
class AuthModel {
    public function validarUsuario($usuario, $password) {
        $conn = getDbConnection(); // Obtenemos la conexión desde config.php
        
        // Verificar si la conexión es válida
        if (!$conn) {
            error_log("Error de conexión a la base de datos");
            return false;
        }
        
        // Consulta SQL corregida - usando username en lugar de usuario
        $stmt = $conn->prepare("SELECT id, password FROM usuarios WHERE username = ?");
        
        // Verificar si la preparación fue exitosa
        if ($stmt === false) {
            error_log("Error en la preparación de la consulta: " . $conn->error);
            return false;
        }
        
        $stmt->bind_param("s", $usuario);
        $stmt->execute();
        $result = $stmt->get_result();
        $usuarioData = $result->fetch_assoc();
        
        // Para depuración
        if (!$usuarioData) {
            error_log("Usuario no encontrado: $usuario");
            return false;
        }
        
        // Temporalmente, para pruebas, permitir contraseñas sin hash
        if ($usuarioData) {
            // Si la contraseña está hasheada
            if (password_verify($password, $usuarioData['password'])) {
                return $usuarioData;
            }
            // Si la contraseña está en texto plano (solo para desarrollo)
            else if ($password === $usuarioData['password']) {
                return $usuarioData;
            }
        }
        
        return false;
    }
}
