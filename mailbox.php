<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$currentFolder = $_GET['folder'] ?? 'INBOX';
$page = intval($_GET['page'] ?? 1);
$isRefresh = isset($_GET['refresh']);

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
    $imapClient->connect();
    
    // Obtener carpetas
    $folders = $imapClient->getFolders();
    
    // Mostrar mensaje de actualización
    if ($isRefresh && !isset($_POST['action'])) {
        $success = 'Lista de mensajes actualizada correctamente.';
    }
    
    error_log(print_r($_POST, true));
    $accion = $_POST['action'] ?? '';
    // Procesar acciones
    if ($accion === 'mark_read' && isset($_POST['message_id'])) {
        error_log('=== MARK AS READ ACTION ===');
        error_log('Marking message as read: ' . $_POST['message_id']);
        try {
            $messageId = intval($_POST['message_id']);
            $imapClient->selectFolder($currentFolder);
            
            // Debug: Verificar información del mensaje antes de marcarlo
            $messageInfo = $imapClient->getMessageInfo($messageId);
            error_log('Message before marking: ID=' . $messageId . ', Seen=' . ($messageInfo['seen'] ? 'true' : 'false') . ', Subject=' . $messageInfo['subject']);
            
            $imapClient->markAsRead($messageId);
            
            // Dar tiempo para que el servidor procese el cambio
            usleep(200000); // 0.2 segundos
            
            // Verificar después del cambio
            $messageInfoAfter = $imapClient->getMessageInfo($messageId);
            error_log('Message after marking: ID=' . $messageId . ', Seen=' . ($messageInfoAfter['seen'] ? 'true' : 'false'));
            
            $success = 'Mensaje "' . htmlspecialchars($messageInfo['subject']) . '" marcado como leído.';
        } catch (Exception $e) {
            error_log('Error marking as read: ' . $e->getMessage());
            $error = 'Error al marcar como leído: ' . $e->getMessage();
        }
    } elseif ($accion === 'mark_unread' && isset($_POST['message_id'])) {
        error_log('=== MARK AS UNREAD ACTION ===');
        error_log('Marking message as unread: ' . $_POST['message_id']);
        try {
            $messageId = intval($_POST['message_id']);
            $imapClient->selectFolder($currentFolder);
            
            // Debug: Verificar información del mensaje antes de marcarlo
            $messageInfo = $imapClient->getMessageInfo($messageId);
            error_log('Message before marking: ID=' . $messageId . ', Seen=' . ($messageInfo['seen'] ? 'true' : 'false') . ', Subject=' . $messageInfo['subject']);
            
            $imapClient->markAsUnread($messageId);
            
            // Dar tiempo para que el servidor procese el cambio
            usleep(200000); // 0.2 segundos
            
            // Verificar después del cambio
            $messageInfoAfter = $imapClient->getMessageInfo($messageId);
            error_log('Message after marking: ID=' . $messageId . ', Seen=' . ($messageInfoAfter['seen'] ? 'true' : 'false'));
            
            $success = 'Mensaje "' . htmlspecialchars($messageInfo['subject']) . '" marcado como no leído.';
        } catch (Exception $e) {
            error_log('Error marking as unread: ' . $e->getMessage());
            $error = 'Error al marcar como no leído: ' . $e->getMessage();
        }
    } elseif ($accion === 'delete' && isset($_POST['message_id'])) {
        error_log('Deleting message: ' . $_POST['message_id']);
        try {
            $messageId = intval($_POST['message_id']);
            $imapClient->selectFolder($currentFolder);
            
            // Debug: Verificar información del mensaje antes de eliminarlo
            $messageInfo = $imapClient->getMessageInfo($messageId);
            
            $imapClient->deleteMessage($messageId);
            $success = 'Mensaje "' . htmlspecialchars($messageInfo['subject']) . '" eliminado correctamente.';
        } catch (Exception $e) {
            $error = 'Error al eliminar mensaje: ' . $e->getMessage();
        }
    } elseif ($accion === 'move' && isset($_POST['message_id']) && isset($_POST['target_folder'])) {
        error_log('Moving message: ' . $_POST['message_id'] . ' to folder: ' . $_POST['target_folder']);
        try {
            $messageId = intval($_POST['message_id']);
            $targetFolder = $_POST['target_folder'];
            $imapClient->selectFolder($currentFolder);
            
            // Debug: Verificar información del mensaje antes de moverlo
            $messageInfo = $imapClient->getMessageInfo($messageId);
            
            $imapClient->moveMessage($messageId, $targetFolder);
            $success = 'Mensaje "' . htmlspecialchars($messageInfo['subject']) . '" movido a "' . htmlspecialchars($targetFolder) . '" correctamente.';
        } catch (Exception $e) {
            $error = 'Error al mover mensaje: ' . $e->getMessage();
        }
    }
    
    // Obtener mensajes
    $result = $imapClient->getMessages($currentFolder, $page, 20);
    $messages = $result['messages'];
    $totalPages = $result['pages'];
    $totalMessages = $result['total'];
    
} catch (Exception $e) {
    $error = 'Error al conectar con el servidor: ' . $e->getMessage();
    $folders = [];
    $messages = [];
    $totalPages = 1;
    $totalMessages = 0;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Buzón</title>
    <link rel="stylesheet" href="assets/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="apple-touch-icon" href="assets/favicon.png">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#764ba2">
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo">
                    <img src="assets/favicon.svg" alt="Logo" class="logo-icon">
                    <div class="logo-text">
                        <span class="logo-main"><?php echo Config::get('APP_NAME', 'IMAP Client'); ?></span>
                        <span class="logo-sub">Cliente de Correo</span>
                    </div>
                </div>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                    <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="main-layout">
            <aside class="sidebar">
                <a href="compose.php" class="btn compose-btn">✉ Redactar</a>
                <a href="folders.php" class="btn" style="margin-bottom: 10px;">📁 Gestionar Carpetas</a>
                
                <h3>Carpetas</h3>
                <ul class="folder-list">
                    <?php foreach ($folders as $folder): ?>
                        <li>
                            <a href="?folder=<?php echo urlencode($folder); ?>" 
                               class="<?php echo $folder === $currentFolder ? 'active' : ''; ?>">
                                <?php echo htmlspecialchars($folder); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>

            <main class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="refresh-container">
                    <div>
                        <h2><?php echo htmlspecialchars($currentFolder); ?> (<?php echo $totalMessages; ?> mensajes)</h2>
                        <span class="last-updated">Última actualización: <?php echo date('d/m/Y H:i:s'); ?></span>
                    </div>
                    <div class="refresh-actions">
                        <a href="?folder=<?php echo urlencode($currentFolder); ?>&page=<?php echo $page; ?>&refresh=1" 
                           class="btn btn-sm btn-refresh" title="Actualizar lista de mensajes">
                            🔄 Actualizar
                        </a>
                        <a href="compose.php" class="btn btn-sm btn-success">
                            ✉ Redactar
                        </a>
                    </div>
                </div>

                <?php if (empty($messages)): ?>
                    <p class="text-center mt-20">No hay mensajes en esta carpeta.</p>
                <?php else: ?>
                    <table class="message-list">
                        <thead>
                            <tr>
                                <th>Estado</th>
                                <th>De</th>
                                <th>Asunto</th>
                                <th>Fecha</th>
                                <th>Adjuntos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr class="<?php echo !$message['seen'] ? 'unread' : 'read'; ?>">
                                    <td data-label="Estado">
                                        <span class="message-status <?php echo !$message['seen'] ? 'unread' : 'read'; ?>">
                                            <?php if (!$message['seen']): ?>
                                                ● No leído
                                            <?php else: ?>
                                                ✓ Leído
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td data-label="De">
                                        <?php echo htmlspecialchars($message['from_name'] ?: $message['from']); ?>
                                    </td>
                                    <td data-label="Asunto" class="subject">
                                        <a href="message.php?folder=<?php echo urlencode($currentFolder); ?>&id=<?php echo $message['id']; ?>">
                                            <?php echo htmlspecialchars($message['subject']); ?>
                                        </a>
                                    </td>
                                    <td data-label="Fecha"><?php echo $message['date']; ?></td>
                                    <td data-label="Adjuntos">
                                        <?php echo $message['attachments'] ? '📎' : ''; ?>
                                    </td>
                                    <td data-label="Acciones">
                                        <div class="message-actions">
                                            <a href="message.php?folder=<?php echo urlencode($currentFolder); ?>&id=<?php echo $message['id']; ?>" 
                                               class="btn btn-sm">Ver</a>
                                               
                                            <!-- Debug link (temporal) -->
                                            <a href="debug-message.php?folder=<?php echo urlencode($currentFolder); ?>&id=<?php echo $message['id']; ?>" 
                                               class="btn btn-sm" style="background:#ffc107;color:#000;" title="Debug estado">🔍</a>
                                               
                                            <?php if (!$message['seen']): ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="action" value="mark_read">
                                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-read" title="Marcar como leído">
                                                        ✓ Leído
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <form method="POST" class="inline-form">
                                                    <input type="hidden" name="action" value="mark_unread">
                                                    <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-unread" title="Marcar como no leído">
                                                        ↺ No leído
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                            
                                            <form method="POST" class="inline-form">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('¿Estás seguro de que quieres eliminar este mensaje?')"
                                                        title="Eliminar mensaje">
                                                    🗑 Eliminar
                                                </button>
                                            </form>

                                            <form method="POST" class="inline-form">
                                                <input type="hidden" name="action" value="move">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <select name="target_folder" class="folder-select" 
                                                        onchange="this.form.submit()">
                                                    <option value="">Mover a...</option>
                                                    <?php foreach ($folders as $folderOption): ?>
                                                        <option value="<?php echo htmlspecialchars($folderOption); ?>" 
                                                                <?php echo $folderOption === $currentFolder ? 'disabled' : ''; ?>>
                                                            <?php echo htmlspecialchars($folderOption); ?>
                                                        </option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>

                    <?php if ($totalPages > 1): ?>
                        <div class="pagination">
                            <?php if ($page > 1): ?>
                                <a href="?folder=<?php echo urlencode($currentFolder); ?>&page=<?php echo $page - 1; ?>">
                                    ← Anterior
                                </a>
                            <?php endif; ?>
                            
                            <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <?php if ($i == $page): ?>
                                    <span class="current"><?php echo $i; ?></span>
                                <?php else: ?>
                                    <a href="?folder=<?php echo urlencode($currentFolder); ?>&page=<?php echo $i; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endif; ?>
                            <?php endfor; ?>
                            
                            <?php if ($page < $totalPages): ?>
                                <a href="?folder=<?php echo urlencode($currentFolder); ?>&page=<?php echo $page + 1; ?>">
                                    Siguiente →
                                </a>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
