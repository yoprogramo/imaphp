<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';

$error = '';
$success = '';

// Verificar si ya está logueado
if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    header('Location: mailbox.php');
    exit;
}

// Procesar formulario de login
if ($_POST) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $serverId = $_POST['server'] ?? Config::getDefaultServer();
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos.';
    } else {
        try {
            $imapClient = new ImapClient($email, $password, $serverId);
            $imapClient->connect();
            
            $_SESSION['logged_in'] = true;
            $_SESSION['email'] = $email;
            $_SESSION['password'] = $password;
            $_SESSION['current_server'] = $serverId;
            
            header('Location: mailbox.php');
            exit;
        } catch (Exception $e) {
            $error = 'Error de autenticación: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Login</title>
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
    <div class="login-container">
        <form class="login-form" method="POST">
            <h1>
                <img src="assets/logo.svg" alt="Logo" class="login-logo">
                <span class="login-title"><?php echo Config::get('APP_NAME', 'IMAP Client'); ?></span>
            </h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="server">Servidor:</label>
                <select id="server" name="server" required>
                    <?php 
                    $servers = Config::getServers();
                    $defaultServer = Config::getDefaultServer();
                    $selectedServer = $_POST['server'] ?? $defaultServer;
                    
                    foreach ($servers as $serverId => $server): 
                    ?>
                        <option value="<?php echo htmlspecialchars($serverId); ?>"
                                <?php echo $serverId === $selectedServer ? 'selected' : ''; ?>
                                data-imap="<?php echo htmlspecialchars($server['imap']['server']); ?>"
                                data-port="<?php echo htmlspecialchars($server['imap']['port']); ?>">
                            <?php echo htmlspecialchars($server['name']); ?>
                            <?php if ($server['description']): ?>
                                - <?php echo htmlspecialchars($server['description']); ?>
                            <?php endif; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small id="server-info" class="server-info"></small>
            </div>
            
            <div class="form-group">
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn">Iniciar Sesión</button>
        </form>
    </div>

    <script>
        // Actualizar información del servidor cuando se cambia la selección
        document.getElementById('server').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const serverInfo = document.getElementById('server-info');
            const imapServer = selectedOption.getAttribute('data-imap');
            const imapPort = selectedOption.getAttribute('data-port');
            
            if (imapServer && imapPort) {
                serverInfo.textContent = `${imapServer}:${imapPort}`;
            } else {
                serverInfo.textContent = 'Configuración desde variables de entorno';
            }
        });
        
        // Ejecutar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('server').dispatchEvent(new Event('change'));
        });
    </script>
</body>
</html>
