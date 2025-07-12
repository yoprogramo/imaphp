<?php
require_once __DIR__ . '/../config/config.php';

class ImapClient {
    private $connection;
    private $server;
    private $port;
    private $ssl;
    private $username;
    private $password;
    
    public function __construct($username, $password) {
        $this->server = Config::get('IMAP_SERVER');
        $this->port = Config::get('IMAP_PORT');
        $this->ssl = Config::get('IMAP_SSL') === 'true';
        $this->username = $username;
        $this->password = $password;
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
            
            $message = [
                'id' => $i,
                'uid' => imap_uid($this->connection, $i),
                'subject' => isset($header->subject) ? $this->decodeHeader($header->subject) : 'Sin asunto',
                'from' => isset($header->from[0]) ? $this->decodeHeader($header->from[0]->mailbox . '@' . $header->from[0]->host) : 'Desconocido',
                'from_name' => isset($header->from[0]->personal) ? $this->decodeHeader($header->from[0]->personal) : '',
                'date' => isset($header->date) ? date('d/m/Y H:i', strtotime($header->date)) : '',
                'seen' => $header->Unseen == '' ? true : false,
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
        
        $message = [
            'id' => $messageId,
            'uid' => imap_uid($this->connection, $messageId),
            'subject' => isset($header->subject) ? $this->decodeHeader($header->subject) : 'Sin asunto',
            'from' => isset($header->from[0]) ? $this->decodeHeader($header->from[0]->mailbox . '@' . $header->from[0]->host) : 'Desconocido',
            'from_name' => isset($header->from[0]->personal) ? $this->decodeHeader($header->from[0]->personal) : '',
            'to' => isset($header->to) ? $this->formatAddresses($header->to) : '',
            'date' => isset($header->date) ? date('d/m/Y H:i:s', strtotime($header->date)) : '',
            'seen' => $header->Unseen == '' ? true : false,
            'body' => $this->getBody($messageId, $structure),
            'attachments' => $this->getAttachments($messageId, $structure)
        ];
        
        // Marcar como leído automáticamente al abrir el mensaje
        if (!$message['seen']) {
            imap_setflag_full($this->connection, $messageId, "\\Seen");
            $message['seen'] = true;
        }
        
        return $message;
    }
    
    public function deleteMessage($messageId) {
        imap_delete($this->connection, $messageId);
        imap_expunge($this->connection);
    }
    
    public function markAsRead($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Marcar como leído
        $result = imap_setflag_full($this->connection, $messageId, "\\Seen");
        
        if (!$result) {
            throw new Exception('No se pudo marcar el mensaje como leído');
        }
        
        return true;
    }
    
    public function markAsUnread($messageId) {
        if (!$this->connection) {
            throw new Exception('No hay conexión IMAP activa');
        }
        
        // Marcar como no leído
        $result = imap_clearflag_full($this->connection, $messageId, "\\Seen");
        
        if (!$result) {
            throw new Exception('No se pudo marcar el mensaje como no leído');
        }
        
        return true;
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
                        'filename' => $filename,
                        'part' => $partNum + 1,
                        'size' => $part->bytes ?? 0
                    ];
                }
            }
        }
        
        return $attachments;
    }
    
    public function close() {
        if ($this->connection) {
            imap_close($this->connection);
        }
    }
    
    public function __destruct() {
        $this->close();
    }
}
?>
