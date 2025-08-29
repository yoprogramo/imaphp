<?php

/**
 * Clase para manejar la internacionalización (i18n) de la aplicación
 */
class I18n {
    private static $instance = null;
    private $currentLanguage;
    private $translations = [];
    private $fallbackLanguage = 'es';
    private $availableLanguages = ['es', 'en', 'de'];
    
    private function __construct() {
        $this->detectLanguage();
        $this->loadTranslations();
    }
    
    /**
     * Obtener instancia singleton
     */
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    /**
     * Detectar idioma del navegador o usuario
     */
    private function detectLanguage() {
        // 1. Verificar si hay un idioma en la sesión (preferencia del usuario)
        if (isset($_SESSION['language']) && in_array($_SESSION['language'], $this->availableLanguages)) {
            $this->currentLanguage = $_SESSION['language'];
            return;
        }
        
        // 2. Verificar si hay un perfil de usuario con idioma guardado
        if (isset($_SESSION['email'], $_SESSION['current_server'])) {
            try {
                $userProfile = new UserProfile($_SESSION['email'], $_SESSION['current_server']);
                $userLang = $userProfile->getLanguage();
                if ($userLang && in_array($userLang, $this->availableLanguages)) {
                    $this->currentLanguage = $userLang;
                    $_SESSION['language'] = $userLang;
                    return;
                }
            } catch (Exception $e) {
                // Continuar con detección automática
            }
        }
        
        // 3. Detectar desde cabeceras del navegador
        $browserLang = $this->detectBrowserLanguage();
        $this->currentLanguage = $browserLang;
        $_SESSION['language'] = $browserLang;
    }
    
    /**
     * Detectar idioma del navegador
     */
    private function detectBrowserLanguage() {
        if (!isset($_SERVER['HTTP_ACCEPT_LANGUAGE'])) {
            return $this->fallbackLanguage;
        }
        
        $acceptLanguage = $_SERVER['HTTP_ACCEPT_LANGUAGE'];
        $languages = [];
        
        // Parsear Accept-Language header
        preg_match_all('/([a-z]{1,8}(-[a-z]{1,8})?)\s*(;\s*q\s*=\s*(1|0\.[0-9]+))?/i', $acceptLanguage, $matches);
        
        if (count($matches[1])) {
            $languages = array_combine($matches[1], $matches[4]);
            
            foreach ($languages as $lang => $val) {
                if ($val === '') $val = 1;
                $languages[$lang] = (float) $val;
            }
            
            arsort($languages, SORT_NUMERIC);
            
            foreach ($languages as $lang => $weight) {
                $lang = strtolower(substr($lang, 0, 2));
                if (in_array($lang, $this->availableLanguages)) {
                    return $lang;
                }
            }
        }
        
        return $this->fallbackLanguage;
    }
    
    /**
     * Cargar traducciones para el idioma actual
     */
    private function loadTranslations() {
        $translationFile = __DIR__ . "/../lang/{$this->currentLanguage}.php";
        
        if (file_exists($translationFile)) {
            $this->translations = include $translationFile;
        } else {
            // Cargar idioma de respaldo
            $fallbackFile = __DIR__ . "/../lang/{$this->fallbackLanguage}.php";
            if (file_exists($fallbackFile)) {
                $this->translations = include $fallbackFile;
            } else {
                $this->translations = [];
            }
        }
    }
    
    /**
     * Obtener traducción para una clave
     */
    public function get($key, $default = null, $params = []) {
        // Buscar la clave usando notación de punto (ej: "common.save")
        $keys = explode('.', $key);
        $value = $this->translations;
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                // Si no encontramos la clave, intentar cargar el idioma de respaldo
                if ($this->currentLanguage !== $this->fallbackLanguage) {
                    $fallbackFile = __DIR__ . "/../lang/{$this->fallbackLanguage}.php";
                    if (file_exists($fallbackFile)) {
                        $fallbackTranslations = include $fallbackFile;
                        $fallbackValue = $fallbackTranslations;
                        foreach ($keys as $fk) {
                            if (isset($fallbackValue[$fk])) {
                                $fallbackValue = $fallbackValue[$fk];
                            } else {
                                $fallbackValue = null;
                                break;
                            }
                        }
                        if ($fallbackValue !== null) {
                            $value = $fallbackValue;
                            break;
                        }
                    }
                }
                return $default ?: $key;
            }
        }
        
        if (!is_string($value)) {
            return $default ?: $key;
        }
        
        // Reemplazar parámetros si se proporcionan
        if (!empty($params)) {
            foreach ($params as $param => $replacement) {
                $value = str_replace("{{{$param}}}", $replacement, $value);
            }
        }
        
        return $value;
    }
    
    /**
     * Cambiar idioma
     */
    public function setLanguage($language) {
        if (in_array($language, $this->availableLanguages)) {
            $this->currentLanguage = $language;
            $_SESSION['language'] = $language;
            $this->loadTranslations();
            
            // Si hay usuario logueado, guardar en su perfil
            if (isset($_SESSION['email'], $_SESSION['current_server'])) {
                try {
                    $userProfile = new UserProfile($_SESSION['email'], $_SESSION['current_server']);
                    $userProfile->setLanguage($language);
                } catch (Exception $e) {
                    // Ignorar errores al guardar en perfil
                }
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Obtener idioma actual
     */
    public function getCurrentLanguage() {
        return $this->currentLanguage;
    }
    
    /**
     * Obtener idiomas disponibles
     */
    public function getAvailableLanguages() {
        return [
            'es' => 'Español',
            'en' => 'English', 
            'de' => 'Deutsch'
        ];
    }
    
    /**
     * Obtener el nombre del idioma actual
     */
    public function getCurrentLanguageName() {
        $languageNames = [
            'es' => 'Español',
            'en' => 'English', 
            'de' => 'Deutsch'
        ];
        
        return $languageNames[$this->currentLanguage] ?? $this->currentLanguage;
    }
    
    /**
     * Obtener array de traducción directamente para manejar arrays anidados
     * @param string $key Clave de traducción con notación de punto
     * @return array|null Array de traducciones o null si no existe
     */
    public function getTranslationArray($key) {
        $keys = explode('.', $key);
        $value = $this->translations;
        
        foreach ($keys as $k) {
            if (isset($value[$k])) {
                $value = $value[$k];
            } else {
                // Si no encontramos la clave, intentar cargar el idioma de respaldo
                if ($this->currentLanguage !== $this->fallbackLanguage) {
                    $fallbackFile = __DIR__ . "/../lang/{$this->fallbackLanguage}.php";
                    if (file_exists($fallbackFile)) {
                        $fallbackTranslations = include $fallbackFile;
                        $fallbackValue = $fallbackTranslations;
                        foreach ($keys as $fk) {
                            if (isset($fallbackValue[$fk])) {
                                $fallbackValue = $fallbackValue[$fk];
                            } else {
                                return null;
                            }
                        }
                        return is_array($fallbackValue) ? $fallbackValue : null;
                    }
                }
                return null;
            }
        }
        
        return is_array($value) ? $value : null;
    }
}

/**
 * Función helper para obtener traducciones
 */
function __($key, $default = null, $params = []) {
    return I18n::getInstance()->get($key, $default, $params);
}

/**
 * Función helper para escapar y traducir
 */
function _e($key, $default = null, $params = []) {
    echo htmlspecialchars(__($key, $default, $params));
}
