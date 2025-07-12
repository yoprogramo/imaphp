# Correcciones Aplicadas al Estado de Mensajes Leídos/No Leídos

## Problemas Identificados

1. **Lógica duplicada e inconsistente**: Los métodos `getMessages()` y `getMessage()` tenían lógica duplicada para verificar el estado "seen" en lugar de usar el método helper `getMessageSeenStatus()`.

2. **Falta de verificación posterior**: Los métodos `markAsRead()` y `markAsUnread()` no verificaban si el cambio se aplicó correctamente.

3. **Tiempo insuficiente para procesamiento**: El servidor IMAP puede necesitar tiempo para actualizar las flags después de cambiarlas.

## Correcciones Implementadas

### 1. Unificación de la Lógica de Estado
- **Archivo**: `classes/ImapClient.php`
- **Cambio**: Los métodos `getMessages()`, `getMessage()` y `getMessageInfo()` ahora usan el método helper `getMessageSeenStatus()` en lugar de lógica duplicada.

### 2. Mejora del Método Helper
- **Archivo**: `classes/ImapClient.php`
- **Método**: `getMessageSeenStatus()`
- **Mejoras**:
  - Múltiples métodos de verificación con fallbacks
  - Manejo de errores robusto
  - Logging detallado para debugging
  - Limpieza de errores previos

### 3. Verificación Posterior en Métodos de Marcado
- **Archivo**: `classes/ImapClient.php`
- **Métodos**: `markAsRead()` y `markAsUnread()`
- **Mejoras**:
  - Tiempo de espera aumentado (0.05 segundos)
  - Verificación del estado después del cambio
  - Logging de advertencias si el cambio no se aplicó

### 4. Logging Detallado
- **Archivo**: `mailbox.php`
- **Mejoras**:
  - Logging antes y después de cada cambio de estado
  - Verificación del estado antes y después de las acciones
  - Tiempo de espera aumentado (0.2 segundos)

### 5. Herramienta de Debug
- **Archivo**: `debug-message.php` (nuevo)
- **Funcionalidad**:
  - Muestra el estado del mensaje usando todos los métodos disponibles
  - Permite probar el marcado de mensajes en tiempo real
  - Proporciona información detallada para diagnosticar problemas

### 6. Enlace de Debug Temporal
- **Archivo**: `mailbox.php`
- **Cambio**: Añadido enlace 🔍 en cada mensaje para acceso rápido al debug

## Cómo Probar las Correcciones

1. **Acceder a la aplicación**: http://localhost:8080
2. **Iniciar sesión** con tus credenciales IMAP
3. **Usar el enlace 🔍** junto a cualquier mensaje para ver el debug detallado
4. **Probar marcar/desmarcar** mensajes y verificar que el estado cambie correctamente
5. **Revisar los logs** en tiempo real:
   ```bash
   docker-compose logs -f
   ```

## Métodos de Verificación del Estado

El nuevo método `getMessageSeenStatus()` utiliza estos enfoques en orden:

1. **imap_fetch_overview**: Método más confiable para obtener flags
2. **imap_fetch_overview con rango**: Alternativa si el primer método falla
3. **imap_headerinfo**: Fallback usando propiedades Seen/Unseen del header

## Debugging Adicional

Si el problema persiste:

1. Usar `debug-message.php?id=X&folder=INBOX` para ver el estado detallado
2. Revisar los logs de PHP para mensajes de debug
3. Verificar que el servidor IMAP soporte correctamente las flags \Seen

## Archivo de Logs

Los logs se pueden ver con:
```bash
docker-compose logs -f imap-client
```

Buscar líneas que contengan:
- `=== MARK AS READ ACTION ===`
- `=== MARK AS UNREAD ACTION ===`
- `Debug: Message X`