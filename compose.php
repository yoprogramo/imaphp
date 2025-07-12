<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';
require_once 'classes/SmtpClient.php';

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';
$isReply = isset($_GET['reply']);
$replyMessageId = intval($_GET['reply'] ?? 0);
$currentFolder = $_GET['folder'] ?? 'INBOX';

// Datos por defecto
$to = '';
$subject = '';
$body = '';

// Si es una respuesta, cargar datos del mensaje original
if ($isReply && $replyMessageId) {
    try {
        $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password']);
        $imapClient->selectFolder($currentFolder);
        $originalMessage = $imapClient->getMessage($replyMessageId);
        
        $to = $originalMessage['from'];
        $subject = 'Re: ' . preg_replace('/^Re:\s*/', '', $originalMessage['subject']);
        
        // Formatear mensaje original
        $originalBody = strip_tags($originalMessage['body']);
        $originalBody = preg_replace('/\n+/', "\n", $originalBody);
        $body = "\n\n--- Mensaje original ---\n";
        $body .= "De: " . $originalMessage['from'] . "\n";
        $body .= "Fecha: " . $originalMessage['date'] . "\n";
        $body .= "Asunto: " . $originalMessage['subject'] . "\n\n";
        $body .= $originalBody;
        
    } catch (Exception $e) {
        $error = 'Error al cargar el mensaje original: ' . $e->getMessage();
    }
}

// Procesar envío
if ($_POST) {
    $to = trim($_POST['to'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = $_POST['body'] ?? '';
    
    if (empty($to) || empty($subject) || empty($body)) {
        $error = 'Por favor, complete todos los campos.';
    } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor, ingrese una dirección de email válida.';
    } else {
        try {
            $smtpClient = new SmtpClient($_SESSION['email'], $_SESSION['password']);
            
            $smtpClient->sendMail($to, $subject, $body, false);
            $success = 'Mensaje enviado correctamente vía SMTP.';
            $to = '';
            $subject = '';
            $body = '';
        } catch (Exception $e) {
            $error = 'Error SMTP al enviar el mensaje: ' . $e->getMessage();
            error_log('SMTP Error: ' . $e->getMessage()); // Log para debugging
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Redactar</title>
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
                <a href="mailbox.php" class="btn">← Volver al buzón</a>
                
                <?php if ($isReply): ?>
                    <a href="message.php?folder=<?php echo urlencode($currentFolder); ?>&id=<?php echo $replyMessageId; ?>" 
                       class="btn">Ver mensaje original</a>
                <?php endif; ?>
            </aside>

            <main class="content">
                <h2><?php echo $isReply ? 'Responder mensaje' : 'Redactar nuevo mensaje'; ?></h2>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <form class="compose-form" method="POST">
                    <div class="form-group">
                        <label for="to">Para:</label>
                        <input type="email" id="to" name="to" required 
                               value="<?php echo htmlspecialchars($to); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="subject">Asunto:</label>
                        <input type="text" id="subject" name="subject" required 
                               value="<?php echo htmlspecialchars($subject); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label for="body">Mensaje:</label>
                        <textarea id="body" name="body" required><?php echo htmlspecialchars($body); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn">📤 Enviar</button>
                        <a href="mailbox.php" class="btn" style="background: #6c757d;">Cancelar</a>
                    </div>
                </form>
            </main>
        </div>
    </div>
</body>
</html>
