<?php
// Script de prueba SMTP - test-smtp.php
// Para probar la configuración SMTP independientemente

require_once 'config/config.php';
require_once 'classes/SmtpClient.php';

// Configuración de prueba
$testEmail = 'test@example.com'; // Cambiar por email de prueba
$testPassword = 'password'; // Cambiar por contraseña de prueba
$testTo = 'destinatario@example.com'; // Cambiar por email destino

echo "<h2>Prueba de Configuración SMTP</h2>\n";
echo "<p><strong>Servidor SMTP:</strong> " . Config::get('SMTP_SERVER') . "</p>\n";
echo "<p><strong>Puerto:</strong> " . Config::get('SMTP_PORT') . "</p>\n";
echo "<p><strong>Seguridad:</strong> " . Config::get('SMTP_SECURE') . "</p>\n";
echo "<hr>\n";

if ($_POST && isset($_POST['test_email']) && isset($_POST['test_password']) && isset($_POST['test_to'])) {
    $testEmail = $_POST['test_email'];
    $testPassword = $_POST['test_password'];
    $testTo = $_POST['test_to'];
    
    try {
        echo "<p>🔄 Iniciando prueba de envío...</p>\n";
        
        $smtpClient = new SmtpClient($testEmail, $testPassword);
        $smtpClient->sendMail(
            $testTo,
            'Prueba SMTP - ' . date('Y-m-d H:i:s'),
            'Este es un mensaje de prueba enviado desde el cliente IMAP PHP.\n\nConfiguración SMTP:\n- Servidor: ' . Config::get('SMTP_SERVER') . '\n- Puerto: ' . Config::get('SMTP_PORT') . '\n- Seguridad: ' . Config::get('SMTP_SECURE'),
            false
        );
        
        echo "<p>✅ <strong>¡Mensaje enviado correctamente!</strong></p>\n";
        echo "<p>El correo fue enviado usando la conexión SMTP directa.</p>\n";
        
    } catch (Exception $e) {
        echo "<p>❌ <strong>Error al enviar:</strong></p>\n";
        echo "<p style='color: red; background: #fee; padding: 10px; border-left: 4px solid red;'>" . htmlspecialchars($e->getMessage()) . "</p>\n";
        
        // Sugerencias de solución
        echo "<h3>💡 Posibles soluciones:</h3>\n";
        echo "<ul>\n";
        echo "<li>Verificar que las credenciales sean correctas</li>\n";
        echo "<li>Verificar la configuración del servidor SMTP en .env</li>\n";
        echo "<li>Para Gmail: usar contraseña de aplicación</li>\n";
        echo "<li>Verificar que el puerto no esté bloqueado por firewall</li>\n";
        echo "<li>Verificar que la cuenta permita conexiones SMTP</li>\n";
        echo "</ul>\n";
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba SMTP - <?php echo Config::get('APP_NAME', 'IMAP Client'); ?></title>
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
    <div class="container" style="max-width: 600px; margin: 50px auto;">
        <form method="POST" class="login-form">
            <h2 style="display: flex; flex-direction: column; align-items: center; gap: 15px;">
                <img src="assets/logo.svg" alt="Logo" style="height: 50px; width: auto;">
                🧪 Prueba de Configuración SMTP
            </h2>
            
            <div class="form-group">
                <label for="test_email">Email de envío:</label>
                <input type="email" id="test_email" name="test_email" required 
                       value="<?php echo htmlspecialchars($_POST['test_email'] ?? ''); ?>"
                       placeholder="tu-email@gmail.com">
            </div>
            
            <div class="form-group">
                <label for="test_password">Contraseña:</label>
                <input type="password" id="test_password" name="test_password" required
                       placeholder="Tu contraseña o contraseña de aplicación">
            </div>
            
            <div class="form-group">
                <label for="test_to">Email destino:</label>
                <input type="email" id="test_to" name="test_to" required 
                       value="<?php echo htmlspecialchars($_POST['test_to'] ?? ''); ?>"
                       placeholder="destinatario@example.com">
            </div>
            
            <button type="submit" class="btn">🚀 Probar Envío SMTP</button>
            
            <div style="margin-top: 20px; text-align: center;">
                <a href="index.php" class="btn" style="background: #6c757d;">← Volver al login</a>
            </div>
        </form>
        
        <div style="margin-top: 30px; font-size: 14px; color: #666;">
            <h3>📋 Configuraciones comunes:</h3>
            <p><strong>Gmail:</strong><br>
            SMTP_SERVER=smtp.gmail.com<br>
            SMTP_PORT=587<br>
            SMTP_SECURE=tls</p>
            
            <p><strong>Outlook:</strong><br>
            SMTP_SERVER=smtp.live.com<br>
            SMTP_PORT=587<br>
            SMTP_SECURE=tls</p>
        </div>
    </div>
</body>
</html>
