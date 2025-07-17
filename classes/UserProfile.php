<?php

/**
 * Clase para manejar perfiles de usuario y preferencias personales
 */
class UserProfile {
    private $profilePath;
    private $profileData;
    private $email;
    private $serverId;
    
    public function __construct($email, $serverId = null) {
        $this->email = $email;
        $this->serverId = $serverId ?: 'default';
        
        // Crear nombre de archivo basado en email y servidor
        $safeEmail = $this->sanitizeFilename($email);
        $safeServerId = $this->sanitizeFilename($this->serverId);
        $filename = "profile_{$safeServerId}_{$safeEmail}.json";
        
        $this->profilePath = __DIR__ . '/../data/' . $filename;
        $this->loadProfile();
    }
    
    /**
     * Sanitiza un string para usarlo como nombre de archivo
     */
    private function sanitizeFilename($string) {
        // Convertir a minúsculas y reemplazar caracteres especiales
        $string = strtolower($string);
        $string = preg_replace('/[^a-z0-9_.-]/', '_', $string);
        $string = preg_replace('/_+/', '_', $string); // Eliminar múltiples guiones bajos
        $string = trim($string, '_');
        
        return $string;
    }
    
    /**
     * Cargar el perfil desde el archivo JSON
     */
    private function loadProfile() {
        if (file_exists($this->profilePath)) {
            $content = file_get_contents($this->profilePath);
            $this->profileData = json_decode($content, true);
            
            // Verificar que la decodificación fue exitosa
            if (json_last_error() !== JSON_ERROR_NONE) {
                error_log("Error al decodificar perfil de usuario: " . json_last_error_msg());
                $this->createDefaultProfile();
            }
        } else {
            $this->createDefaultProfile();
        }
    }
    
    /**
     * Crear un perfil por defecto
     */
    private function createDefaultProfile() {
        $this->profileData = [
            'email' => $this->email,
            'server_id' => $this->serverId,
            'created_at' => date('Y-m-d H:i:s'),
            'last_login' => null,
            'last_folder_visited' => 'INBOX',
            'preferences' => [
                'language' => 'es',
                'timezone' => 'Europe/Madrid',
                'messages_per_page' => 20,
                'auto_mark_read' => true,
                'show_preview' => true,
                'use_signature_new' => true,
                'use_signature_reply' => true
            ],
            'statistics' => [
                'total_logins' => 0,
                'last_ip' => null
            ],
            'contacts' => [],
            'signature' => [
                'html' => '',
                'enabled' => false,
                'created_at' => null,
                'updated_at' => null
            ]
        ];
        
        $this->saveProfile();
    }
    
    /**
     * Guardar el perfil en el archivo JSON
     */
    private function saveProfile() {
        // Asegurar que el directorio data existe
        $dataDir = dirname($this->profilePath);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        
        $jsonData = json_encode($this->profileData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        
        if ($jsonData === false) {
            error_log("Error al codificar perfil de usuario: " . json_last_error_msg());
            return false;
        }
        
        $result = file_put_contents($this->profilePath, $jsonData, LOCK_EX);
        
        if ($result === false) {
            error_log("Error al guardar perfil de usuario en: " . $this->profilePath);
            return false;
        }
        
        return true;
    }
    
    /**
     * Actualizar la fecha y estadísticas de último login
     */
    public function updateLastLogin($ipAddress = null) {
        $this->profileData['last_login'] = date('Y-m-d H:i:s');
        $this->profileData['statistics']['total_logins']++;
        
        if ($ipAddress) {
            $this->profileData['statistics']['last_ip'] = $ipAddress;
        }
        
        return $this->saveProfile();
    }
    
    /**
     * Actualizar la última carpeta visitada
     */
    public function updateLastFolder($folder) {
        if (!empty($folder)) {
            $this->profileData['last_folder_visited'] = $folder;
            return $this->saveProfile();
        }
        return false;
    }
    
    /**
     * Obtener una preferencia específica
     */
    public function getPreference($key, $default = null) {
        return $this->profileData['preferences'][$key] ?? $default;
    }
    
    /**
     * Establecer una preferencia
     */
    public function setPreference($key, $value) {
        $this->profileData['preferences'][$key] = $value;
        return $this->saveProfile();
    }
    
    /**
     * Obtener la última carpeta visitada
     */
    public function getLastFolder() {
        return $this->profileData['last_folder_visited'] ?? 'INBOX';
    }
    
    /**
     * Obtener la fecha del último login
     */
    public function getLastLogin() {
        return $this->profileData['last_login'];
    }
    
    /**
     * Obtener estadísticas del usuario
     */
    public function getStatistics() {
        return $this->profileData['statistics'] ?? [];
    }
    
    /**
     * Obtener todos los datos del perfil
     */
    public function getProfileData() {
        return $this->profileData;
    }
    
    /**
     * Verificar si el perfil existe
     */
    public function exists() {
        return file_exists($this->profilePath);
    }
    
    /**
     * Obtener la ruta del archivo de perfil
     */
    public function getProfilePath() {
        return $this->profilePath;
    }
    
    /**
     * Obtener todos los contactos
     */
    public function getContacts() {
        return $this->profileData['contacts'] ?? [];
    }
    
    /**
     * Agregar un nuevo contacto
     */
    public function addContact($name, $email) {
        // Validar email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email inválido');
        }
        
        // Verificar si el contacto ya existe
        $contacts = $this->getContacts();
        foreach ($contacts as $contact) {
            if (strtolower($contact['email']) === strtolower($email)) {
                // Si existe, actualizar solo el nombre si el nuevo es más completo
                if (strlen(trim($name)) > strlen(trim($contact['name']))) {
                    return $this->updateContact($contact['id'], $name, $email);
                }
                return true; // Ya existe, no hacer nada
            }
        }
        
        // Generar ID único
        $id = uniqid('contact_');
        
        $newContact = [
            'id' => $id,
            'name' => trim($name),
            'email' => trim($email),
            'created_at' => date('Y-m-d H:i:s'),
            'last_seen' => date('Y-m-d H:i:s')
        ];
        
        $this->profileData['contacts'][] = $newContact;
        return $this->saveProfile();
    }
    
    /**
     * Actualizar un contacto existente
     */
    public function updateContact($id, $name, $email) {
        // Validar email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new Exception('Email inválido');
        }
        
        $contacts = &$this->profileData['contacts'];
        
        for ($i = 0; $i < count($contacts); $i++) {
            if ($contacts[$i]['id'] === $id) {
                $contacts[$i]['name'] = trim($name);
                $contacts[$i]['email'] = trim($email);
                $contacts[$i]['updated_at'] = date('Y-m-d H:i:s');
                return $this->saveProfile();
            }
        }
        
        throw new Exception('Contacto no encontrado');
    }
    
    /**
     * Eliminar un contacto
     */
    public function deleteContact($id) {
        $contacts = &$this->profileData['contacts'];
        
        for ($i = 0; $i < count($contacts); $i++) {
            if ($contacts[$i]['id'] === $id) {
                array_splice($contacts, $i, 1);
                return $this->saveProfile();
            }
        }
        
        throw new Exception('Contacto no encontrado');
    }
    
    /**
     * Buscar contacto por email
     */
    public function findContactByEmail($email) {
        $contacts = $this->getContacts();
        foreach ($contacts as $contact) {
            if (strtolower($contact['email']) === strtolower($email)) {
                return $contact;
            }
        }
        return null;
    }
    
    /**
     * Agregar contacto automáticamente desde un mensaje
     * Extrae nombre y email de cadenas como "John Doe <john@example.com>"
     */
    public function autoAddContactFromMessage($fromField) {
        if (empty($fromField)) {
            return false;
        }
        
        $name = '';
        $email = '';
        
        // Extraer email y nombre de formato "Name <email@domain.com>"
        if (preg_match('/(.*?)\s*<([^>]+)>/', $fromField, $matches)) {
            $name = trim($matches[1], ' "\'');
            $email = trim($matches[2]);
        } else {
            // Es solo un email
            $email = trim($fromField);
            $name = explode('@', $email)[0]; // Usar parte local del email como nombre
        }
        
        if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
            try {
                return $this->addContact($name, $email);
            } catch (Exception $e) {
                error_log("Error al agregar contacto automáticamente: " . $e->getMessage());
                return false;
            }
        }
        
        return false;
    }
    
    /**
     * Actualizar último contacto visto (para estadísticas)
     */
    public function updateContactLastSeen($email) {
        $contacts = &$this->profileData['contacts'];
        
        for ($i = 0; $i < count($contacts); $i++) {
            if (strtolower($contacts[$i]['email']) === strtolower($email)) {
                $contacts[$i]['last_seen'] = date('Y-m-d H:i:s');
                return $this->saveProfile();
            }
        }
        
        return false;
    }
    
    /**
     * Obtener la firma del usuario
     */
    public function getSignature() {
        return $this->profileData['signature'] ?? [
            'html' => '',
            'enabled' => false,
            'created_at' => null,
            'updated_at' => null
        ];
    }
    
    /**
     * Actualizar la firma del usuario
     */
    public function updateSignature($html, $enabled = true) {
        $currentSignature = $this->getSignature();
        
        $this->profileData['signature'] = [
            'html' => $html,
            'enabled' => $enabled,
            'created_at' => $currentSignature['created_at'] ?: date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        return $this->saveProfile();
    }
    
    /**
     * Obtener la firma como HTML si está habilitada
     */
    public function getSignatureHtml($forNewMessage = true) {
        $signature = $this->getSignature();
        
        if (!$signature['enabled'] || empty($signature['html'])) {
            return '';
        }
        
        // Verificar preferencias de uso de firma
        $useInNew = $this->getPreference('use_signature_new', true);
        $useInReply = $this->getPreference('use_signature_reply', true);
        
        if ($forNewMessage && !$useInNew) {
            return '';
        }
        
        if (!$forNewMessage && !$useInReply) {
            return '';
        }
        
        return $signature['html'];
    }
    
    /**
     * Verificar si la firma está habilitada
     */
    public function isSignatureEnabled() {
        $signature = $this->getSignature();
        return $signature['enabled'] && !empty($signature['html']);
    }
    
    /**
     * Obtener idioma del usuario
     */
    public function getLanguage() {
        return $this->profileData['preferences']['language'] ?? 'es';
    }
    
    /**
     * Establecer idioma del usuario
     */
    public function setLanguage($language) {
        if (in_array($language, ['es', 'en', 'de'])) {
            $this->profileData['preferences']['language'] = $language;
            $this->saveProfile();
            return true;
        }
        return false;
    }
    
    /**
     * Obtener zona horaria del usuario
     */
    public function getTimezone() {
        return $this->profileData['preferences']['timezone'] ?? 'Europe/Madrid';
    }
    
    /**
     * Establecer zona horaria del usuario
     */
    public function setTimezone($timezone) {
        $this->profileData['preferences']['timezone'] = $timezone;
        $this->saveProfile();
    }
}
?>
