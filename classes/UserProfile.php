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
                'messages_per_page' => 20,
                'auto_mark_read' => true,
                'show_preview' => true
            ],
            'statistics' => [
                'total_logins' => 0,
                'last_ip' => null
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
}
?>
