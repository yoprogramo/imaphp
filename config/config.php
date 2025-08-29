<?php
session_start();

// Incluir la clase de internacionalización
require_once __DIR__ . '/../classes/I18n.php';

class Config {
    private static $servers = null;
    private static $currentServer = null;
    
    public static function get($key, $default = null) {
        return $_ENV[$key] ?? getenv($key) ?? $default;
    }
    
    public static function load() {
        if (file_exists(__DIR__ . '/../.env')) {
            $lines = file(__DIR__ . '/../.env', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            foreach ($lines as $line) {
                if (strpos($line, '#') === 0) continue;
                if (strpos($line, '=') === false) continue;
                list($key, $value) = explode('=', $line, 2);
                $_ENV[trim($key)] = trim($value);
            }
        }
        
        // Cargar configuración de servidores
        self::loadServers();
    }
    
    private static function loadServers() {
        $configFile = __DIR__ . '/../data/servers.json';
        
        // Si el archivo no existe, crear uno por defecto
        if (!file_exists($configFile)) {
            self::createDefaultServersConfig($configFile);
        }
        
        if (file_exists($configFile)) {
            $json = file_get_contents($configFile);
            self::$servers = json_decode($json, true);
            
            // Aplicar valores por defecto desde variables de entorno
            if (isset(self::$servers['servers']['default'])) {
                self::$servers['servers']['default']['imap']['server'] = self::get('IMAP_SERVER');
                self::$servers['servers']['default']['imap']['port'] = (int)self::get('IMAP_PORT', 993);
                self::$servers['servers']['default']['imap']['ssl'] = self::get('IMAP_SSL', 'true') === 'true';
                
                self::$servers['servers']['default']['smtp']['server'] = self::get('SMTP_SERVER');
                self::$servers['servers']['default']['smtp']['port'] = (int)self::get('SMTP_PORT', 587);
                self::$servers['servers']['default']['smtp']['secure'] = self::get('SMTP_SECURE', 'tls');
            }
        }
    }
    
    /**
     * Crear archivo servers.json por defecto en el directorio data
     */
    private static function createDefaultServersConfig($configFile) {
        // Asegurar que el directorio data existe
        $dataDir = dirname($configFile);
        if (!is_dir($dataDir)) {
            mkdir($dataDir, 0755, true);
        }
        
        $defaultConfig = [
            'default_server' => 'default',
            'servers' => [
                'default' => [
                    'name' => 'Servidor por Defecto',
                    'imap' => [
                        'server' => self::get('IMAP_SERVER', 'mail.ejemplo.com'),
                        'port' => (int)self::get('IMAP_PORT', 993),
                        'ssl' => self::get('IMAP_SSL', 'true') === 'true'
                    ],
                    'smtp' => [
                        'server' => self::get('SMTP_SERVER', 'mail.ejemplo.com'),
                        'port' => (int)self::get('SMTP_PORT', 587),
                        'secure' => self::get('SMTP_SECURE', 'tls')
                    ]
                ]
            ]
        ];
        
        $jsonData = json_encode($defaultConfig, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        file_put_contents($configFile, $jsonData, LOCK_EX);
    }
    
    public static function getServers() {
        if (self::$servers === null) {
            self::loadServers();
        }
        return self::$servers['servers'] ?? [];
    }
    
    public static function getDefaultServer() {
        if (self::$servers === null) {
            self::loadServers();
        }
        return self::$servers['default_server'] ?? 'default';
    }
    
    public static function setCurrentServer($serverId) {
        self::$currentServer = $serverId;
        $_SESSION['current_server'] = $serverId;
    }
    
    public static function getCurrentServer() {
        if (self::$currentServer === null) {
            self::$currentServer = $_SESSION['current_server'] ?? self::getDefaultServer();
        }
        return self::$currentServer;
    }
    
    public static function getServerConfig($serverId = null) {
        if ($serverId === null) {
            $serverId = self::getCurrentServer();
        }
        
        $servers = self::getServers();
        return $servers[$serverId] ?? $servers[self::getDefaultServer()] ?? null;
    }
    
    public static function getImapConfig($serverId = null) {
        $config = self::getServerConfig($serverId);
        return $config['imap'] ?? [];
    }
    
    public static function getSmtpConfig($serverId = null) {
        $config = self::getServerConfig($serverId);
        return $config['smtp'] ?? [];
    }
    
    // Métodos de compatibilidad hacia atrás
    public static function getImapServer() {
        $config = self::getImapConfig();
        return $config['server'] ?? self::get('IMAP_SERVER');
    }
    
    public static function getImapPort() {
        $config = self::getImapConfig();
        return $config['port'] ?? self::get('IMAP_PORT', 993);
    }
    
    public static function getImapSsl() {
        $config = self::getImapConfig();
        return $config['ssl'] ?? (self::get('IMAP_SSL', 'true') === 'true');
    }
    
    public static function getSmtpServer() {
        $config = self::getSmtpConfig();
        return $config['server'] ?? self::get('SMTP_SERVER');
    }
    
    public static function getSmtpPort() {
        $config = self::getSmtpConfig();
        return $config['port'] ?? self::get('SMTP_PORT', 587);
    }
    
    public static function getSmtpSecure() {
        $config = self::getSmtpConfig();
        return $config['secure'] ?? self::get('SMTP_SECURE', 'tls');
    }
}

Config::load();
?>
