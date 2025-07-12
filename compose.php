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
        $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
        $imapClient->selectFolder($currentFolder);
        $originalMessage = $imapClient->getMessage($replyMessageId);
        
        $to = $originalMessage['from'];
        $subject = 'Re: ' . preg_replace('/^Re:\s*/', '', $originalMessage['subject']);
        
        // Formatear mensaje original
        $originalBody = $originalMessage['body'];
        
        // Si el mensaje original es HTML, mantenemos el formato HTML
        if (strpos($originalBody, '<') !== false) {
            $body = "<br><br><hr><strong>--- Mensaje original ---</strong><br>";
            $body .= "<strong>De:</strong> " . htmlspecialchars($originalMessage['from']) . "<br>";
            $body .= "<strong>Fecha:</strong> " . htmlspecialchars($originalMessage['date']) . "<br>";
            $body .= "<strong>Asunto:</strong> " . htmlspecialchars($originalMessage['subject']) . "<br><br>";
            $body .= "<blockquote style='border-left: 3px solid #ccc; padding-left: 10px; margin: 10px 0; color: #666;'>";
            $body .= $originalBody;
            $body .= "</blockquote>";
        } else {
            // Mensaje original en texto plano
            $originalBody = strip_tags($originalBody);
            $originalBody = preg_replace('/\n+/', "\n", $originalBody);
            $body = "\n\n--- Mensaje original ---\n";
            $body .= "De: " . $originalMessage['from'] . "\n";
            $body .= "Fecha: " . $originalMessage['date'] . "\n";
            $body .= "Asunto: " . $originalMessage['subject'] . "\n\n";
            $body .= $originalBody;
        }
        
    } catch (Exception $e) {
        $error = 'Error al cargar el mensaje original: ' . $e->getMessage();
    }
}

// Procesar envío
if ($_POST) {
    $to = trim($_POST['to'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $body = $_POST['body'] ?? '';
    $isHtml = isset($_POST['is_html']) && $_POST['is_html'] === 'true';
    
    if (empty($to) || empty($subject) || empty($body)) {
        $error = 'Por favor, complete todos los campos.';
    } elseif (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        $error = 'Por favor, ingrese una dirección de email válida.';
    } else {
        try {
            $smtpClient = new SmtpClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
            
            // Si el contenido contiene tags HTML, tratarlo como HTML
            if (!$isHtml && (strpos($body, '<') !== false || strpos($body, '>') !== false)) {
                $isHtml = true;
            }
            
            $smtpClient->sendMail($to, $subject, $body, $isHtml);
            $success = 'Mensaje enviado correctamente vía SMTP' . ($isHtml ? ' (formato HTML)' : ' (texto plano)') . '.';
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
    
    <!-- Quill Editor -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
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
                    <input type="hidden" id="is_html" name="is_html" value="true">
                    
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
                        <div class="editor-controls">
                            <button type="button" id="toggle-editor" class="btn btn-sm">🔧 Cambiar modo editor</button>
                            <button type="button" id="templates-btn" class="btn btn-sm">📄 Plantillas</button>
                            <span id="editor-mode" class="editor-mode-indicator">Modo: Visual</span>
                        </div>
                        <div id="quill-editor" style="height: 400px; display: block;"></div>
                        <textarea id="body" name="body" style="display: none;"><?php echo htmlspecialchars($body); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn">📤 Enviar</button>
                        <a href="mailbox.php" class="btn" style="background: #6c757d;">Cancelar</a>
                    </div>
                </form>
            </main>
        </div>
    </div>

    <script>
        let quillEditor = null;
        let isVisualMode = true;

        // Plantillas de correo
        const emailTemplates = {
            formal: {
                title: "Correo Formal",
                content: `<p>Estimado/a [Nombre],</p>
                         <p>Espero que este mensaje le encuentre bien.</p>
                         <p>[Su mensaje aquí]</p>
                         <p>Atentamente,<br>
                         [Su nombre]</p>`
            },
            informal: {
                title: "Correo Informal",
                content: `<p>Hola [Nombre],</p>
                         <p>¡Espero que estés bien!</p>
                         <p>[Su mensaje aquí]</p>
                         <p>Saludos,<br>
                         [Su nombre]</p>`
            },
            agradecimiento: {
                title: "Agradecimiento",
                content: `<p>Hola [Nombre],</p>
                         <p>Quería tomarme un momento para agradecerte por [motivo].</p>
                         <p>[Detalles adicionales]</p>
                         <p>¡Muchas gracias!</p>
                         <p>Saludos cordiales,<br>
                         [Su nombre]</p>`
            },
            seguimiento: {
                title: "Seguimiento",
                content: `<p>Hola [Nombre],</p>
                         <p>Escribo para hacer seguimiento sobre [tema].</p>
                         <p>[Detalles del seguimiento]</p>
                         <p>Quedo atento/a a su respuesta.</p>
                         <p>Saludos,<br>
                         [Su nombre]</p>`
            }
        };

        // Configuración del editor Quill
        const quillConfig = {
            theme: 'snow',
            placeholder: 'Escriba su mensaje aquí...',
            modules: {
                toolbar: [
                    [{ 'header': [1, 2, 3, false] }],
                    ['bold', 'italic', 'underline', 'strike'],
                    [{ 'color': [] }, { 'background': [] }],
                    [{ 'align': [] }],
                    [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                    ['blockquote', 'code-block'],
                    ['link'],
                    ['clean']
                ]
            }
        };

        // Función para alternar entre modo visual y texto plano
        function toggleEditorMode() {
            const quillContainer = document.getElementById('quill-editor');
            const textarea = document.getElementById('body');
            
            if (isVisualMode) {
                // Cambiar a modo texto plano
                if (quillEditor) {
                    const htmlContent = quillEditor.root.innerHTML;
                    
                    // Convertir HTML a texto plano
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = htmlContent;
                    const textContent = tempDiv.textContent || tempDiv.innerText || '';
                    
                    textarea.value = textContent;
                    document.getElementById('is_html').value = 'false';
                }
                
                quillContainer.style.display = 'none';
                textarea.style.display = 'block';
                textarea.style.height = '400px';
                textarea.setAttribute('required', 'required');
                isVisualMode = false;
            } else {
                // Cambiar a modo visual
                const textContent = textarea.value;
                
                quillContainer.style.display = 'block';
                textarea.style.display = 'none';
                textarea.removeAttribute('required');
                
                if (quillEditor) {
                    // Convertir texto plano a HTML básico
                    const htmlContent = textContent.replace(/\n/g, '<br>');
                    quillEditor.root.innerHTML = htmlContent;
                }
                
                document.getElementById('is_html').value = 'true';
                isVisualMode = true;
            }
            updateModeIndicator();
        }

        // Actualizar indicador de modo
        function updateModeIndicator() {
            const indicator = document.getElementById('editor-mode');
            indicator.textContent = isVisualMode ? 'Modo: Visual' : 'Modo: Texto';
            indicator.className = isVisualMode ? 'editor-mode-indicator visual' : 'editor-mode-indicator text';
        }

        // Función para mostrar plantillas
        function showTemplates() {
            const template = prompt(
                "Seleccione una plantilla:\n" +
                "1 - Correo Formal\n" +
                "2 - Correo Informal\n" +
                "3 - Agradecimiento\n" +
                "4 - Seguimiento\n\n" +
                "Ingrese el número (1-4):"
            );

            const templates = ['formal', 'informal', 'agradecimiento', 'seguimiento'];
            const selectedTemplate = templates[parseInt(template) - 1];

            if (selectedTemplate && emailTemplates[selectedTemplate]) {
                if (isVisualMode && quillEditor) {
                    quillEditor.root.innerHTML = emailTemplates[selectedTemplate].content;
                } else {
                    // Convertir HTML a texto plano para modo texto
                    const tempDiv = document.createElement('div');
                    tempDiv.innerHTML = emailTemplates[selectedTemplate].content;
                    const textContent = tempDiv.textContent || tempDiv.innerText || '';
                    document.getElementById('body').value = textContent;
                }
            }
        }

        // Event listeners
        document.getElementById('toggle-editor').addEventListener('click', toggleEditorMode);
        document.getElementById('templates-btn').addEventListener('click', showTemplates);

        // Inicializar editor al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            const textarea = document.getElementById('body');
            
            // Remover required del textarea ya que usaremos validación personalizada
            textarea.removeAttribute('required');
            
            quillEditor = new Quill('#quill-editor', quillConfig);
            
            // Añadir validación visual en tiempo real
            quillEditor.on('text-change', function() {
                const textContent = quillEditor.getText().trim();
                const editorContainer = document.getElementById('quill-editor');
                
                if (textContent.length === 0) {
                    editorContainer.style.borderColor = '#dc3545';
                } else {
                    editorContainer.style.borderColor = '#ced4da';
                }
            });
            
            // Cargar contenido inicial si existe
            const initialContent = textarea.value;
            if (initialContent) {
                quillEditor.root.innerHTML = initialContent.replace(/\n/g, '<br>');
            }
            
            document.getElementById('is_html').value = 'true';
            updateModeIndicator();
        });

        // Manejar envío del formulario
        document.querySelector('.compose-form').addEventListener('submit', function(e) {
            if (isVisualMode && quillEditor) {
                // Sincronizar contenido del editor con el textarea
                const content = quillEditor.root.innerHTML;
                document.getElementById('body').value = content;
                
                // Validar que hay contenido
                const textContent = quillEditor.getText().trim();
                if (!textContent || textContent.length === 0) {
                    e.preventDefault();
                    alert('Por favor, escriba un mensaje antes de enviar.');
                    return false;
                }
            } else {
                // Modo texto: validar textarea
                const textarea = document.getElementById('body');
                if (!textarea.value.trim()) {
                    e.preventDefault();
                    alert('Por favor, escriba un mensaje antes de enviar.');
                    textarea.focus();
                    return false;
                }
            }
        });
    </script>
</body>
</html>
