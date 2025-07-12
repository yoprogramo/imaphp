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

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password']);
    $imapClient->connect();
    
    // Obtener carpetas
    $folders = $imapClient->getFolders();
    
    // Procesar acciones
    if ($_POST['action'] ?? '' === 'delete' && isset($_POST['message_id'])) {
        $imapClient->selectFolder($currentFolder);
        $imapClient->deleteMessage($_POST['message_id']);
        $success = 'Mensaje eliminado correctamente.';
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
</head>
<body>
    <header class="header">
        <div class="container">
            <div class="header-content">
                <div class="logo"><?php echo Config::get('APP_NAME', 'IMAP Client'); ?></div>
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

                <h2><?php echo htmlspecialchars($currentFolder); ?> (<?php echo $totalMessages; ?> mensajes)</h2>

                <?php if (empty($messages)): ?>
                    <p class="text-center mt-20">No hay mensajes en esta carpeta.</p>
                <?php else: ?>
                    <table class="message-list">
                        <thead>
                            <tr>
                                <th>De</th>
                                <th>Asunto</th>
                                <th>Fecha</th>
                                <th>Adjuntos</th>
                                <th>Acciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($messages as $message): ?>
                                <tr class="<?php echo !$message['seen'] ? 'unread' : ''; ?>">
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
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="delete">
                                                <input type="hidden" name="message_id" value="<?php echo $message['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-danger" 
                                                        onclick="return confirm('¿Estás seguro de que quieres eliminar este mensaje?')">
                                                    Eliminar
                                                </button>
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
