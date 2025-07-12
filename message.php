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
$messageId = intval($_GET['id'] ?? 0);

if (!$messageId) {
    header('Location: mailbox.php?folder=' . urlencode($currentFolder));
    exit;
}

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password']);
    $imapClient->selectFolder($currentFolder);
    
    // Procesar acciones
    if ($_POST['action'] ?? '' === 'delete') {
        $imapClient->deleteMessage($messageId);
        header('Location: mailbox.php?folder=' . urlencode($currentFolder));
        exit;
    } elseif ($_POST['action'] ?? '' === 'mark_read') {
        $imapClient->markAsRead($messageId);
        $success = 'Mensaje marcado como leído.';
    } elseif ($_POST['action'] ?? '' === 'mark_unread') {
        $imapClient->markAsUnread($messageId);
        $success = 'Mensaje marcado como no leído.';
    }
    
    $message = $imapClient->getMessage($messageId);
    
} catch (Exception $e) {
    $error = 'Error al cargar el mensaje: ' . $e->getMessage();
    $message = null;
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Mensaje</title>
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
                <div class="btn-group" style="flex-direction: column; width: 100%;">
                    <a href="mailbox.php?folder=<?php echo urlencode($currentFolder); ?>" class="btn">
                        ← Volver al buzón
                    </a>
                    
                    <a href="compose.php" class="btn compose-btn">✉ Redactar</a>
                    
                    <?php if ($message): ?>
                        <a href="compose.php?reply=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                           class="btn btn-success">↩ Responder</a>
                    <?php endif; ?>
                </div>
            </aside>

            <main class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                    <a href="mailbox.php?folder=<?php echo urlencode($currentFolder); ?>" class="btn">
                        Volver al buzón
                    </a>
                <?php elseif ($message): ?>
                    <div class="message-actions-header">
                        <div class="btn-group">
                            <a href="compose.php?reply=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                               class="btn btn-sm btn-success">↩ Responder</a>
                               
                            <?php if (!$message['seen']): ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="action" value="mark_read">
                                    <button type="submit" class="btn btn-sm btn-read">
                                        ✓ Marcar como leído
                                    </button>
                                </form>
                            <?php else: ?>
                                <form method="POST" class="inline-form">
                                    <input type="hidden" name="action" value="mark_unread">
                                    <button type="submit" class="btn btn-sm btn-unread">
                                        ↺ Marcar como no leído
                                    </button>
                                </form>
                            <?php endif; ?>
                            
                            <form method="POST" class="inline-form">
                                <input type="hidden" name="action" value="delete">
                                <button type="submit" class="btn btn-sm btn-danger" 
                                        onclick="return confirm('¿Estás seguro de que quieres eliminar este mensaje?')">
                                    🗑 Eliminar
                                </button>
                            </form>
                        </div>
                    </div>

                    <div class="message-header">
                        <h2><?php echo htmlspecialchars($message['subject']); ?></h2>
                        <div class="message-meta">
                            <strong>De:</strong>
                            <span><?php echo htmlspecialchars($message['from_name'] ?: $message['from']); ?></span>
                            
                            <strong>Para:</strong>
                            <span><?php echo htmlspecialchars($message['to']); ?></span>
                            
                            <strong>Fecha:</strong>
                            <span><?php echo $message['date']; ?></span>
                            
                            <?php if (!empty($message['attachments'])): ?>
                                <strong>Adjuntos:</strong>
                                <span>
                                    <?php foreach ($message['attachments'] as $attachment): ?>
                                        📎 <?php echo htmlspecialchars($attachment['filename']); ?>
                                        (<?php echo number_format($attachment['size'] / 1024, 1); ?> KB)
                                        <br>
                                    <?php endforeach; ?>
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="message-body">
                        <?php echo $message['body']; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
