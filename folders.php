<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';
require_once 'classes/I18n.php';

// Inicializar internacionalización
$i18n = I18n::getInstance();

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
    $imapClient->connect();
    
    // Procesar acciones
    if ($_POST) {
        $action = $_POST['action'] ?? '';
        
        if ($action === 'create_folder') {
            $folderName = trim($_POST['folder_name'] ?? '');
            if (empty($folderName)) {
                $error = __('folders.error_empty_name');
            } else {
                try {
                    $imapClient->createFolder($folderName);
                    $success = sprintf(__('folders.folder_created'), htmlspecialchars($folderName));
                } catch (Exception $e) {
                    $error = __('folders.error_creating') . ': ' . $e->getMessage();
                }
            }
        } elseif ($action === 'delete_folder') {
            $folderName = $_POST['folder_name'] ?? '';
            if (empty($folderName)) {
                $error = __('folders.error_invalid_name');
            } else {
                try {
                    $imapClient->deleteFolder($folderName);
                    $success = sprintf(__('folders.folder_deleted'), htmlspecialchars($folderName));
                } catch (Exception $e) {
                    $error = __('folders.error_deleting') . ': ' . $e->getMessage();
                }
            }
        }
    }
    
    // Obtener carpetas actualizadas
    $folders = $imapClient->getFolders();
    
    // Obtener información de cada carpeta
    $foldersInfo = [];
    foreach ($folders as $folder) {
        try {
            $info = $imapClient->getFolderInfo($folder);
            $foldersInfo[$folder] = $info;
        } catch (Exception $e) {
            // Si no se puede obtener info, usar valores por defecto
            $foldersInfo[$folder] = [
                'messages' => 0,
                'recent' => 0,
                'unseen' => 0
            ];
        }
    }
    
} catch (Exception $e) {
    $error = __('folders.error_connection') . ': ' . $e->getMessage();
    $folders = [];
    $foldersInfo = [];
}
?>

<!DOCTYPE html>
<html lang="<?php echo $i18n->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - <?php echo __('folders.title'); ?></title>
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
                        <span class="logo-sub"><?php echo __('app.title'); ?></span>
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
                <a href="mailbox.php" class="btn">← <?php echo __('navigation.back_to_inbox'); ?></a>
                <a href="compose.php" class="btn compose-btn">✉ <?php echo __('navigation.compose'); ?></a>
                <a href="search.php" class="btn">🔍 <?php echo __('navigation.search'); ?></a>
                
                <h3><?php echo __('navigation.folders'); ?></h3>
                <ul class="folder-list">
                    <li><a href="mailbox.php">📮 <?php echo __('navigation.inbox'); ?></a></li>
                    <li><a href="folders.php" class="active">📁 <?php echo __('folders.title'); ?></a></li>
                </ul>
            </aside>

            <main class="content">
                <h2>📁 <?php echo __('folders.title'); ?></h2>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <!-- Crear nueva carpeta -->
                <div class="folder-create-section" style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 30px;">
                    <h3>➕ <?php echo __('folders.create_new_folder'); ?></h3>
                    <form method="POST" style="display: flex; gap: 10px; align-items: end; flex-wrap: wrap;">
                        <input type="hidden" name="action" value="create_folder">
                        <div class="form-group" style="margin-bottom: 0; flex: 1; min-width: 200px;">
                            <label for="folder_name"><?php echo __('folders.folder_name_label'); ?></label>
                            <input type="text" id="folder_name" name="folder_name" required 
                                   placeholder="<?php echo __('folders.folder_name_placeholder'); ?>"
                                   style="width: 100%;">
                        </div>
                        <button type="submit" class="btn btn-success"><?php echo __('folders.create_folder_btn'); ?></button>
                    </form>
                </div>

                <!-- Lista de carpetas existentes -->
                <h3>📋 <?php echo __('folders.existing_folders'); ?></h3>
                <?php if (empty($folders)): ?>
                    <p class="text-center mt-20"><?php echo __('folders.no_folders_available'); ?></p>
                <?php else: ?>
                    <div class="folders-grid">
                        <?php foreach ($folders as $folder): ?>
                            <?php 
                                $info = $foldersInfo[$folder] ?? ['messages' => 0, 'recent' => 0, 'unseen' => 0];
                                $isSystemFolder = in_array($folder, ['INBOX', 'Sent', 'Drafts', 'Trash', 'Spam', 'Junk']);
                            ?>
                            <div class="folder-card">
                                <div class="folder-header">
                                    <h4>
                                        <?php if ($folder === 'INBOX'): ?>
                                            📥 <?php echo htmlspecialchars($folder); ?>
                                        <?php elseif (in_array($folder, ['Sent', 'Enviados'])): ?>
                                            📤 <?php echo htmlspecialchars($folder); ?>
                                        <?php elseif (in_array($folder, ['Drafts', 'Borradores'])): ?>
                                            📝 <?php echo htmlspecialchars($folder); ?>
                                        <?php elseif (in_array($folder, ['Trash', 'Papelera'])): ?>
                                            🗑️ <?php echo htmlspecialchars($folder); ?>
                                        <?php elseif (in_array($folder, ['Spam', 'Junk'])): ?>
                                            🚫 <?php echo htmlspecialchars($folder); ?>
                                        <?php else: ?>
                                            📁 <?php echo htmlspecialchars($folder); ?>
                                        <?php endif; ?>
                                    </h4>
                                    <?php if ($isSystemFolder): ?>
                                        <span class="system-badge"><?php echo __('folders.system_folder'); ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="folder-stats">
                                    <div class="stat">
                                        <span class="stat-label"><?php echo __('folders.total_messages'); ?>:</span>
                                        <span class="stat-value"><?php echo $info['messages']; ?></span>
                                    </div>
                                    <div class="stat">
                                        <span class="stat-label"><?php echo __('folders.unread_messages'); ?>:</span>
                                        <span class="stat-value unseen"><?php echo $info['unseen']; ?></span>
                                    </div>
                                    <?php if ($info['recent'] > 0): ?>
                                        <div class="stat">
                                            <span class="stat-label"><?php echo __('folders.recent_messages'); ?>:</span>
                                            <span class="stat-value recent"><?php echo $info['recent']; ?></span>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="folder-actions">
                                    <a href="mailbox.php?folder=<?php echo urlencode($folder); ?>" class="btn btn-sm">
                                        <?php echo __('folders.view_messages'); ?>
                                    </a>
                                    <?php if (!$isSystemFolder): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete_folder">
                                            <input type="hidden" name="folder_name" value="<?php echo htmlspecialchars($folder); ?>">
                                            <button type="submit" class="btn btn-sm btn-danger" 
                                                    onclick="return confirm('<?php echo sprintf(__('folders.confirm_delete'), htmlspecialchars($folder)); ?>')">
                                                <?php echo __('common.delete'); ?>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>

    <style>
        .folders-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }
        
        .folder-card {
            background: white;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 20px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: box-shadow 0.3s;
        }
        
        .folder-card:hover {
            box-shadow: 0 4px 8px rgba(0,0,0,0.15);
        }
        
        .folder-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .folder-header h4 {
            margin: 0;
            color: #333;
            font-size: 1.1rem;
        }
        
        .system-badge {
            background: #e3f2fd;
            color: #1976d2;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 500;
        }
        
        .folder-stats {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .stat {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 2px;
        }
        
        .stat-label {
            font-size: 0.85rem;
            color: #666;
        }
        
        .stat-value {
            font-weight: bold;
            font-size: 1.1rem;
            color: #333;
        }
        
        .stat-value.unseen {
            color: #f44336;
        }
        
        .stat-value.recent {
            color: #4caf50;
        }
        
        .folder-actions {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }
        
        @media (max-width: 768px) {
            .folders-grid {
                grid-template-columns: 1fr;
            }
            
            .folder-stats {
                justify-content: space-around;
            }
            
            .folder-actions {
                flex-direction: column;
            }
        }
    </style>
</body>
</html>
