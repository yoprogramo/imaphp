<?php
require_once __DIR__ . '/../config/config.php';

class SmtpClient {
    private $server;
    private $port;
    private $secure;
    private $username;
    private $password;
    private $connection;
    private $timeout = 30;
    
    public function __construct($username, $password, $serverId = null) {
        $this->server = Config::getSmtpServer();
        $this->port = Config::getSmtpPort();
        $this->secure = Config::getSmtpSecure();
        $this->username = $username;
        $this->password = $password;
        
        // Si se especifica un servidor, usar su configuración
        if ($serverId) {
            Config::setCurrentServer($serverId);
            $this->server = Config::getSmtpServer();
            $this->port = Config::getSmtpPort();
            $this->secure = Config::getSmtpSecure();
        }
    }
    
    public function sendMail($to, $subject, $body, $isHtml = false, $replyTo = null, $attachments = [], $cc = '', $bcc = '') {
        try {
            $this->connect();
            $this->authenticate();
            
            // Configurar el mensaje
            $this->sendCommand('MAIL FROM: <' . $this->username . '>');
            
            // Agregar destinatarios principales
            $allRecipients = $this->parseEmailAddresses($to);
            if (empty($allRecipients)) {
                throw new Exception("No se encontraron destinatarios válidos en TO: '$to'");
            }
            
            foreach ($allRecipients as $email) {
                $this->sendCommand('RCPT TO: <' . $email . '>');
            }
            
            // Agregar destinatarios CC
            if (!empty($cc)) {
                $ccRecipients = $this->parseEmailAddresses($cc);
                foreach ($ccRecipients as $email) {
                    $this->sendCommand('RCPT TO: <' . $email . '>');
                }
            }
            
            // Agregar destinatarios BCC
            if (!empty($bcc)) {
                $bccRecipients = $this->parseEmailAddresses($bcc);
                foreach ($bccRecipients as $email) {
                    $this->sendCommand('RCPT TO: <' . $email . '>');
                }
            }
            
            $this->sendCommand('DATA');
            
            // Construir el mensaje completo
            $message = $this->buildMessage($to, $subject, $body, $isHtml, $replyTo, $attachments, $cc, $bcc);
            
            // Enviar el mensaje
            $this->sendData($message);
            $this->sendCommand('.');
            
            $this->sendCommand('QUIT');
            $this->disconnect();
            
            return true;
            
        } catch (Exception $e) {
            $this->disconnect();
            throw new Exception('Error SMTP: ' . $e->getMessage());
        }
    }
    
    private function connect() {
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            ]
        ]);
        
        if ($this->secure === 'ssl') {
            $server = 'ssl://' . $this->server;
        } else {
            $server = $this->server;
        }
        
        $this->connection = stream_socket_client(
            $server . ':' . $this->port,
            $errno,
            $errstr,
            $this->timeout,
            STREAM_CLIENT_CONNECT,
            $context
        );
        
        if (!$this->connection) {
            throw new Exception("No se pudo conectar al servidor SMTP: $errstr ($errno)");
        }
        
        // Leer respuesta de bienvenida
        $response = $this->readResponse();
        if (!$this->isSuccessResponse($response)) {
            throw new Exception('Error en la conexión SMTP: ' . $response);
        }
        
        // Enviar EHLO
        $this->sendCommand('EHLO ' . $_SERVER['SERVER_NAME'] ?? 'localhost');
        
        // Iniciar TLS si es necesario
        if ($this->secure === 'tls') {
            $this->sendCommand('STARTTLS');
            
            if (!stream_socket_enable_crypto($this->connection, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                throw new Exception('No se pudo establecer conexión TLS');
            }
            
            // Enviar EHLO de nuevo después de TLS
            $this->sendCommand('EHLO ' . $_SERVER['SERVER_NAME'] ?? 'localhost');
        }
    }
    
    private function authenticate() {
        // Usar autenticación LOGIN
        $this->sendCommand('AUTH LOGIN');
        $this->sendCommand(base64_encode($this->username));
        $this->sendCommand(base64_encode($this->password));
    }
    
    private function sendCommand($command) {
        fwrite($this->connection, $command . "\r\n");
        $response = $this->readResponse();
        
        if (!$this->isSuccessResponse($response)) {
            throw new Exception('Error en comando SMTP "' . $command . '": ' . $response);
        }
        
        return $response;
    }
    
    private function sendData($data) {
        fwrite($this->connection, $data . "\r\n");
    }
    
    private function readResponse() {
        $response = '';
        while (($line = fgets($this->connection, 515)) !== false) {
            $response .= $line;
            if (isset($line[3]) && $line[3] === ' ') {
                break;
            }
        }
        return trim($response);
    }
    
    private function isSuccessResponse($response) {
        $code = substr($response, 0, 3);
        return in_array($code, ['220', '221', '235', '250', '334', '354']);
    }
    
    private function buildMessage($to, $subject, $body, $isHtml, $replyTo, $attachments = [], $cc = '', $bcc = '') {
        $headers = [];
        $headers[] = 'From: ' . $this->username;
        $headers[] = 'To: ' . $to;
        
        // Agregar cabeceras CC si existen (BCC no se incluye en las cabeceras)
        if (!empty($cc)) {
            $headers[] = 'Cc: ' . $cc;
        }
        
        $headers[] = 'Subject: ' . $this->encodeSubject($subject);
        $headers[] = 'Reply-To: ' . ($replyTo ?? $this->username);
        $headers[] = 'Date: ' . date('r');
        $headers[] = 'Message-ID: <' . uniqid() . '@' . $this->server . '>';
        $headers[] = 'X-Mailer: Custom SMTP Client PHP/' . phpversion();
        $headers[] = 'MIME-Version: 1.0';
        
        // Si hay adjuntos, usar multipart/mixed
        if (!empty($attachments)) {
            $boundary = 'boundary_' . uniqid();
            $headers[] = 'Content-Type: multipart/mixed; boundary="' . $boundary . '"';
            
            $message = implode("\r\n", $headers) . "\r\n\r\n";
            $message .= "This is a multi-part message in MIME format.\r\n\r\n";
            
            // Parte del contenido del mensaje
            $message .= "--" . $boundary . "\r\n";
            if ($isHtml) {
                $message .= "Content-Type: text/html; charset=UTF-8\r\n";
            } else {
                $message .= "Content-Type: text/plain; charset=UTF-8\r\n";
            }
            $message .= "Content-Transfer-Encoding: 8bit\r\n\r\n";
            $message .= $body . "\r\n\r\n";
            
            // Agregar adjuntos
            foreach ($attachments as $attachment) {
                if (file_exists($attachment['path'])) {
                    $message .= "--" . $boundary . "\r\n";
                    $message .= "Content-Type: " . $attachment['type'] . "; name=\"" . $attachment['name'] . "\"\r\n";
                    $message .= "Content-Transfer-Encoding: base64\r\n";
                    $message .= "Content-Disposition: attachment; filename=\"" . $attachment['name'] . "\"\r\n\r\n";
                    
                    $fileContent = file_get_contents($attachment['path']);
                    $message .= chunk_split(base64_encode($fileContent)) . "\r\n";
                }
            }
            
            $message .= "--" . $boundary . "--\r\n";
            
        } else {
            // Mensaje simple sin adjuntos
            if ($isHtml) {
                $headers[] = 'Content-Type: text/html; charset=UTF-8';
            } else {
                $headers[] = 'Content-Type: text/plain; charset=UTF-8';
            }
            $headers[] = 'Content-Transfer-Encoding: 8bit';
            
            $message = implode("\r\n", $headers) . "\r\n\r\n" . $body;
        }
        
        return $message;
    }

    protected function parseEmailAddresses($emailString) {
        if (empty($emailString)) {
            return [];
        }
        
        // Separar por comas y limpiar espacios
        $emails = array_map('trim', explode(',', $emailString));
        $validEmails = [];
        
        foreach ($emails as $email) {
            if (empty($email)) {
                continue;
            }
            
            // Extraer email de formato "Name <email@domain.com>" o usar email directo
            if (preg_match('/<([^>]+)>/', $email, $matches)) {
                $cleanEmail = trim($matches[1]);
            } else {
                $cleanEmail = trim($email);
            }
            
            if (!empty($cleanEmail) && filter_var($cleanEmail, FILTER_VALIDATE_EMAIL)) {
                $validEmails[] = $cleanEmail;
            }
        }
        
        return $validEmails;
    }
    
    private function encodeSubject($subject) {
        // Codificar el asunto si contiene caracteres no ASCII
        if (preg_match('/[^\x00-\x7F]/', $subject)) {
            return '=?UTF-8?B?' . base64_encode($subject) . '?=';
        }
        return $subject;
    }
    
    private function disconnect() {
        if ($this->connection && is_resource($this->connection)) {
            fclose($this->connection);
        }
        $this->connection = null;
    }
    
    public function __destruct() {
        $this->disconnect();
    }
}
?>
