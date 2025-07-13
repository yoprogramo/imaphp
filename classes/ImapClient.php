<?php
require_once __DIR__ . '/../config/config.php';

class ImapClient {
    private $connection;
    private $server;
    private $port;
    private $ssl;
    private $username;
    private $password;
    
    public function __construct($username, $password, $serverId = null) {
        $this->server = Config::getImapServer();
        $this->port = Config::getImapPort();
        $this->ssl = Config::getImapSsl();
        $this->username = $username;
        $this->password = $password;
        
        // Si se especifica un servidor, usar su configuración
        if ($serverId) {
            Config::setCurrentServer($serverId);
            $this->server = Config::getImapServer();
            $this->port = Config::getImapPort();
            $this->ssl = Config::getImapSsl();
        }
    }
    
    public function connect() {
        $mailbox = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailbox .= '/ssl';
        }
        $mailbox .= '}';
        
        $this->connection = @imap_open($mailbox, $this->username, $this->password);
        
        if (!$this->connection) {
            throw new Exception('No se pudo conectar al servidor IMAP: ' . imap_last_error());
        }
        
        return true;
    }
    
    public function selectFolder($folder = 'INBOX') {
        if ($this->connection) {
            imap_close($this->connection);
        }
        
        $mailbox = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailbox .= '/ssl';
        }
        $mailbox .= '}' . $folder;
        
        $this->connection = @imap_open($mailbox, $this->username, $this->password);
        
        if (!$this->connection) {
            throw new Exception('No se pudo acceder a la carpeta: ' . $folder);
        }
    }
    
    public function getFolders() {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP');
        }
        
        $mailbox = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailbox .= '/ssl';
        }
        $mailbox .= '}';
        
        $folders = imap_list($this->connection, $mailbox, '*');
        $result = [];
        
        if ($folders) {
            foreach ($folders as $folder) {
                $folderName = str_replace($mailbox, '', $folder);
                $result[] = $folderName;
            }
        }
        
        return $result;
    }
    
    public function getMessages($folder = 'INBOX', $page = 1, $perPage = 20) {
        $this->selectFolder($folder);
        
        $totalMessages = imap_num_msg($this->connection);
        $totalPages = ceil($totalMessages / $perPage);
        
        $start = max(1, $totalMessages - (($page - 1) * $perPage) - $perPage + 1);
        $end = min($totalMessages, $totalMessages - (($page - 1) * $perPage));
        
        $messages = [];
        
        for ($i = $end; $i >= $start; $i--) {
            $header = imap_headerinfo($this->connection, $i);
            $structure = imap_fetchstructure($this->connection, $i);
            
            // Verificar el estado de leído usando método helper
            $seen = $this->getMessageSeenStatus($i);
            
            $message = [
                'id' => $i,
                'uid' => imap_uid($this->connection, $i),
                'subject' => isset($header->subject) ? $this->decodeHeader($header->subject) : 'Sin asunto',
                'from' => isset($header->from[0]) ? $this->decodeHeader($header->from[0]->mailbox . '@' . $header->from[0]->host) : 'Desconocido',
                'from_name' => isset($header->from[0]->personal) ? $this->decodeHeader($header->from[0]->personal) : '',
                'date' => isset($header->date) ? date('d/m/Y H:i', strtotime($header->date)) : '',
                'seen' => $seen,
                'size' => $header->Size,
                'attachments' => $this->hasAttachments($structure)
            ];
            
            $messages[] = $message;
        }
        
        return [
            'messages' => $messages,
            'total' => $totalMessages,
            'page' => $page,
            'pages' => $totalPages
        ];
    }
    
    public function getMessage($messageId) {
        $header = imap_headerinfo($this->connection, $messageId);
        $structure = imap_fetchstructure($this->connection, $messageId);
        
        // Verificar el estado de leído usando método helper
        $seen = $this->getMessageSeenStatus($messageId);
        
        $message = [
            'id' => $messageId,
            'uid' => imap_uid($this->connection, $messageId),
            'subject' => isset($header->subject) ? $this->decodeHeader($header->subject) : 'Sin asunto',
            'from' => isset($header->from[0]) ? $this->decodeHeader($header->from[0]->mailbox . '@' . $header->from[0]->host) : 'Desconocido',
            'from_name' => isset($header->from[0]->personal) ? $this->decodeHeader($header->from[0]->personal) : '',
            'to' => isset($header->to) ? $this->formatAddresses($header->to) : '',
            'cc' => isset($header->cc) ? $this->formatAddresses($header->cc) : '',
            'reply_to' => isset($header->reply_to) ? $this->formatAddresses($header->reply_to) : '',
            'date' => isset($header->date) ? date('d/m/Y H:i:s', strtotime($header->date)) : '',
            'seen' => $seen,
            'body' => $this->getBody($messageId, $structure),
            'attachments' => $this->getAttachments($messageId, $structure)
        ];
        
        // Marcar como leído automáticamente al abrir el mensaje
        if (!$message['seen']) {
            $this->markAsRead($messageId);
            $message['seen'] = true;
        }
        
        return $message;
    }
    
    public function deleteMessage($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Verificar que el mensaje existe
        $totalMessages = imap_num_msg($this->connection);
        if ($messageId < 1 || $messageId > $totalMessages) {
            throw new Exception('ID de mensaje inválido: ' . $messageId);
        }
        
        // Marcar el mensaje para eliminación
        $result = imap_delete($this->connection, $messageId);
        if (!$result) {
            $error = imap_last_error();
            throw new Exception('No se pudo marcar el mensaje para eliminación: ' . ($error ?: 'Error desconocido'));
        }
        
        // Expunge para confirmar la eliminación
        $expungeResult = imap_expunge($this->connection);
        if (!$expungeResult) {
            $error = imap_last_error();
            throw new Exception('No se pudo completar la eliminación: ' . ($error ?: 'Error desconocido'));
        }
        
        return true;
    }
    
    public function markAsRead($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Refrescar conexión
        $this->refreshConnection();
        
        // Verificar que el mensaje existe
        if (!$this->verifyMessageExists($messageId)) {
            throw new Exception('El mensaje no existe o fue eliminado (ID: ' . $messageId . ')');
        }
        
        // Limpiar errores anteriores
        imap_errors();
        
        // Intentar marcar como leído usando diferentes enfoques
        $result = false;
        
        // Método 1: setflag_full con número de secuencia
        $result = imap_setflag_full($this->connection, $messageId, "\\Seen");
        
        if (!$result) {
            // Método 2: Intentar con UID si el método 1 falla
            $uid = imap_uid($this->connection, $messageId);
            if ($uid) {
                $result = imap_setflag_full($this->connection, $uid, "\\Seen", ST_UID);
            }
        }
        
        // Log de errores para debug
        $this->logImapError('markAsRead');
        
        if (!$result) {
            $error = imap_last_error();
            throw new Exception('No se pudo marcar el mensaje como leído: ' . ($error ?: 'Error desconocido'));
        }
        
        // Dar tiempo para que el servidor procese el cambio
        usleep(50000); // 0.05 segundos
        
        // Verificar que el cambio se aplicó correctamente
        $newStatus = $this->getMessageSeenStatus($messageId);
        if (!$newStatus) {
            error_log("Warning: Mensaje $messageId puede no haberse marcado como leído correctamente");
        }
        
        return true;
    }
    
    public function markAsUnread($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Refrescar conexión
        $this->refreshConnection();
        
        // Verificar que el mensaje existe
        if (!$this->verifyMessageExists($messageId)) {
            throw new Exception('El mensaje no existe o fue eliminado (ID: ' . $messageId . ')');
        }
        
        // Limpiar errores anteriores
        imap_errors();
        
        // Intentar marcar como no leído usando diferentes enfoques
        $result = false;
        
        // Método 1: clearflag_full con número de secuencia
        $result = imap_clearflag_full($this->connection, $messageId, "\\Seen");
        
        if (!$result) {
            // Método 2: Intentar con UID si el método 1 falla
            $uid = imap_uid($this->connection, $messageId);
            if ($uid) {
                $result = imap_clearflag_full($this->connection, $uid, "\\Seen", ST_UID);
            }
        }
        
        // Log de errores para debug
        $this->logImapError('markAsUnread');
        
        if (!$result) {
            $error = imap_last_error();
            throw new Exception('No se pudo marcar el mensaje como no leído: ' . ($error ?: 'Error desconocido'));
        }
        
        // Dar tiempo para que el servidor procese el cambio
        usleep(50000); // 0.05 segundos
        
        // Verificar que el cambio se aplicó correctamente
        $newStatus = $this->getMessageSeenStatus($messageId);
        if ($newStatus) {
            error_log("Warning: Mensaje $messageId puede no haberse marcado como no leído correctamente");
        }
        
        return true;
    }

    public function getMessageInfo($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        $totalMessages = imap_num_msg($this->connection);
        if ($messageId < 1 || $messageId > $totalMessages) {
            throw new Exception('ID de mensaje inválido: ' . $messageId . ' (Total: ' . $totalMessages . ')');
        }
        
        $header = imap_headerinfo($this->connection, $messageId);
        if (!$header) {
            throw new Exception('No se pudo obtener información del mensaje: ' . $messageId);
        }
        
        return [
            'id' => $messageId,
            'uid' => imap_uid($this->connection, $messageId),
            'seen' => $this->getMessageSeenStatus($messageId),
            'subject' => isset($header->subject) ? $this->decodeHeader($header->subject) : 'Sin asunto'
        ];
    }

    public function refreshConnection() {
        if ($this->connection) {
            imap_ping($this->connection);
        }
    }
    
    public function verifyMessageExists($messageId) {
        $totalMessages = imap_num_msg($this->connection);
        return $messageId >= 1 && $messageId <= $totalMessages;
    }

    private function decodeHeader($header) {
        $decoded = imap_mime_header_decode($header);
        $result = '';
        foreach ($decoded as $part) {
            $result .= $part->text;
        }
        return $result;
    }
    
    private function formatAddresses($addresses) {
        $result = [];
        foreach ($addresses as $address) {
            $email = $address->mailbox . '@' . $address->host;
            if (isset($address->personal)) {
                $result[] = $this->decodeHeader($address->personal) . ' <' . $email . '>';
            } else {
                $result[] = $email;
            }
        }
        return implode(', ', $result);
    }
    
    private function hasAttachments($structure) {
        if (isset($structure->parts)) {
            foreach ($structure->parts as $part) {
                if (isset($part->disposition) && strtolower($part->disposition) == 'attachment') {
                    return true;
                }
            }
        }
        return false;
    }
    
    private function getBody($messageId, $structure) {
        $body = '';
        
        if (!isset($structure->parts)) {
            // Mensaje simple
            $body = imap_fetchbody($this->connection, $messageId, 1);
            if ($structure->encoding == 3) {
                $body = base64_decode($body);
            } elseif ($structure->encoding == 4) {
                $body = quoted_printable_decode($body);
            }
        } else {
            // Mensaje multiparte
            $htmlBody = '';
            $textBody = '';
            
            foreach ($structure->parts as $partNum => $part) {
                $partBody = imap_fetchbody($this->connection, $messageId, $partNum + 1);
                
                if ($part->encoding == 3) {
                    $partBody = base64_decode($partBody);
                } elseif ($part->encoding == 4) {
                    $partBody = quoted_printable_decode($partBody);
                }
                
                if ($part->subtype == 'HTML') {
                    $htmlBody = $partBody;
                } elseif ($part->subtype == 'PLAIN') {
                    $textBody = $partBody;
                }
            }
            
            $body = !empty($htmlBody) ? $htmlBody : nl2br(htmlspecialchars($textBody));
        }
        
        return $body;
    }
    
    private function getAttachments($messageId, $structure) {
        $attachments = [];
        
        if (isset($structure->parts)) {
            foreach ($structure->parts as $partNum => $part) {
                if (isset($part->disposition) && strtolower($part->disposition) == 'attachment') {
                    $filename = '';
                    if (isset($part->dparameters)) {
                        foreach ($part->dparameters as $param) {
                            if (strtolower($param->attribute) == 'filename') {
                                $filename = $param->value;
                                break;
                            }
                        }
                    }
                    
                    if (empty($filename) && isset($part->parameters)) {
                        foreach ($part->parameters as $param) {
                            if (strtolower($param->attribute) == 'name') {
                                $filename = $param->value;
                                break;
                            }
                        }
                    }
                    
                    $attachments[] = [
                        'filename' => $this->decodeFilename($filename),
                        'part' => $partNum + 1,
                        'size' => $part->bytes ?? 0
                    ];
                }
            }
        }
        
        return $attachments;
    }
    
    /**
     * Decodifica nombres de archivos codificados según RFC 2047
     * Maneja formatos como =?UTF-8?B?...?= y =?UTF-8?Q?...?=
     */
    private function decodeFilename($filename) {
        if (empty($filename)) {
            return '';
        }
        
        // Si no está codificado, devolver tal como está
        if (strpos($filename, '=?') === false) {
            return $filename;
        }
        
        // Usar imap_mime_header_decode para decodificar
        $decoded = imap_mime_header_decode($filename);
        $result = '';
        
        foreach ($decoded as $element) {
            if ($element->charset !== 'default') {
                // Convertir de la codificación original a UTF-8
                $text = mb_convert_encoding($element->text, 'UTF-8', $element->charset);
            } else {
                $text = $element->text;
            }
            $result .= $text;
        }
        
        return $result ?: $filename; // Fallback al original si falla la decodificación
    }
    
    public function getAttachment($messageId, $partId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Obtener la estructura del mensaje
        $structure = imap_fetchstructure($this->connection, $messageId);
        if (!$structure) {
            throw new Exception('No se pudo obtener la estructura del mensaje');
        }
        
        $attachment = null;
        $partNum = intval($partId);
        
        if (isset($structure->parts) && isset($structure->parts[$partNum - 1])) {
            $part = $structure->parts[$partNum - 1];
            
            // Verificar que es un adjunto
            if (isset($part->disposition) && strtolower($part->disposition) == 'attachment') {
                // Obtener el nombre del archivo
                $filename = '';
                if (isset($part->dparameters)) {
                    foreach ($part->dparameters as $param) {
                        if (strtolower($param->attribute) == 'filename') {
                            $filename = $param->value;
                            break;
                        }
                    }
                }
                
                if (empty($filename) && isset($part->parameters)) {
                    foreach ($part->parameters as $param) {
                        if (strtolower($param->attribute) == 'name') {
                            $filename = $param->value;
                            break;
                        }
                    }
                }
                
                // Decodificar el nombre del archivo si está codificado
                $filename = $this->decodeFilename($filename);
                
                // Obtener el contenido del adjunto
                $data = imap_fetchbody($this->connection, $messageId, $partId);
                
                // Decodificar según la codificación
                $encoding = $part->encoding ?? 0;
                switch ($encoding) {
                    case 3: // Base64
                        $data = base64_decode($data);
                        break;
                    case 4: // Quoted-printable
                        $data = quoted_printable_decode($data);
                        break;
                    case 1: // 8bit
                    case 2: // Binary
                    case 0: // 7bit
                    default:
                        // No necesita decodificación
                        break;
                }
                
                // Determinar el tipo MIME
                $mimeType = 'application/octet-stream';
                if (isset($part->type) && isset($part->subtype)) {
                    $types = [
                        0 => 'text',
                        1 => 'multipart',
                        2 => 'message',
                        3 => 'application',
                        4 => 'audio',
                        5 => 'image',
                        6 => 'video',
                        7 => 'other'
                    ];
                    
                    $type = $types[$part->type] ?? 'application';
                    $mimeType = $type . '/' . strtolower($part->subtype);
                }
                
                $attachment = [
                    'filename' => $filename ?: 'attachment',
                    'data' => $data,
                    'mime_type' => $mimeType,
                    'size' => strlen($data)
                ];
            }
        }
        
        return $attachment;
    }
    
    public function close() {
        if ($this->connection) {
            imap_close($this->connection);
        }
    }
    
    public function __destruct() {
        $this->close();
    }

    private function logImapError($operation) {
        $lastError = imap_last_error();
        if ($lastError) {
            error_log("IMAP Error during $operation: $lastError");
        }
        
        $errors = imap_errors();
        if ($errors) {
            foreach ($errors as $error) {
                error_log("IMAP Warning during $operation: $error");
            }
        }
    }
    
    public function moveMessage($messageId, $targetFolder) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Refrescar conexión
        $this->refreshConnection();
        
        // Verificar que el mensaje existe
        if (!$this->verifyMessageExists($messageId)) {
            throw new Exception('El mensaje no existe o fue eliminado (ID: ' . $messageId . ')');
        }
        
        // Limpiar errores anteriores
        imap_errors();
        
        // Construir el nombre completo de la carpeta destino
        $mailboxName = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailboxName .= '/ssl';
        }
        $mailboxName .= '}' . $targetFolder;
        
        // Mover el mensaje usando UID
        $uid = imap_uid($this->connection, $messageId);
        if (!$uid) {
            throw new Exception('No se pudo obtener el UID del mensaje');
        }
        
        $result = imap_mail_move($this->connection, $uid, $targetFolder, CP_UID);
        
        if (!$result) {
            $this->logImapError('moveMessage');
            $error = imap_last_error();
            throw new Exception('No se pudo mover el mensaje: ' . ($error ?: 'Error desconocido'));
        }
        
        // Expunge para confirmar el movimiento
        imap_expunge($this->connection);
        
        return true;
    }
    
    public function createFolder($folderName) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Validar nombre de carpeta
        if (empty(trim($folderName))) {
            throw new Exception('El nombre de la carpeta no puede estar vacío');
        }
        
        // Sanitizar nombre de carpeta
        $folderName = trim($folderName);
        $folderName = preg_replace('/[\/\\\\]/', '', $folderName); // Eliminar barras
        
        if (empty($folderName)) {
            throw new Exception('Nombre de carpeta inválido');
        }
        
        // Construir el nombre completo de la carpeta
        $mailboxName = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailboxName .= '/ssl';
        }
        $mailboxName .= '}' . $folderName;
        
        // Limpiar errores anteriores
        imap_errors();
        
        // Crear la carpeta
        $result = imap_createmailbox($this->connection, $mailboxName);
        
        if (!$result) {
            $this->logImapError('createFolder');
            $error = imap_last_error();
            
            // Verificar si la carpeta ya existe
            if (strpos($error, 'already exists') !== false || strpos($error, 'Mailbox already exists') !== false) {
                throw new Exception('La carpeta "' . $folderName . '" ya existe');
            }
            
            throw new Exception('No se pudo crear la carpeta: ' . ($error ?: 'Error desconocido'));
        }
        
        return true;
    }
    
    public function deleteFolder($folderName) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Validar que no sea una carpeta del sistema
        $systemFolders = ['INBOX', 'Sent', 'Drafts', 'Trash', 'Spam', 'Junk'];
        if (in_array($folderName, $systemFolders)) {
            throw new Exception('No se puede eliminar una carpeta del sistema');
        }
        
        // Construir el nombre completo de la carpeta
        $mailboxName = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailboxName .= '/ssl';
        }
        $mailboxName .= '}' . $folderName;
        
        // Limpiar errores anteriores
        imap_errors();
        
        // Eliminar la carpeta
        $result = imap_deletemailbox($this->connection, $mailboxName);
        
        if (!$result) {
            $this->logImapError('deleteFolder');
            $error = imap_last_error();
            throw new Exception('No se pudo eliminar la carpeta: ' . ($error ?: 'Error desconocido'));
        }
        
        return true;
    }
    
    public function getFolderInfo($folderName = null) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        $folder = $folderName ?: 'INBOX';
        
        // Construir el nombre completo de la carpeta
        $mailboxName = '{' . $this->server . ':' . $this->port . '/imap';
        if ($this->ssl) {
            $mailboxName .= '/ssl';
        }
        $mailboxName .= '}' . $folder;
        
        $info = imap_status($this->connection, $mailboxName, SA_ALL);
        
        if (!$info) {
            throw new Exception('No se pudo obtener información de la carpeta');
        }
        
        return [
            'messages' => $info->messages,
            'recent' => $info->recent,
            'unseen' => $info->unseen,
            'uidnext' => $info->uidnext,
            'uidvalidity' => $info->uidvalidity
        ];
    }
    
    private function getMessageSeenStatus($messageId) {
        try {
            // Limpiar errores previos
            imap_errors();
            
            // Método 1: Usar imap_fetch_overview (más confiable)
            $overview = imap_fetch_overview($this->connection, $messageId);
            if (!empty($overview) && isset($overview[0]->seen)) {
                $seenOverview = $overview[0]->seen == 1;
                error_log("Debug: Message $messageId overview seen status: " . ($seenOverview ? 'true' : 'false'));
                return $seenOverview;
            }
            
            // Método 2: Usar imap_status para obtener flags actualizadas
            $flags = imap_fetch_overview($this->connection, $messageId . ':' . $messageId);
            if (!empty($flags) && isset($flags[0]->seen)) {
                $seenFlags = $flags[0]->seen == 1;
                error_log("Debug: Message $messageId flags seen status: " . ($seenFlags ? 'true' : 'false'));
                return $seenFlags;
            }
            
            // Método 3: Usar headerinfo como fallback
            $header = imap_headerinfo($this->connection, $messageId);
            if (!$header) {
                error_log("Debug: Message $messageId - no header available");
                return false; // Si no se puede obtener el header, asumir no leído
            }
            
            // Verificar múltiples propiedades del header
            $seenHeader = false;
            if (isset($header->Seen) && $header->Seen == 'Y') {
                $seenHeader = true;
            } elseif (isset($header->Unseen) && $header->Unseen == '') {
                $seenHeader = true;
            }
            
            error_log("Debug: Message $messageId header seen status: " . ($seenHeader ? 'true' : 'false') . 
                     " (Seen=" . ($header->Seen ?? 'null') . ", Unseen=" . ($header->Unseen ?? 'null') . ")");
            
            return $seenHeader;
        } catch (Exception $e) {
            error_log("Error al verificar estado de mensaje $messageId: " . $e->getMessage());
            return false; // En caso de error, asumir no leído
        }
    }
}
?>
