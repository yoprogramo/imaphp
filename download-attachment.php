<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    http_response_code(401);
    die('No autorizado');
}

// Verificar parámetros requeridos
$messageId = intval($_GET['message_id'] ?? 0);
$partId = $_GET['part_id'] ?? '';
$folder = $_GET['folder'] ?? 'INBOX';

if (!$messageId || !$partId) {
    http_response_code(400);
    die('Parámetros inválidos');
}

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
    $imapClient->selectFolder($folder);
    
    // Obtener el adjunto
    $attachment = $imapClient->getAttachment($messageId, $partId);
    
    if (!$attachment) {
        http_response_code(404);
        die('Adjunto no encontrado');
    }
    
    // Configurar headers para la descarga
    $filename = $attachment['filename'] ?? 'attachment';
    $mimeType = $attachment['mime_type'] ?? 'application/octet-stream';
    $size = strlen($attachment['data']);
    
    // Limpiar el nombre del archivo para seguridad
    $filename = basename($filename); // Prevenir directory traversal
    
    // Mejorar la sanitización preservando caracteres UTF-8
    // Remover solo caracteres potencialmente peligrosos
    $filename = preg_replace('/[\/\\\:\*\?"<>\|]/', '_', $filename);
    
    // Si el archivo queda vacío después de la limpieza, usar un nombre por defecto
    if (empty(trim($filename))) {
        $filename = 'attachment';
    }
    
    // Validar tipo MIME para seguridad adicional
    $safeMimeTypes = [
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.ms-excel',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-powerpoint',
        'application/vnd.openxmlformats-officedocument.presentationml.presentation',
        'application/zip',
        'application/x-rar-compressed',
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/bmp',
        'text/plain',
        'text/csv',
        'audio/mpeg',
        'audio/wav',
        'video/mp4',
        'video/avi',
        'application/octet-stream'
    ];
    
    if (!in_array($mimeType, $safeMimeTypes)) {
        $mimeType = 'application/octet-stream';
    }
    
    header('Content-Type: ' . $mimeType);
    
    // Mejorar el header Content-Disposition para nombres UTF-8
    // Usar RFC 6266 para nombres de archivos con caracteres especiales
    $filenameAscii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $filename);
    if ($filenameAscii !== $filename) {
        // Si el nombre contiene caracteres no-ASCII, usar ambos formatos
        header('Content-Disposition: attachment; filename="' . $filenameAscii . '"; filename*=UTF-8\'\'' . rawurlencode($filename));
    } else {
        // Si es solo ASCII, usar el formato simple
        header('Content-Disposition: attachment; filename="' . $filename . '"');
    }
    
    header('Content-Length: ' . $size);
    header('Cache-Control: no-cache, must-revalidate');
    header('Expires: 0');
    
    // Enviar el contenido del archivo
    echo $attachment['data'];
    
} catch (Exception $e) {
    error_log('Error downloading attachment: ' . $e->getMessage());
    http_response_code(500);
    die('Error al descargar el adjunto: ' . $e->getMessage());
}
?>
