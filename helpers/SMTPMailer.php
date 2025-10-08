<?php

/**
 * Clase SMTP personalizada para envío de emails con autenticación
 * Implementa conexión directa por socket con el servidor SMTP
 */
class SMTPMailer {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;
    private $timeout;
    private $socket;
    private $debug;
    
    public function __construct($config = []) {
        $this->host = $config['host'] ?? 'localhost';
        $this->port = $config['port'] ?? 25;
        $this->username = $config['username'] ?? '';
        $this->password = $config['password'] ?? '';
        $this->encryption = $config['encryption'] ?? '';
        $this->timeout = $config['timeout'] ?? 30;
        $this->debug = $config['debug'] ?? false;
    }
    
    /**
     * Envía un email usando SMTP con autenticación
     */
    public function sendMail($to, $subject, $message, $headers = []) {
        try {
            // Conectar al servidor SMTP
            if (!$this->connect()) {
                throw new Exception("No se pudo conectar al servidor SMTP");
            }
            
            // Autenticarse
            if (!$this->authenticate()) {
                throw new Exception("Falló la autenticación SMTP");
            }
            
            // Enviar el email
            $result = $this->sendMessage($to, $subject, $message, $headers);
            
            // Cerrar conexión
            $this->disconnect();
            
            return $result;
            
        } catch (Exception $e) {
            $this->disconnect();
            throw $e;
        }
    }
    
    /**
     * Conecta al servidor SMTP
     */
    private function connect() {
        $this->log("Conectando a {$this->host}:{$this->port}");
        
        // Crear contexto SSL si es necesario
        $context = stream_context_create();
        if ($this->encryption === 'ssl') {
            stream_context_set_option($context, 'ssl', 'verify_peer', false);
            stream_context_set_option($context, 'ssl', 'verify_peer_name', false);
            $this->host = 'ssl://' . $this->host;
        }
        
        // Conectar
        $this->socket = stream_socket_client(
            "{$this->host}:{$this->port}",
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        
        if (!$this->socket) {
            throw new Exception("Error de conexión: $errstr ($errno)");
        }
        
        // Leer respuesta de bienvenida
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en respuesta de bienvenida: $response");
        }
        
        // EHLO
        $this->sendCommand("EHLO " . gethostname());
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en EHLO: $response");
        }
        
        // STARTTLS si es necesario
        if ($this->encryption === 'tls') {
            $this->sendCommand("STARTTLS");
            $response = $this->readResponse();
            if (!$this->isSuccessResponse($response)) {
                throw new Exception("Error en STARTTLS: $response");
            }
            
            // Habilitar encriptación TLS
            if (!stream_socket_enable_crypto($this->socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception("No se pudo habilitar TLS");
            }
            
            // EHLO nuevamente después de TLS
            $this->sendCommand("EHLO " . gethostname());
            $response = $this->readResponse();
            if (!$this->isSuccessResponse($response)) {
                throw new Exception("Error en EHLO después de TLS: $response");
            }
        }
        
        return true;
    }
    
    /**
     * Autentica con el servidor SMTP
     */
    private function authenticate() {
        if (empty($this->username) || empty($this->password)) {
            $this->log("Sin credenciales, omitiendo autenticación");
            return true;
        }
        
        $this->log("Autenticando como: {$this->username}");
        
        // AUTH LOGIN
        $this->sendCommand("AUTH LOGIN");
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en AUTH LOGIN: $response");
        }
        
        // Enviar username
        $this->sendCommand(base64_encode($this->username));
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en username: $response");
        }
        
        // Enviar password
        $this->sendCommand(base64_encode($this->password));
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en password: $response");
        }
        
        $this->log("Autenticación exitosa");
        return true;
    }
    
    /**
     * Envía el mensaje
     */
    private function sendMessage($to, $subject, $message, $headers) {
        $from = $headers['From'] ?? $this->username;
        
        // MAIL FROM
        $this->sendCommand("MAIL FROM: <{$from}>");
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en MAIL FROM: $response");
        }
        
        // RCPT TO
        $recipients = is_array($to) ? $to : [$to];
        foreach ($recipients as $recipient) {
            $this->sendCommand("RCPT TO: <{$recipient}>");
            $response = $this->readResponse();
            if (!$this->isSuccessResponse($response)) {
                throw new Exception("Error en RCPT TO para $recipient: $response");
            }
        }
        
        // DATA
        $this->sendCommand("DATA");
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error en DATA: $response");
        }
        
        // Construir mensaje completo
        $fullMessage = $this->buildMessage($to, $subject, $message, $headers);
        
        // Enviar mensaje
        $this->sendCommand($fullMessage . "\r\n.");
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception("Error enviando mensaje: $response");
        }
        
        $this->log("Email enviado exitosamente");
        return true;
    }
    
    /**
     * Construye el mensaje completo con headers
     */
    private function buildMessage($to, $subject, $message, $headers) {
        $eol = "\r\n";
        $fullMessage = "";
        
        // Headers básicos
        $fullMessage .= "To: " . (is_array($to) ? implode(', ', $to) : $to) . $eol;
        $fullMessage .= "Subject: " . $subject . $eol;
        
        // Headers adicionales
        foreach ($headers as $key => $value) {
            if (strtolower($key) !== 'to' && strtolower($key) !== 'subject') {
                $fullMessage .= "$key: $value" . $eol;
            }
        }
        
        // Línea vacía antes del cuerpo
        $fullMessage .= $eol;
        
        // Cuerpo del mensaje
        $fullMessage .= $message;
        
        return $fullMessage;
    }
    
    /**
     * Envía un comando al servidor
     */
    private function sendCommand($command) {
        $this->log(">> $command");
        fwrite($this->socket, $command . "\r\n");
    }
    
    /**
     * Lee respuesta del servidor
     */
    private function readResponse() {
        $response = '';
        while (($line = fgets($this->socket, 515)) !== false) {
            $response .= $line;
            if (substr($line, 3, 1) === ' ') {
                break;
            }
        }
        $response = trim($response);
        $this->log("<< $response");
        return $response;
    }
    
    /**
     * Verifica si la respuesta es exitosa
     */
    private function isSuccessResponse($response) {
        $code = substr($response, 0, 3);
        return in_array($code, ['220', '221', '235', '250', '334', '354']);
    }
    
    /**
     * Desconecta del servidor
     */
    private function disconnect() {
        if ($this->socket) {
            $this->sendCommand("QUIT");
            fclose($this->socket);
            $this->socket = null;
            $this->log("Desconectado del servidor SMTP");
        }
    }
    
    /**
     * Log de debug
     */
    private function log($message) {
        if ($this->debug) {
            error_log("[SMTPMailer] $message");
        }
    }
}