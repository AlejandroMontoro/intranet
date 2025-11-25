<?php
require_once __DIR__ . '/../config/config.php';
/**
 * Servicio de Email para el Sistema SES Nómina
 * 
 * Maneja el envío de correos electrónicos del sistema
 * Soporta tanto la función mail() nativa de PHP como configuración SMTP
 * 
 * @author Sistema SES Nómina
 * @version 1.0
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
        
        $this->fromEmail = $_ENV['MAIL_FROM_ADDRESS'] ?? 'noreply@ses-nomina.com';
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

        error_log("[SMTP DEBUG] Configurando SMTP...");
        error_log("[SMTP DEBUG] Host: " . $this->config['host']);
        error_log("[SMTP DEBUG] Username: " . $this->config['username']);
        
        // En Windows con XAMPP, usamos sendmail para SMTP con autenticación
        if (!empty($this->config['username']) && !empty($this->config['password'])) {
            // Configurar sendmail como método de envío
            $sendmailPath = '"C:\xampp\sendmail\sendmail.exe" -t';
            ini_set('sendmail_path', $sendmailPath);
            error_log("[SMTP DEBUG] Configurado sendmail_path: " . $sendmailPath);
            
            // Configurar sendmail.ini si existe
            $this->configurarSendmail();
        } else {
            // Fallback a configuración SMTP directa (sin autenticación)
            ini_set('SMTP', $this->config['host']);
            ini_set('smtp_port', $this->config['port']);
            error_log("[SMTP DEBUG] Configurado SMTP directo: " . $this->config['host'] . ":" . $this->config['port']);
        }
        
        // Verificar configuración final
        error_log("[SMTP DEBUG] sendmail_path final: " . ini_get('sendmail_path'));
        error_log("[SMTP DEBUG] SMTP final: " . ini_get('SMTP'));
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
     * Envía un email de recuperación de contraseña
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
            
            // Preparar contenido del email
            $subject = 'Recuperación de Contraseña - ' . getSystemNameOrDefault('Core');
            $htmlBody = $this->generarHtmlRecuperacion($userData, $newPassword);
            $textBody = $this->generarTextoRecuperacion($userData, $newPassword);
            
            // Preparar destinatarios
            $toEmail = $userData['email'];
            $toName = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
            
            // Intentar envío
            $resultado = $this->enviarEmail($toEmail, $toName, $subject, $htmlBody, $textBody, $ccEmails);
            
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
     * Envía un email usando la configuración SMTP
     */
    private function enviarEmail($toEmail, $toName, $subject, $htmlBody, $textBody, $ccEmails = []) {
        // Envío real usando SMTPMailer con autenticación
        return $this->enviarEmailSMTP($toEmail, $toName, $subject, $htmlBody, $textBody, $ccEmails);
    }
    
    /**
     * Envía email usando SMTPMailer con autenticación
     */
    private function enviarEmailSMTP($toEmail, $toName, $subject, $htmlBody, $textBody, $ccEmails = []) {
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
            
            // Preparar headers
            $headers = [
                'From' => "{$this->fromName} <{$this->fromEmail}>",
                'Reply-To' => $this->fromEmail,
                'Content-Type' => 'text/html; charset=UTF-8',
                'MIME-Version' => '1.0'
            ];
            
            // Agregar CC si existe
            if (!empty($ccEmails)) {
                $headers['Cc'] = implode(', ', $ccEmails);
            }
            
            // Enviar email
            $result = $mailer->sendMail($toEmail, $subject, $htmlBody, $headers);
            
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
     * Prepara los headers del email
     */
    private function prepararHeaders($toName, $ccEmails = []) {
        $headers = "From: {$this->fromName} <{$this->fromEmail}>\r\n";
        $headers .= "Reply-To: {$this->fromEmail}\r\n";
        $headers .= "X-Mailer: {$this->fromName} EmailService\r\n";
        $headers .= "MIME-Version: 1.0\r\n";
        
        // Agregar CC si hay emails
        if (!empty($ccEmails)) {
            $ccList = implode(', ', array_filter($ccEmails));
            if (!empty($ccList)) {
                $headers .= "Cc: {$ccList}\r\n";
            }
        }
        
        return $headers;
    }
    
    /**
     * Prepara el cuerpo multipart del email
     */
    private function prepararCuerpoMultipart($htmlBody, $textBody, $boundary) {
        $body = "--{$boundary}\r\n";
        $body .= "Content-Type: text/plain; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $textBody . "\r\n\r\n";
        
        $body .= "--{$boundary}\r\n";
        $body .= "Content-Type: text/html; charset=UTF-8\r\n";
        $body .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
        $body .= $htmlBody . "\r\n\r\n";
        
        $body .= "--{$boundary}--\r\n";
        
        return $body;
    }
    
    /**
     * Genera el contenido HTML para el email de recuperación
     */
    private function generarHtmlRecuperacion($userData, $newPassword) {
        $systemName = getSystemNameOrDefault('Core');
        $systemDescription = defined('APP_DESCRIPTION') ? APP_DESCRIPTION : 'Sistema de Gestión';
        $nombreCompleto = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
        $fechaActual = date('d/m/Y H:i');
        
        return "
        <!DOCTYPE html>
        <html lang='es'>
        <head>
            <meta charset='UTF-8'>
            <meta name='viewport' content='width=device-width, initial-scale=1.0'>
            <title>Recuperación de Contraseña</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                .container { max-width: 600px; margin: 0 auto; padding: 20px; }
                .header { background-color: #007bff; color: white; padding: 20px; text-align: center; }
                .content { padding: 20px; background-color: #f8f9fa; }
                .password-box { background-color: #e9ecef; padding: 15px; border-left: 4px solid #007bff; margin: 20px 0; }
                .footer { padding: 20px; text-align: center; font-size: 12px; color: #666; }
                .warning { background-color: #fff3cd; border: 1px solid #ffeaa7; padding: 15px; margin: 20px 0; border-radius: 4px; }
            </style>
        </head>
        <body>
            <div class='container'>
                <div class='header'>
                    <h1>{$systemName}</h1>
                    <h2>Recuperación de Contraseña</h2>
                </div>
                
                <div class='content'>
                    <p>Estimado/a <strong>{$nombreCompleto}</strong>,</p>
                    
                    <p>Hemos recibido una solicitud para restablecer la contraseña de su cuenta en el sistema {$systemName}.</p>
                    
                    <div class='password-box'>
                        <h3>Su nueva contraseña temporal es:</h3>
                        <p style='font-size: 18px; font-weight: bold; color: #007bff;'>{$newPassword}</p>
                    </div>
                    
                    <div class='warning'>
                        <h4>⚠️ Importante:</h4>
                        <ul>
                            <li>Esta es una contraseña temporal generada automáticamente</li>
                            <li>Por seguridad, le recomendamos cambiarla inmediatamente después de iniciar sesión</li>
                            <li>Puede cambiar su contraseña desde su perfil de usuario</li>
                            <li>Si no solicitó este cambio, contacte al administrador del sistema</li>
                        </ul>
                    </div>
                    
                    <p>Para acceder al sistema, visite: <a href='" . BASE_URL . "'>" . BASE_URL . "</a></p>
                    
                    <p>Si tiene alguna pregunta o necesita asistencia, no dude en contactar al equipo de soporte.</p>
                </div>
                
                <div class='footer'>
                    <p>Este email fue enviado automáticamente el {$fechaActual}</p>
                    <p>{$systemName} - {$systemDescription}</p>
                    <p>Por favor, no responda a este email.</p>
                </div>
            </div>
        </body>
        </html>";
    }
    
    /**
     * Genera el contenido en texto plano para el email de recuperación
     */
    private function generarTextoRecuperacion($userData, $newPassword) {
        $nombreCompleto = trim($userData['nombres'] . ' ' . ($userData['apellidos'] ?? ''));
        $fechaActual = date('d/m/Y H:i');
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