<?php
require_once __DIR__ . '/../config/config.php';
/**
 * Servicio de Email del Sistema Core
 * 
 * Maneja el envío de correos electrónicos del sistema
 * usando SMTP con autenticación cuando está disponible.
 */

class EmailService {
    private $config;
    private $fromEmail;
    private $fromName;
    private $configModel;
    
    public function __construct() {
        $this->loadConfig();
        $this->loadConfigModel();
    }
    
    /**
     * Carga la configuración SMTP desde variables de entorno o valores por defecto
     */
    private function loadConfig() {
        $this->config = [
            'host' => $_ENV['MAIL_HOST'] ?? 'smtp.gmail.com',
            'port' => $_ENV['MAIL_PORT'] ?? 587,
            'username' => $_ENV['MAIL_USERNAME'] ?? '',
            'password' => $_ENV['MAIL_PASSWORD'] ?? '',
            'encryption' => $_ENV['MAIL_ENCRYPTION'] ?? 'tls',
            'timeout' => 30
        ];
        
        // Evitar referencias por defecto a dominios específicos del contenedor
        $this->fromEmail = $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@localhost';
        $this->fromName = $_ENV['MAIL_FROM_NAME'] ?? getSystemNameOrDefault('Core');
    }
    
    /**
     * Carga el modelo de configuración para obtener emails de destino desde BD
     */
    private function loadConfigModel() {
        require_once __DIR__ . '/../models/ConfiguracionSistemaModel.php';
        $this->configModel = new ConfiguracionSistemaModel();
    }
    
    /**
     * Configura PHP para usar SMTP a través de sendmail
     */
    private function configurarSMTP() {
        // Logs de configuración solo en modo debug
        $debugEnabled = (defined('APP_DEBUG') && APP_DEBUG === true) || (isset($_ENV['APP_DEBUG']) && $_ENV['APP_DEBUG'] === true);
        if ($debugEnabled) {
            error_log("[SMTP DEBUG] Configurando SMTP...");
            error_log("[SMTP DEBUG] Host: " . $this->config['host']);
            // Evitar exponer password; username solo se muestra en modo debug
            error_log("[SMTP DEBUG] Username: " . ($this->config['username'] !== '' ? '[configured]' : '[empty]'));
        }
        
        // En Windows con XAMPP, usamos sendmail para SMTP con autenticación
        if (!empty($this->config['username']) && !empty($this->config['password'])) {
            // Configurar sendmail como método de envío
            $sendmailPath = '"C:\xampp\sendmail\sendmail.exe" -t';
            ini_set('sendmail_path', $sendmailPath);
            if ($debugEnabled) {
                error_log("[SMTP DEBUG] Configurado sendmail_path: " . $sendmailPath);
            }
            
            // Configurar sendmail.ini si existe
            $this->configurarSendmail();
        } else {
            // Fallback a configuración SMTP directa (sin autenticación)
            ini_set('SMTP', $this->config['host']);
            ini_set('smtp_port', $this->config['port']);
            if ($debugEnabled) {
                error_log("[SMTP DEBUG] Configurado SMTP directo: " . $this->config['host'] . ":" . $this->config['port']);
            }
        }
        
        // Verificar configuración final
        if ($debugEnabled) {
            error_log("[SMTP DEBUG] sendmail_path final: " . ini_get('sendmail_path'));
            error_log("[SMTP DEBUG] SMTP final: " . ini_get('SMTP'));
        }
    }
    
    /**
     * Configura sendmail.ini para XAMPP
     */
    private function configurarSendmail() {
        $sendmailIni = 'C:\xampp\sendmail\sendmail.ini';
        if (file_exists($sendmailIni)) {
            $config = [
                'smtp_server' => $this->config['host'],
                'smtp_port' => $this->config['port'],
                'auth_username' => $this->config['username'],
                'auth_password' => $this->config['password'],
                'force_sender' => $this->fromEmail
            ];
            
            // Leer configuración actual
            $contenido = file_get_contents($sendmailIni);
            
            // Actualizar configuración
            foreach ($config as $key => $value) {
                $pattern = '/^' . preg_quote($key) . '=.*$/m';
                $replacement = $key . '=' . $value;
                
                if (preg_match($pattern, $contenido)) {
                    $contenido = preg_replace($pattern, $replacement, $contenido);
                } else {
                    $contenido .= "\n" . $replacement;
                }
            }
            
            // Escribir configuración actualizada
            file_put_contents($sendmailIni, $contenido);
        }
    }
    
    /**
     * Envía un email de recuperación de contraseña (contenido plano)
     * 
     * @param array $userData Datos del usuario (debe incluir 'email', 'nombres', 'apellidos')
     * @param string $newPassword Nueva contraseña generada
     * @param array $ccEmails Emails adicionales para copia (opcional, si no se proporciona usa los de la BD)
     * @return array Resultado del envío con success, message y detalles
     */
    public function enviarRecuperacionPassword($userData, $newPassword, $ccEmails = []) {
        try {
            // Validar datos requeridos
            if (empty($userData['email']) || empty($userData['nombres']) || empty($newPassword)) {
                return [
                    'success' => false,
                    'message' => 'Datos insuficientes para enviar el email',
                    'details' => 'Email, nombres y nueva contraseña son requeridos'
                ];
            }
            
            // Obtener emails de copia desde la base de datos si no se proporcionaron
            if (empty($ccEmails)) {
                $ccEmails = $this->configModel->obtenerTodosLosEmailsNotificacion();
            }
            
            // Preparar contenido del email (solo texto plano)
            $subject = 'Recuperación de Contraseña - ' . getSystemNameOrDefault('Core');
            $textBody = $this->generarTextoRecuperacion($userData, $newPassword);
            
            // Preparar destinatarios
            $toEmail = $userData['email'];
            $toName = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
            
            // Intentar envío (solo texto plano)
            $resultado = $this->enviarEmail($toEmail, $toName, $subject, $textBody, $ccEmails);
            
            // Log del resultado
            $this->logEnvio($resultado, $toEmail, $subject);
            
            return $resultado;
            
        } catch (Exception $e) {
            error_log("Error en EmailService::enviarRecuperacionPassword: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Error interno al enviar el email',
                'details' => $e->getMessage()
            ];
        }
    }
    
    /**
     * Envía un email usando la configuración SMTP (contenido plano)
     */
    private function enviarEmail($toEmail, $toName, $subject, $textBody, $ccEmails = []) {
        return $this->enviarEmailSMTP($toEmail, $toName, $subject, $textBody, $ccEmails);
    }
    
    /**
     * Envía email usando SMTPMailer con autenticación (contenido plano)
     */
    private function enviarEmailSMTP($toEmail, $toName, $subject, $textBody, $ccEmails = []) {
        try {
            // Incluir la clase SMTPMailer
            require_once __DIR__ . '/SMTPMailer.php';
            
            // Configuración SMTP
            $smtpConfig = [
                'host' => $this->config['host'],
                'port' => $this->config['port'],
                'username' => $this->config['username'],
                'password' => $this->config['password'],
                'encryption' => $this->config['encryption'],
                'timeout' => 30,
                'debug' => false // Cambiar a true para debug
            ];
            
            // Crear instancia del mailer
            $mailer = new SMTPMailer($smtpConfig);
            
            // Preparar headers (texto plano)
            $headers = [
                'From' => "{$this->fromName} <{$this->fromEmail}>",
                'Reply-To' => $this->fromEmail,
                'Content-Type' => 'text/plain; charset=UTF-8',
                'MIME-Version' => '1.0'
            ];
            
            // Agregar CC si existe
            if (!empty($ccEmails)) {
                $headers['Cc'] = implode(', ', $ccEmails);
            }
            
            // Enviar email (solo texto)
            $result = $mailer->sendMail($toEmail, $subject, $textBody, $headers);
            
            if ($result) {
                return [
                    'success' => true,
                    'message' => 'Email enviado exitosamente usando SMTP con autenticación',
                    'details' => "Enviado a: {$toEmail}" . (!empty($ccEmails) ? ", CC: " . implode(', ', $ccEmails) : '')
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al enviar el email',
                    'details' => 'SMTPMailer retornó false'
                ];
            }
            
        } catch (Exception $e) {
            return [
                'success' => false,
                'message' => 'Error en envío SMTP: ' . $e->getMessage(),
                'details' => 'Servidor: ' . $this->config['host'] . ':' . $this->config['port']
            ];
        }
    }
    

    
    
    /**
     * Genera el contenido en texto plano para el email de recuperación
     */
    private function generarTextoRecuperacion($userData, $newPassword) {
        $nombreCompleto = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
        $fechaActual = date('Y-m-d H:i');
        $systemName = getSystemNameOrDefault('Core');
        $systemDescription = defined('APP_DESCRIPTION') ? APP_DESCRIPTION : 'Sistema de Gestión';
        $systemNameUpper = mb_strtoupper($systemName, 'UTF-8');
        
        return "
{$systemNameUpper} - RECUPERACIÓN DE CONTRASEÑA

Estimado/a {$nombreCompleto},

Hemos recibido una solicitud para restablecer la contraseña de su cuenta en el sistema {$systemName}.

SU NUEVA CONTRASEÑA TEMPORAL ES: {$newPassword}

IMPORTANTE:
- Esta es una contraseña temporal generada automáticamente
- Por seguridad, le recomendamos cambiarla inmediatamente después de iniciar sesión
- Puede cambiar su contraseña desde su perfil de usuario
- Si no solicitó este cambio, contacte al administrador del sistema

Para acceder al sistema, visite: " . BASE_URL . "

Si tiene alguna pregunta o necesita asistencia, no dude en contactar al equipo de soporte.

---
Este email fue enviado automáticamente el {$fechaActual}
{$systemName} - {$systemDescription}
Por favor, no responda a este email.
        ";
    }
    
    /**
     * Registra el resultado del envío en los logs
     */
    private function logEnvio($resultado, $email, $subject) {
        $status = $resultado['success'] ? 'ÉXITO' : 'ERROR';
        $mensaje = "[EMAIL {$status}] Para: {$email} | Asunto: {$subject} | " . $resultado['message'];
        
        if (!$resultado['success']) {
            error_log($mensaje);
        } else {
            // En desarrollo, log de éxito también
            if (($_ENV['APP_DEBUG'] ?? false) || ($_ENV['APP_ENV'] ?? '') === 'development') {
                error_log($mensaje);
            }
        }
    }
    
    /**
     * Valida una dirección de email
     */
    public static function validarEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Genera una contraseña temporal segura
     */
    public static function generarPasswordTemporal($longitud = 12) {
        // Caracteres permitidos (sin caracteres ambiguos como 0, O, l, I)
        $caracteres = 'abcdefghijkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        
        for ($i = 0; $i < $longitud; $i++) {
            $password .= $caracteres[random_int(0, strlen($caracteres) - 1)];
        }
        
        return $password;
    }
}