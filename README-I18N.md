# Sistema de Internacionalización (i18n)

## Resumen

La aplicación IMAP Client incluye un sistema completo de internacionalización que permite mostrar la interfaz en múltiples idiomas. Actualmente soporta español (por defecto), inglés y alemán.

## Idiomas Disponibles

- **Español (es)** - Idioma por defecto
- **Inglés (en)**
- **Alemán (de)**

## Detección Automática de Idioma

El sistema detecta automáticamente el idioma preferido del usuario según el siguiente orden de prioridad:

1. **Preferencia del usuario** - Idioma guardado en el perfil del usuario
2. **Sesión** - Idioma seleccionado en la sesión actual
3. **Navegador** - Idioma detectado desde las cabeceras `Accept-Language` del navegador
4. **Por defecto** - Español (es) como idioma de respaldo

## Archivos del Sistema

### Clase Principal
- `classes/I18n.php` - Clase singleton que maneja las traducciones

### Archivos de Traducciones
- `lang/es.php` - Traducciones en español (idioma base)
- `lang/en.php` - Traducciones en inglés
- `lang/de.php` - Traducciones en alemán

### Configuración
- La clase se inicializa automáticamente en `config/config.php`
- Las preferencias de idioma se guardan en `UserProfile`

## Uso en el Código

### Funciones Helper

```php
// Obtener traducción
echo __('common.save'); // "Guardar"

// Obtener traducción con parámetros
echo __('mailbox.messages_selected', null, ['count' => 5]); // "5 mensaje(s) seleccionado(s)"

// Escapar y mostrar traducción
_e('login.title'); // Muestra "Iniciar Sesión" escapado
```

### Clase I18n

```php
$i18n = I18n::getInstance();

// Cambiar idioma
$i18n->setLanguage('en');

// Obtener idioma actual
$currentLang = $i18n->getCurrentLanguage(); // 'es'

// Obtener idiomas disponibles
$languages = $i18n->getAvailableLanguages(); // ['es' => 'Español', 'en' => 'English', ...]
```

## Estructura de las Traducciones

Las traducciones se organizan en arrays anidados usando claves descriptivas:

```php
return [
    'common' => [
        'save' => 'Guardar',
        'cancel' => 'Cancelar',
        // ...
    ],
    'login' => [
        'title' => 'Iniciar Sesión',
        'email_label' => 'Email:',
        // ...
    ],
    // ...
];
```

### Parámetros en Traducciones

Se pueden usar parámetros con la sintaxis `{{parameter}}`:

```php
'error_auth' => 'Error de autenticación: {{message}}'
```

Uso:
```php
echo __('login.error_auth', null, ['message' => 'Credenciales inválidas']);
```

## Cómo Añadir un Nuevo Idioma

### Paso 1: Crear el Archivo de Traducciones

1. Crear un nuevo archivo en `lang/[codigo_idioma].php`
2. Copiar la estructura completa de `lang/es.php`
3. Traducir todos los strings al nuevo idioma

Ejemplo para francés (`lang/fr.php`):

```php
<?php
/**
 * Traducciones en Francés
 */
return [
    'common' => [
        'save' => 'Enregistrer',
        'cancel' => 'Annuler',
        'edit' => 'Modifier',
        // ... todas las demás traducciones
    ],
    // ... resto de secciones
];
```

### Paso 2: Actualizar la Clase I18n

En `classes/I18n.php`, añadir el nuevo idioma a los arrays:

```php
private $availableLanguages = ['es', 'en', 'de', 'fr']; // Añadir 'fr'

public function getAvailableLanguages() {
    return [
        'es' => 'Español',
        'en' => 'English', 
        'de' => 'Deutsch',
        'fr' => 'Français'  // Añadir francés
    ];
}
```

### Paso 3: Actualizar UserProfile

En `classes/UserProfile.php`, actualizar el método `setLanguage()`:

```php
public function setLanguage($language) {
    if (in_array($language, ['es', 'en', 'de', 'fr'])) { // Añadir 'fr'
        $this->profileData['preferences']['language'] = $language;
        $this->saveProfile();
        return true;
    }
    return false;
}
```

### Paso 4: Verificar Cobertura de Traducciones

Asegúrate de que todas las claves de traducción estén presentes en el nuevo archivo. Puedes usar el archivo `es.php` como referencia ya que es el más completo.

## Consideraciones Técnicas

### Fallback de Traducciones

Si una clave no se encuentra en el idioma actual, el sistema automáticamente intentará buscarla en el idioma de respaldo (español). Si tampoco se encuentra allí, devuelve la clave original.

### Formato de Fechas

Cada idioma puede tener su propio formato de fecha configurado en la sección `date_formats`:

```php
'date_formats' => [
    'short' => 'd/m/Y',      // Español: 31/12/2023
    'long' => 'd/m/Y H:i',   // Español: 31/12/2023 14:30
    'time' => 'H:i',
    'relative_days' => [
        'today' => 'Hoy',
        'yesterday' => 'Ayer',
        'days_ago' => 'Hace {{days}} días'
    ]
]
```

### Rendimiento

- Las traducciones se cargan una sola vez por request
- Se usa un patrón Singleton para evitar múltiples instancias
- Los archivos de idioma son arrays PHP (más rápidos que JSON)

## Testing de Nuevos Idiomas

### Lista de Verificación

1. **Todas las páginas principales:**
   - [ ] index.php (login)
   - [ ] mailbox.php
   - [ ] message.php
   - [ ] compose.php
   - [ ] contacts.php
   - [ ] profile.php

2. **Elementos de interfaz:**
   - [ ] Navegación
   - [ ] Botones
   - [ ] Formularios
   - [ ] Mensajes de error/éxito
   - [ ] Tooltips

3. **Funcionalidad:**
   - [ ] Cambio de idioma desde el login
   - [ ] Cambio de idioma desde el perfil
   - [ ] Persistencia entre sesiones
   - [ ] Detección automática del navegador

### Comando de Verificación

Puedes crear un script simple para verificar que todas las claves estén traducidas:

```bash
# Contar claves en español (referencia)
grep -r "=>" lang/es.php | wc -l

# Contar claves en el nuevo idioma
grep -r "=>" lang/fr.php | wc -l
```

Los números deberían coincidir.

## Soporte Futuro

El sistema está diseñado para ser fácilmente extensible. Para añadir soporte para:

- **Pluralización** - Implementar lógica para formas plurales según idioma
- **RTL (Right-to-Left)** - Añadir soporte para idiomas como árabe o hebreo
- **Localización numérica** - Formatos de números según región
- **Monedas** - Formatos de moneda según país

## Archivos Relacionados

- `classes/I18n.php` - Clase principal de internacionalización
- `classes/UserProfile.php` - Gestión de preferencias de idioma
- `lang/*.php` - Archivos de traducciones
- `language-manager.php` - API para cambio de idioma AJAX
- `config/config.php` - Inicialización del sistema
