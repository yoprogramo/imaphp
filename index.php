<?php
require_once 'config/config.php';
require_once 'classes/ImapClient.php';
require_once 'classes/UserProfile.php';

Config::load();

// Inicializar sistema de traducciones
$i18n = I18n::getInstance();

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
        $error = __('login.error_empty_fields');
    } else {
        try {
            $imapClient = new ImapClient($email, $password, $serverId);
            $imapClient->connect();
            
            // Crear o cargar perfil de usuario
            $userProfile = new UserProfile($email, $serverId);
            
            // Actualizar fecha de último login y estadísticas
            $clientIp = $_SERVER['REMOTE_ADDR'] ?? $_SERVER['HTTP_X_FORWARDED_FOR'] ?? 'unknown';
            $userProfile->updateLastLogin($clientIp);
            
            // Establecer variables de sesión
            $_SESSION['logged_in'] = true;
            $_SESSION['email'] = $email;
            $_SESSION['password'] = $password;
            $_SESSION['current_server'] = $serverId;
            
            // Actualizar idioma de la sesión según perfil del usuario
            $userLang = $userProfile->getLanguage();
            if ($userLang) {
                $i18n->setLanguage($userLang);
            }
            
            // Obtener la última carpeta visitada para redirigir
            $lastFolder = $userProfile->getLastFolder();
            
            header('Location: mailbox.php?folder=' . urlencode($lastFolder));
            exit;
        } catch (Exception $e) {
            $error = __('login.error_auth', null, ['message' => $e->getMessage()]);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars(__('app.name')); ?> - <?php echo htmlspecialchars(__('login.title')); ?></title>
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
        <!-- Selector de idioma -->
        <div class="language-selector">
            <select id="language-select" onchange="changeLanguage(this.value)">
                <?php 
                $currentLang = $i18n->getCurrentLanguage();
                $availableLanguages = $i18n->getAvailableLanguages();
                foreach ($availableLanguages as $code => $name): 
                ?>
                    <option value="<?php echo $code; ?>" <?php echo $code === $currentLang ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        
        <form class="login-form" method="POST">
            <h1>
                <img src="assets/logo.svg" alt="Logo" class="login-logo">
                <span class="login-title"><?php echo htmlspecialchars(__('app.name')); ?></span>
            </h1>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <?php if ($success): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
            <?php endif; ?>
            
            <div class="form-group">
                <label for="server"><?php _e('login.server_label'); ?></label>
                <div class="server-selector-container">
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
                        <option value="__add_new__"><?php echo __('login.add_new_server'); ?></option>
                    </select>
                    <button type="button" id="edit-server-btn" class="btn btn-sm edit-server-btn" title="<?php echo htmlspecialchars(__('login.edit_server')); ?>">✏️</button>
                </div>
                <small id="server-info" class="server-info"></small>
            </div>
            
            <div class="form-group">
                <label for="email"><?php _e('login.email_label'); ?></label>
                <input type="email" id="email" name="email" required 
                       value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
            </div>
            
            <div class="form-group">
                <label for="password"><?php _e('login.password_label'); ?></label>
                <input type="password" id="password" name="password" required>
            </div>
            
            <button type="submit" class="btn"><?php echo __('login.login_button'); ?></button>
        </form>
    </div>

    <!-- Modal para añadir/editar servidor -->
    <div id="server-modal" class="modal" style="display: none;">
        <div class="modal-content">
            <div class="modal-header">
                <h3 id="modal-title">Añadir Servidor</h3>
                <span class="close" onclick="closeServerModal()">&times;</span>
            </div>
            <form id="server-form">
                <div class="modal-body">
                    <div class="form-group">
                        <label for="server-name">Nombre del servidor:</label>
                        <input type="text" id="server-name" name="name" required 
                               placeholder="Ej: Mi servidor de correo">
                    </div>
                    
                    <div class="form-group">
                        <label for="server-description">Descripción (opcional):</label>
                        <input type="text" id="server-description" name="description" 
                               placeholder="Descripción del servidor">
                    </div>
                    
                    <div class="form-group">
                        <label for="server-domain">Dominio (opcional):</label>
                        <input type="text" id="server-domain" name="domain" 
                               placeholder="ejemplo.com - usado para generar el ID">
                    </div>
                    
                    <fieldset class="server-config-section">
                        <legend>Configuración IMAP</legend>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="imap-server">Servidor IMAP:</label>
                                <input type="text" id="imap-server" name="imap_server" required 
                                       placeholder="imap.ejemplo.com">
                            </div>
                            <div class="form-group">
                                <label for="imap-port">Puerto:</label>
                                <input type="number" id="imap-port" name="imap_port" required 
                                       value="993" min="1" max="65535">
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="checkbox-label">
                                <input type="checkbox" id="imap-ssl" name="imap_ssl" checked>
                                Usar SSL/TLS
                            </label>
                        </div>
                    </fieldset>
                    
                    <fieldset class="server-config-section">
                        <legend>Configuración SMTP</legend>
                        <div class="form-row">
                            <div class="form-group">
                                <label for="smtp-server">Servidor SMTP:</label>
                                <input type="text" id="smtp-server" name="smtp_server" required 
                                       placeholder="smtp.ejemplo.com">
                            </div>
                            <div class="form-group">
                                <label for="smtp-port">Puerto:</label>
                                <input type="number" id="smtp-port" name="smtp_port" required 
                                       value="587" min="1" max="65535">
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="smtp-secure">Seguridad:</label>
                            <select id="smtp-secure" name="smtp_secure" required>
                                <option value="tls">TLS (recomendado)</option>
                                <option value="ssl">SSL</option>
                                <option value="">Sin cifrado</option>
                            </select>
                        </div>
                    </fieldset>
                </div>
                
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" onclick="closeServerModal()">
                        Cancelar
                    </button>
                    <button type="button" id="delete-server-btn" class="btn btn-danger" 
                            onclick="deleteServer()" style="display: none;">
                        Eliminar
                    </button>
                    <button type="submit" class="btn btn-primary">
                        Guardar
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        let currentEditingServerId = null;
        let isNewServer = false;

        // Actualizar información del servidor cuando se cambia la selección
        document.getElementById('server').addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            const serverInfo = document.getElementById('server-info');
            const imapServer = selectedOption.getAttribute('data-imap');
            const imapPort = selectedOption.getAttribute('data-port');
            const editBtn = document.getElementById('edit-server-btn');
            
            // Mostrar/ocultar botón de editar
            if (this.value === '__add_new__') {
                editBtn.style.display = 'none';
                openServerModal(true);
                // Volver a la selección anterior
                this.selectedIndex = this.selectedIndex > 0 ? this.selectedIndex - 1 : 0;
                return;
            } else {
                editBtn.style.display = 'inline-block';
            }
            
            if (imapServer && imapPort) {
                serverInfo.textContent = `${imapServer}:${imapPort}`;
            } else {
                serverInfo.textContent = 'Configuración desde variables de entorno';
            }
        });

        // Botón de editar servidor
        document.getElementById('edit-server-btn').addEventListener('click', function() {
            const serverSelect = document.getElementById('server');
            const selectedServerId = serverSelect.value;
            
            if (selectedServerId && selectedServerId !== '__add_new__') {
                openServerModal(false, selectedServerId);
            }
        });

        // Manejar envío del formulario de servidor
        document.getElementById('server-form').addEventListener('submit', function(e) {
            e.preventDefault();
            saveServer();
        });

        function openServerModal(isNew = true, serverId = null) {
            currentEditingServerId = serverId;
            isNewServer = isNew;
            
            const modal = document.getElementById('server-modal');
            const modalTitle = document.getElementById('modal-title');
            const deleteBtn = document.getElementById('delete-server-btn');
            const form = document.getElementById('server-form');
            
            // Resetear formulario
            form.reset();
            
            if (isNew) {
                modalTitle.textContent = 'Añadir Nuevo Servidor';
                deleteBtn.style.display = 'none';
                // Valores por defecto
                document.getElementById('imap-port').value = '993';
                document.getElementById('smtp-port').value = '587';
                document.getElementById('imap-ssl').checked = true;
                document.getElementById('smtp-secure').value = 'tls';
            } else {
                modalTitle.textContent = 'Editar Servidor';
                deleteBtn.style.display = serverId === 'default' ? 'none' : 'inline-block';
                loadServerData(serverId);
            }
            
            modal.style.display = 'block';
            
            // Auto-complete common email providers
            document.getElementById('imap-server').addEventListener('input', function() {
                const value = this.value.toLowerCase();
                const smtpField = document.getElementById('smtp-server');
                const imapPortField = document.getElementById('imap-port');
                const smtpPortField = document.getElementById('smtp-port');
                const smtpSecureField = document.getElementById('smtp-secure');
                const sslCheckbox = document.getElementById('imap-ssl');
                
                // Auto-fill common providers
                if (value.includes('gmail')) {
                    if (this.value !== 'imap.gmail.com') this.value = 'imap.gmail.com';
                    smtpField.value = 'smtp.gmail.com';
                    imapPortField.value = 993;
                    smtpPortField.value = 587;
                    smtpSecureField.value = 'tls';
                    sslCheckbox.checked = true;
                } else if (value.includes('outlook') || value.includes('hotmail') || value.includes('live')) {
                    if (this.value !== 'outlook.office365.com') this.value = 'outlook.office365.com';
                    smtpField.value = 'smtp-mail.outlook.com';
                    imapPortField.value = 993;
                    smtpPortField.value = 587;
                    smtpSecureField.value = 'tls';
                    sslCheckbox.checked = true;
                } else if (value.includes('yahoo')) {
                    if (this.value !== 'imap.mail.yahoo.com') this.value = 'imap.mail.yahoo.com';
                    smtpField.value = 'smtp.mail.yahoo.com';
                    imapPortField.value = 993;
                    smtpPortField.value = 587;
                    smtpSecureField.value = 'tls';
                    sslCheckbox.checked = true;
                }
            });
        }

        function closeServerModal() {
            document.getElementById('server-modal').style.display = 'none';
            currentEditingServerId = null;
            isNewServer = false;
        }

        function loadServerData(serverId) {
            fetch(`server-manager.php?action=get_server&server_id=${encodeURIComponent(serverId)}`, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const server = data.data;
                    document.getElementById('server-name').value = server.name || '';
                    document.getElementById('server-description').value = server.description || '';
                    document.getElementById('imap-server').value = server.imap.server || '';
                    document.getElementById('imap-port').value = server.imap.port || 993;
                    document.getElementById('imap-ssl').checked = server.imap.ssl;
                    document.getElementById('smtp-server').value = server.smtp.server || '';
                    document.getElementById('smtp-port').value = server.smtp.port || 587;
                    document.getElementById('smtp-secure').value = server.smtp.secure || 'tls';
                } else {
                    showMessage('Error al cargar datos del servidor: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error de conexión al cargar el servidor', 'error');
            });
        }

        function saveServer() {
            const form = document.getElementById('server-form');
            const formData = new FormData(form);
            
            // Validar campos requeridos
            const requiredFields = ['name', 'imap_server', 'imap_port', 'smtp_server', 'smtp_port'];
            for (let field of requiredFields) {
                if (!formData.get(field) || formData.get(field).trim() === '') {
                    showMessage(`El campo ${field.replace('_', ' ')} es requerido`, 'error');
                    return;
                }
            }
            
            // Preparar datos para envío
            const serverData = {
                server_id: currentEditingServerId,
                is_new: isNewServer,
                name: formData.get('name'),
                description: formData.get('description'),
                domain: formData.get('domain'),
                imap_server: formData.get('imap_server'),
                imap_port: parseInt(formData.get('imap_port')),
                imap_ssl: formData.get('imap_ssl') === 'on',
                smtp_server: formData.get('smtp_server'),
                smtp_port: parseInt(formData.get('smtp_port')),
                smtp_secure: formData.get('smtp_secure')
            };
            
            fetch('server-manager.php?action=save_server', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(serverData)
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    closeServerModal();
                    updateServerSelector(data.data.server_id);
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error de conexión al guardar el servidor', 'error');
            });
        }

        function deleteServer() {
            if (!currentEditingServerId || currentEditingServerId === 'default') {
                showMessage('No se puede eliminar este servidor', 'error');
                return;
            }
            
            if (!confirm('¿Está seguro de que desea eliminar este servidor?')) {
                return;
            }
            
            fetch('server-manager.php?action=delete_server', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    server_id: currentEditingServerId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showMessage(data.message, 'success');
                    closeServerModal();
                    updateServerSelector();
                } else {
                    showMessage('Error: ' + data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error de conexión al eliminar el servidor', 'error');
            });
        }

        function updateServerSelector(selectServerId = null) {
            fetch('server-manager.php?action=get_servers', {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    const serverSelect = document.getElementById('server');
                    const currentValue = selectServerId || serverSelect.value;
                    
                    // Limpiar opciones excepto "añadir nuevo"
                    while (serverSelect.firstChild && serverSelect.firstChild.value !== '__add_new__') {
                        serverSelect.removeChild(serverSelect.firstChild);
                    }
                    
                    // Añadir servidores
                    const servers = data.data;
                    const addNewOption = serverSelect.querySelector('option[value="__add_new__"]');
                    
                    Object.keys(servers).forEach(serverId => {
                        const server = servers[serverId];
                        const option = document.createElement('option');
                        option.value = serverId;
                        option.textContent = server.name;
                        if (server.description) {
                            option.textContent += ' - ' + server.description;
                        }
                        option.setAttribute('data-imap', server.imap.server || '');
                        option.setAttribute('data-port', server.imap.port || '');
                        
                        serverSelect.insertBefore(option, addNewOption);
                    });
                    
                    // Seleccionar el servidor especificado o mantener la selección actual
                    if (selectServerId && servers[selectServerId]) {
                        serverSelect.value = selectServerId;
                    } else if (!servers[currentValue]) {
                        serverSelect.selectedIndex = 0;
                    }
                    
                    // Disparar evento de cambio para actualizar la información
                    serverSelect.dispatchEvent(new Event('change'));
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showMessage('Error al actualizar la lista de servidores', 'error');
            });
        }

        function showMessage(message, type = 'info') {
            // Crear elemento de mensaje
            const messageDiv = document.createElement('div');
            messageDiv.className = `alert alert-${type === 'error' ? 'danger' : type}`;
            messageDiv.textContent = message;
            messageDiv.style.position = 'fixed';
            messageDiv.style.top = '20px';
            messageDiv.style.right = '20px';
            messageDiv.style.zIndex = '10000';
            messageDiv.style.minWidth = '300px';
            messageDiv.style.padding = '15px';
            messageDiv.style.borderRadius = '4px';
            messageDiv.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
            
            document.body.appendChild(messageDiv);
            
            // Eliminar después de 5 segundos
            setTimeout(() => {
                if (messageDiv.parentNode) {
                    messageDiv.parentNode.removeChild(messageDiv);
                }
            }, 5000);
        }

        // Cerrar modal al hacer clic fuera de él
        window.addEventListener('click', function(e) {
            const modal = document.getElementById('server-modal');
            if (e.target === modal) {
                closeServerModal();
            }
        });

        // Ejecutar al cargar la página
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('server').dispatchEvent(new Event('change'));
        });

        // Auto-complete common email providers
        document.getElementById('imap-server').addEventListener('input', function() {
            const value = this.value.toLowerCase();
            const smtpField = document.getElementById('smtp-server');
            const imapPortField = document.getElementById('imap-port');
            const smtpPortField = document.getElementById('smtp-port');
            const smtpSecureField = document.getElementById('smtp-secure');
            const sslCheckbox = document.getElementById('imap-ssl');
            
            // Auto-fill common providers
            if (value.includes('gmail')) {
                if (this.value !== 'imap.gmail.com') this.value = 'imap.gmail.com';
                smtpField.value = 'smtp.gmail.com';
                imapPortField.value = 993;
                smtpPortField.value = 587;
                smtpSecureField.value = 'tls';
                sslCheckbox.checked = true;
            } else if (value.includes('outlook') || value.includes('hotmail') || value.includes('live')) {
                if (this.value !== 'outlook.office365.com') this.value = 'outlook.office365.com';
                smtpField.value = 'smtp-mail.outlook.com';
                imapPortField.value = 993;
                smtpPortField.value = 587;
                smtpSecureField.value = 'tls';
                sslCheckbox.checked = true;
            } else if (value.includes('yahoo')) {
                if (this.value !== 'imap.mail.yahoo.com') this.value = 'imap.mail.yahoo.com';
                smtpField.value = 'smtp.mail.yahoo.com';
                imapPortField.value = 993;
                smtpPortField.value = 587;
                smtpSecureField.value = 'tls';
                sslCheckbox.checked = true;
            }
        });
        
        // Función para cambiar idioma
        function changeLanguage(language) {
            fetch('language-manager.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    language: language
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    // Recargar la página para aplicar el nuevo idioma
                    window.location.reload();
                } else {
                    console.error('Error al cambiar idioma:', data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
            });
        }
    </script>
</body>
</html>
