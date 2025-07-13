<?php
require_once 'config/config.php';
require_once 'classes/UserProfile.php';

// Verificar autenticación
if (!isset($_SESSION['logged_in']) || $_SESSION['logged_in'] !== true) {
    header('Location: index.php');
    exit;
}

$error = '';
$success = '';

// Cargar perfil de usuario (siempre crear nuevo objeto, no usar sesión)
$userProfile = new UserProfile($_SESSION['email'], $_SESSION['current_server'] ?? null);

// Procesar actualización de preferencias
if ($_POST) {
    if (isset($_POST['action']) && $_POST['action'] === 'update_preferences') {
        try {
            // Actualizar preferencias básicas
            if (isset($_POST['messages_per_page'])) {
                $messagesPerPage = intval($_POST['messages_per_page']);
                if ($messagesPerPage >= 10 && $messagesPerPage <= 100) {
                    $userProfile->setPreference('messages_per_page', $messagesPerPage);
                }
            }
            
            $userProfile->setPreference('auto_mark_read', isset($_POST['auto_mark_read']));
            $userProfile->setPreference('show_preview', isset($_POST['show_preview']));
            $userProfile->setPreference('use_signature_new', isset($_POST['use_signature_new']));
            $userProfile->setPreference('use_signature_reply', isset($_POST['use_signature_reply']));
            
            $success = 'Preferencias actualizadas correctamente.';
        } catch (Exception $e) {
            $error = 'Error al actualizar preferencias: ' . $e->getMessage();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'update_signature') {
        try {
            $signatureHtml = $_POST['signature_html'] ?? '';
            $signatureEnabled = isset($_POST['signature_enabled']);
            
            $userProfile->updateSignature($signatureHtml, $signatureEnabled);
            $success = 'Firma actualizada correctamente.';
        } catch (Exception $e) {
            $error = 'Error al actualizar firma: ' . $e->getMessage();
        }
    }
}

$profileData = $userProfile->getProfileData();
$statistics = $userProfile->getStatistics();
$signature = $userProfile->getSignature();
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Perfil de Usuario</title>
    <link rel="stylesheet" href="assets/style.css">
    
    <!-- Quill Editor para firma -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.min.js"></script>
    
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
                    <a href="profile.php" class="profile-btn" title="Ver perfil">👤</a>
                    <a href="contacts.php" class="profile-btn" title="Gestionar contactos">📇</a>
                    <a href="logout.php" class="logout-btn">Cerrar Sesión</a>
                </div>
            </div>
        </div>
    </header>

    <div class="container">
        <div class="main-layout">
            <aside class="sidebar">
                <div class="btn-group" style="flex-direction: column; width: 100%;">
                    <a href="mailbox.php" class="btn">← Volver al buzón</a>
                    <a href="compose.php" class="btn compose-btn">✉ Redactar</a>
                </div>
            </aside>

            <main class="content">
                <div class="page-header">
                    <h1>👤 Perfil de Usuario</h1>
                    <p>Gestiona tus preferencias y revisa estadísticas de uso</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="profile-sections">
                    <!-- Información del Usuario -->
                    <div class="profile-section">
                        <h2>📧 Información del Usuario</h2>
                        <div class="info-grid">
                            <div class="info-item">
                                <strong>Email:</strong>
                                <span><?php echo htmlspecialchars($profileData['email']); ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Servidor:</strong>
                                <span><?php echo htmlspecialchars($profileData['server_id']); ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Perfil creado:</strong>
                                <span><?php echo $profileData['created_at'] ? date('d/m/Y H:i', strtotime($profileData['created_at'])) : 'N/A'; ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Último acceso:</strong>
                                <span><?php echo $profileData['last_login'] ? date('d/m/Y H:i', strtotime($profileData['last_login'])) : 'Primer acceso'; ?></span>
                            </div>
                            <div class="info-item">
                                <strong>Última carpeta visitada:</strong>
                                <span><?php echo htmlspecialchars($profileData['last_folder_visited']); ?></span>
                            </div>
                        </div>
                    </div>

                    <!-- Preferencias -->
                    <div class="profile-section">
                        <h2>⚙️ Preferencias</h2>
                        <form method="POST" class="preferences-form">
                            <input type="hidden" name="action" value="update_preferences">
                            
                            <div class="form-group">
                                <label for="messages_per_page">Mensajes por página:</label>
                                <select name="messages_per_page" id="messages_per_page" class="form-control">
                                    <option value="10" <?php echo $userProfile->getPreference('messages_per_page', 20) == 10 ? 'selected' : ''; ?>>10</option>
                                    <option value="20" <?php echo $userProfile->getPreference('messages_per_page', 20) == 20 ? 'selected' : ''; ?>>20</option>
                                    <option value="50" <?php echo $userProfile->getPreference('messages_per_page', 20) == 50 ? 'selected' : ''; ?>>50</option>
                                    <option value="100" <?php echo $userProfile->getPreference('messages_per_page', 20) == 100 ? 'selected' : ''; ?>>100</option>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="auto_mark_read" value="1" 
                                           <?php echo $userProfile->getPreference('auto_mark_read', true) ? 'checked' : ''; ?>>
                                    Marcar automáticamente como leído al abrir mensaje
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="show_preview" value="1" 
                                           <?php echo $userProfile->getPreference('show_preview', true) ? 'checked' : ''; ?>>
                                    Mostrar vista previa de adjuntos
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="use_signature_new" value="1" 
                                           <?php echo $userProfile->getPreference('use_signature_new', true) ? 'checked' : ''; ?>>
                                    Usar firma en mensajes nuevos
                                </label>
                            </div>
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="use_signature_reply" value="1" 
                                           <?php echo $userProfile->getPreference('use_signature_reply', true) ? 'checked' : ''; ?>>
                                    Usar firma en respuestas
                                </label>
                            </div>
                            
                            <button type="submit" class="btn btn-primary">
                                💾 Guardar Preferencias
                            </button>
                        </form>
                    </div>

                    <!-- Gestión de Firma -->
                    <div class="profile-section">
                        <h2>✍️ Firma de Email</h2>
                        <form method="POST" class="signature-form">
                            <input type="hidden" name="action" value="update_signature">
                            
                            <div class="form-group">
                                <label class="checkbox-label">
                                    <input type="checkbox" name="signature_enabled" value="1" 
                                           <?php echo $signature['enabled'] ? 'checked' : ''; ?>>
                                    Habilitar firma
                                </label>
                                <small class="form-help">
                                    La firma se agregará automáticamente a tus correos según las preferencias configuradas arriba.
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <label for="signature_html">Contenido de la firma (HTML):</label>
                                <div class="signature-editor-container">
                                    <div id="signature-editor" style="height: 200px;"></div>
                                    <textarea name="signature_html" id="signature_html" style="display: none;"><?php echo htmlspecialchars($signature['html']); ?></textarea>
                                </div>
                                <small class="form-help">
                                    Puedes usar HTML para formatear tu firma. Incluye tu nombre, cargo, datos de contacto, etc.
                                </small>
                            </div>
                            
                            <div class="form-group">
                                <div class="signature-buttons">
                                    <button type="submit" class="btn btn-primary">
                                        💾 Guardar Firma
                                    </button>
                                    <button type="button" class="btn btn-info" id="preview-signature-btn">
                                        👁️ Vista Previa
                                    </button>
                                </div>
                            </div>
                            
                            <?php if (!empty($signature['html'])): ?>
                                <div class="signature-info">
                                    <h4>ℹ️ Información de la firma:</h4>
                                    <p><strong>Estado:</strong> <?php echo $signature['enabled'] ? '✅ Habilitada' : '❌ Deshabilitada'; ?></p>
                                    <?php if ($signature['created_at']): ?>
                                        <p><strong>Creada:</strong> <?php echo date('d/m/Y H:i', strtotime($signature['created_at'])); ?></p>
                                    <?php endif; ?>
                                    <?php if ($signature['updated_at']): ?>
                                        <p><strong>Última actualización:</strong> <?php echo date('d/m/Y H:i', strtotime($signature['updated_at'])); ?></p>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </form>
                    </div>

                    <!-- Estadísticas -->
                    <div class="profile-section">
                        <h2>📊 Estadísticas de Uso</h2>
                        <div class="stats-grid">
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $statistics['total_logins'] ?? 0; ?></div>
                                <div class="stat-label">Total de accesos</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo $statistics['last_ip'] ?? 'N/A'; ?></div>
                                <div class="stat-label">Última IP</div>
                            </div>
                            <div class="stat-item">
                                <div class="stat-number"><?php echo basename($userProfile->getProfilePath()); ?></div>
                                <div class="stat-label">Archivo de perfil</div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <style>
    .profile-sections {
        display: flex;
        flex-direction: column;
        gap: 30px;
    }
    
    .profile-section {
        background: white;
        border-radius: 8px;
        padding: 25px;
        box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
        border: 1px solid #e9ecef;
    }
    
    .profile-section h2 {
        margin-top: 0;
        margin-bottom: 20px;
        color: #495057;
        border-bottom: 2px solid #f8f9fa;
        padding-bottom: 10px;
    }
    
    .info-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
        gap: 15px;
    }
    
    .info-item {
        display: flex;
        justify-content: space-between;
        padding: 10px;
        background: #f8f9fa;
        border-radius: 4px;
        border-left: 4px solid #007bff;
    }
    
    .info-item strong {
        color: #495057;
    }
    
    .preferences-form .form-group {
        margin-bottom: 20px;
    }
    
    .preferences-form label {
        display: block;
        margin-bottom: 5px;
        font-weight: 500;
        color: #495057;
    }
    
    .checkbox-label {
        display: flex !important;
        align-items: center;
        gap: 10px;
        cursor: pointer;
    }
    
    .checkbox-label input[type="checkbox"] {
        margin: 0;
    }
    
    .form-control {
        width: 100%;
        max-width: 200px;
        padding: 8px 12px;
        border: 1px solid #ced4da;
        border-radius: 4px;
        font-size: 14px;
    }
    
    .stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
        gap: 20px;
    }
    
    .stat-item {
        text-align: center;
        padding: 20px;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        border-radius: 8px;
    }
    
    .stat-number {
        font-size: 2em;
        font-weight: bold;
        margin-bottom: 5px;
    }
    
    .stat-label {
        font-size: 0.9em;
        opacity: 0.9;
    }
    
    @media (max-width: 768px) {
        .info-grid {
            grid-template-columns: 1fr;
        }
        
        .info-item {
            flex-direction: column;
            gap: 5px;
        }
        
        .stats-grid {
            grid-template-columns: 1fr;
        }
    }
    
    /* Estilos para gestión de firma */
    .signature-form .form-group {
        margin-bottom: 20px;
    }
    
    .signature-editor-container {
        border: 1px solid #ced4da;
        border-radius: 4px;
        overflow: hidden;
    }
    
    .signature-info {
        background: #f8f9fa;
        border: 1px solid #e9ecef;
        border-radius: 4px;
        padding: 15px;
        margin-top: 20px;
    }
    
    .signature-info h4 {
        margin-top: 0;
        margin-bottom: 10px;
        color: #495057;
    }
    
    .signature-info p {
        margin: 5px 0;
        font-size: 0.9em;
        color: #6c757d;
    }
    
    .form-help {
        color: #6c757d;
        font-size: 0.85em;
        margin-top: 5px;
        display: block;
    }
    
    /* Modal para vista previa */
    .modal {
        display: none;
        position: fixed;
        z-index: 1000;
        left: 0;
        top: 0;
        width: 100%;
        height: 100%;
        overflow: auto;
        background-color: rgba(0,0,0,0.4);
    }
    
    .modal-content {
        background-color: #fefefe;
        margin: 5% auto;
        padding: 20px;
        border: none;
        border-radius: 8px;
        width: 80%;
        max-width: 600px;
        box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
    }
    
    .modal-header {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin-bottom: 20px;
        border-bottom: 1px solid #e9ecef;
        padding-bottom: 15px;
    }
    
    .modal-header h3 {
        margin: 0;
        color: #495057;
    }
    
    .close {
        color: #aaa;
        font-size: 28px;
        font-weight: bold;
        cursor: pointer;
        background: none;
        border: none;
    }
    
    .close:hover,
    .close:focus {
        color: black;
    }
    
    .signature-preview {
        border: 1px solid #e9ecef;
        border-radius: 4px;
        padding: 15px;
        background: white;
        min-height: 100px;
    }
    </style>
    
    <!-- Vista previa modal -->
    <div id="signatureModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>👁️ Vista Previa de la Firma</h3>
                <button class="close" onclick="closeSignaturePreview()">&times;</button>
            </div>
            <div class="signature-preview" id="signaturePreview">
                <!-- Aquí se mostrará la vista previa -->
            </div>
        </div>
    </div>
    
    <script>
        let signatureEditor = null;
        
        document.addEventListener('DOMContentLoaded', function() {
            // Configurar editor de firma
            const signatureQuillConfig = {
                theme: 'snow',
                placeholder: 'Escribe tu firma aquí...',
                modules: {
                    toolbar: [
                        [{ 'header': [3, 4, false] }],
                        ['bold', 'italic', 'underline'],
                        [{ 'color': [] }, { 'background': [] }],
                        [{ 'align': [] }],
                        [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                        ['link'],
                        ['clean']
                    ]
                }
            };
            
            signatureEditor = new Quill('#signature-editor', signatureQuillConfig);
            
            // Cargar contenido inicial
            const initialSignature = document.getElementById('signature_html').value;
            if (initialSignature) {
                signatureEditor.root.innerHTML = initialSignature;
            }
            
            // Sincronizar contenido con textarea
            signatureEditor.on('text-change', function() {
                const content = signatureEditor.root.innerHTML;
                document.getElementById('signature_html').value = content;
            });
        });
        
        // Vista previa de firma
        function showSignaturePreview() {
            const signatureContent = signatureEditor.root.innerHTML;
            const previewDiv = document.getElementById('signaturePreview');
            
            if (signatureContent.trim() === '<p><br></p>' || signatureContent.trim() === '') {
                previewDiv.innerHTML = '<p style="color: #6c757d; font-style: italic;">La firma está vacía</p>';
            } else {
                previewDiv.innerHTML = signatureContent;
            }
            
            document.getElementById('signatureModal').style.display = 'block';
        }
        
        function closeSignaturePreview() {
            document.getElementById('signatureModal').style.display = 'none';
        }
        
        // Manejar clic en vista previa
        document.getElementById('preview-signature-btn').addEventListener('click', function(e) {
            e.preventDefault();
            showSignaturePreview();
        });
        
        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('signatureModal');
            if (event.target == modal) {
                modal.style.display = 'none';
            }
        }
        
        // Manejar envío del formulario de firma
        document.querySelector('.signature-form').addEventListener('submit', function(e) {
            // Sincronizar contenido antes de enviar
            if (signatureEditor) {
                const content = signatureEditor.root.innerHTML;
                document.getElementById('signature_html').value = content;
            }
        });
    </script>
</body>
</html>
