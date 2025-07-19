<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';
require_once 'classes/UserProfile.php';

Config::load();

// Inicializar sistema de traducciones
$i18n = I18n::getInstance();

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
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
    $imapClient->selectFolder($currentFolder);
    
    // Cargar perfil de usuario y actualizar carpeta visitada
    $userProfile = new UserProfile($_SESSION['email'], $_SESSION['current_server'] ?? null);
    if ($currentFolder !== $userProfile->getLastFolder()) {
        $userProfile->updateLastFolder($currentFolder);
    }
    
    // Procesar acciones
    $accion = $_POST['action'] ?? '';
    if ($accion === 'delete') {
        $imapClient->deleteMessage($messageId);
        header('Location: mailbox.php?folder=' . urlencode($currentFolder));
        exit;
    } elseif ($accion === 'move') {
        if (isset($_POST['target_folder']) && !empty($_POST['target_folder'])) {
            $targetFolder = $_POST['target_folder'];
            try {
                $imapClient->moveMessage($messageId, $targetFolder);
                header('Location: mailbox.php?folder=' . urlencode($targetFolder));
                exit;
            } catch (Exception $moveError) {
                $error = 'Error al mover el mensaje: ' . $moveError->getMessage();
            }
        } else {
            $error = 'Debe seleccionar una carpeta de destino válida.';
        }
    } elseif ($accion === 'mark_read') {
        $imapClient->markAsRead($messageId);
        $success = 'Mensaje marcado como leído.';
    } elseif ($accion === 'mark_unread') {
        $imapClient->markAsUnread($messageId);
        $success = 'Mensaje marcado como no leído.';
    }
    
    // Obtener carpetas para el selector de mover
    $folders = $imapClient->getFolders();
    
    $message = $imapClient->getMessage($messageId);
    
    // Agregar automáticamente el contacto del remitente si el mensaje existe
    if ($message && !empty($message['from'])) {
        try {
            $userProfile->autoAddContactFromMessage($message['from']);
            // También actualizar el último contacto visto si ya existe
            $userProfile->updateContactLastSeen($message['from']);
        } catch (Exception $contactError) {
            // Error al agregar contacto, pero no interrumpir la carga del mensaje
            error_log("Error al agregar contacto automáticamente: " . $contactError->getMessage());
        }
    }
    
} catch (Exception $e) {
    $error = 'Error al cargar el mensaje: ' . $e->getMessage();
    $message = null;
    $folders = [];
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
    
    <style>
        .btn-group .btn-success {
            margin-right: 5px;
        }
        
        .btn-group .btn-success:last-child {
            margin-right: 0;
        }
        
        .reply-buttons {
            display: flex;
            gap: 5px;
            flex-wrap: wrap;
        }
        
        .reply-buttons .btn {
            min-width: 100px;
        }
        
        @media (max-width: 768px) {
            .reply-buttons {
                flex-direction: column;
            }
            
            .reply-buttons .btn {
                width: 100%;
                margin-bottom: 5px;
            }
        }
    </style>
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
                    <a href="profile.php" class="profile-btn" title="<?php echo __('navigation.profile'); ?>">👤</a>
                    <a href="contacts.php" class="profile-btn" title="<?php echo __('navigation.contacts'); ?>">📇</a>
                    <a href="logout.php" class="logout-btn"><?php echo __('navigation.logout'); ?></a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="main-layout">
            <aside class="sidebar">
                <div class="btn-group" style="flex-direction: column; width: 100%;">
                    <a href="mailbox.php?folder=<?php echo urlencode($currentFolder); ?>" class="btn">
                        ← <?php echo __('navigation.back_to_inbox'); ?>
                    </a>
                    
                    <a href="compose.php" class="btn compose-btn">✉ <?php echo __('navigation.compose'); ?></a>
                    
                    <a href="search.php" class="btn">🔍 <?php echo __('navigation.search'); ?></a>
                    
                    <?php if ($message): ?>
                        <div class="reply-buttons">
                            <a href="compose.php?reply=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                               class="btn btn-success" title="Responder solo al remitente">↩ Responder</a>
                            
                            <a href="compose.php?reply_all=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                               class="btn btn-success" title="Responder a todos los destinatarios">↩ Responder a todos</a>
                        </div>
                    <?php endif; ?>
                </div>
            </aside>

            <main class="content">
                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>
                
                <?php if ($error && !$message): ?>
                    <a href="mailbox.php?folder=<?php echo urlencode($currentFolder); ?>" class="btn">
                        Volver al buzón
                    </a>
                <?php elseif ($message): ?>
                    <div class="message-actions-header">
                        <div class="btn-group">
                            <div class="reply-buttons">
                                <a href="compose.php?reply=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                                   class="btn btn-sm btn-success" title="Responder solo al remitente">↩ Responder</a>
                                
                                <a href="compose.php?reply_all=<?php echo $messageId; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                                   class="btn btn-sm btn-success" title="Responder a todos los destinatarios">↩ Todos</a>
                            </div>
                               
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
                            
                            <form method="POST" class="inline-form move-form">
                                <input type="hidden" name="action" value="move">
                                <select name="target_folder" class="folder-select" 
                                        onchange="if(this.value !== '') { 
                                            if(confirm('¿Mover este mensaje a la carpeta \"' + this.options[this.selectedIndex].text + '\"?')) {
                                                this.form.submit(); 
                                            } else {
                                                this.selectedIndex = 0;
                                            }
                                        }">
                                    <option value="">📁 Mover a...</option>
                                    <?php foreach ($folders as $folderOption): ?>
                                        <option value="<?php echo htmlspecialchars($folderOption); ?>" 
                                                <?php echo $folderOption === $currentFolder ? 'disabled' : ''; ?>>
                                            <?php echo htmlspecialchars($folderOption); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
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
                            
                            <?php if (!empty($message['cc'])): ?>
                                <strong>CC:</strong>
                                <span><?php echo htmlspecialchars($message['cc']); ?></span>
                            <?php endif; ?>
                            
                            <strong>Fecha:</strong>
                            <span><?php echo $message['date']; ?></span>
                            
                            <?php if (!empty($message['attachments'])): ?>
                                <strong>Adjuntos:</strong>
                                <div class="attachments-list">
                                    <?php foreach ($message['attachments'] as $attachment): ?>
                                        <?php
                                        // Determinar icono según extensión
                                        $filename = $attachment['filename'];
                                        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                                        $icon = '📎'; // Por defecto
                                        
                                        switch ($extension) {
                                            case 'pdf':
                                                $icon = '📄';
                                                break;
                                            case 'doc':
                                            case 'docx':
                                                $icon = '📝';
                                                break;
                                            case 'xls':
                                            case 'xlsx':
                                                $icon = '📊';
                                                break;
                                            case 'ppt':
                                            case 'pptx':
                                                $icon = '📋';
                                                break;
                                            case 'zip':
                                            case 'rar':
                                            case '7z':
                                                $icon = '🗜️';
                                                break;
                                            case 'jpg':
                                            case 'jpeg':
                                            case 'png':
                                            case 'gif':
                                            case 'bmp':
                                                $icon = '🖼️';
                                                break;
                                            case 'mp3':
                                            case 'wav':
                                            case 'flac':
                                                $icon = '🎵';
                                                break;
                                            case 'mp4':
                                            case 'avi':
                                            case 'mkv':
                                                $icon = '🎬';
                                                break;
                                            case 'txt':
                                                $icon = '📃';
                                                break;
                                        }
                                        ?>
                                        <div class="attachment-item">
                                            <span class="attachment-info">
                                                <span class="attachment-icon"><?php echo $icon; ?></span>
                                                <span class="attachment-details">
                                                    <span class="attachment-name"><?php echo htmlspecialchars($attachment['filename']); ?></span>
                                                    <span class="attachment-size">(<?php echo number_format($attachment['size'] / 1024, 1); ?> KB)</span>
                                                </span>
                                            </span>
                                            <div class="attachment-actions">
                                                <?php
                                                // Determinar si se puede previsualizar
                                                $canPreview = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'bmp', 'txt', 'csv']);
                                                ?>
                                                
                                                <?php if ($canPreview): ?>
                                                    <a href="preview-attachment.php?message_id=<?php echo $messageId; ?>&part_id=<?php echo $attachment['part']; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                                                       class="btn btn-sm btn-preview" 
                                                       target="_blank"
                                                       title="Previsualizar <?php echo htmlspecialchars($attachment['filename']); ?>">
                                                        👁️ Ver
                                                    </a>
                                                <?php endif; ?>
                                                
                                                <a href="download-attachment.php?message_id=<?php echo $messageId; ?>&part_id=<?php echo $attachment['part']; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                                                   class="btn btn-sm btn-attachment" 
                                                   target="_blank"
                                                   title="Descargar <?php echo htmlspecialchars($attachment['filename']); ?>">
                                                    ⬇️ Descargar
                                                </a>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="message-body">
                        <?php echo $message['body']; ?>
                    </div>
                    
                    <div class="move-message-container">
                        <form method="POST" class="move-message-form">
                            <input type="hidden" name="action" value="move">
                            <label for="target_folder">Mover a carpeta:</label>
                            <select name="target_folder" id="target_folder" required>
                                <option value="">Seleccionar carpeta</option>
                                <?php foreach ($folders as $folder): ?>
                                    <option value="<?php echo htmlspecialchars($folder); ?>"
                                            <?php echo $folder === $currentFolder ? 'disabled' : ''; ?>>
                                        <?php echo htmlspecialchars($folder); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-move"
                                    onclick="return confirm('¿Mover este mensaje a la carpeta seleccionada?')">
                                📦 Mover
                            </button>
                        </form>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</body>
</html>
