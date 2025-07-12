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
    
    if (empty($email) || empty($password)) {
        $error = 'Por favor, complete todos los campos.';
    } else {
        try {
            $imapClient = new ImapClient($email, $password);
            $imapClient->connect();
            
            $_SESSION['logged_in'] = true;
            $_SESSION['email'] = $email;
            $_SESSION['password'] = $password;
            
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
                <label for="email">Email:</label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="password">Contraseña:</label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn">Iniciar Sesión</button>
            
            <div class="mt-20 text-center">
                <small>
                    Servidor: <?php echo Config::get('IMAP_SERVER'); ?>:<?php echo Config::get('IMAP_PORT'); ?>
                </small>
            </div>
        </form>
    </div>
</body>
</html>
