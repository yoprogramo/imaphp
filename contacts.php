<?php
require_once 'config/config.php';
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

// Cargar perfil de usuario
$userProfile = new UserProfile($_SESSION['email'], $_SESSION['current_server'] ?? null);

// Procesar acciones
if ($_POST) {
    $action = $_POST['action'] ?? '';
    
    try {
        switch ($action) {
            case 'add_contact':
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                
                if (empty($name) || empty($email)) {
                    throw new Exception('Nombre y email son obligatorios');
                }
                
                $userProfile->addContact($name, $email);
                $success = 'Contacto agregado correctamente.';
                break;
                
            case 'update_contact':
                $id = $_POST['contact_id'] ?? '';
                $name = trim($_POST['name'] ?? '');
                $email = trim($_POST['email'] ?? '');
                
                if (empty($id) || empty($name) || empty($email)) {
                    throw new Exception('Todos los campos son obligatorios');
                }
                
                $userProfile->updateContact($id, $name, $email);
                $success = 'Contacto actualizado correctamente.';
                break;
                
            case 'delete_contact':
                $id = $_POST['contact_id'] ?? '';
                
                if (empty($id)) {
                    throw new Exception('ID de contacto requerido');
                }
                
                $userProfile->deleteContact($id);
                $success = 'Contacto eliminado correctamente.';
                break;
        }
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

$contacts = $userProfile->getContacts();

// Ordenar contactos alfabéticamente por nombre
usort($contacts, function($a, $b) {
    return strcasecmp($a['name'], $b['name']);
});
?>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - Gestión de Contactos</title>
    <link rel="stylesheet" href="assets/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="apple-touch-icon" href="assets/favicon.png">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#764ba2">
    
    <style>
        .contacts-container {
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
            margin-top: 20px;
        }
        
        .contacts-list {
            background: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e9ecef;
        }
        
        .contact-form {
            background: white;
            border-radius: 8px;
            padding: 25px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
            border: 1px solid #e9ecef;
            height: fit-content;
            position: sticky;
            top: 20px;
        }
        
        .contact-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 15px;
            border: 1px solid #e9ecef;
            border-radius: 6px;
            margin-bottom: 10px;
            transition: all 0.2s ease;
        }
        
        .contact-item:hover {
            background-color: #f8f9fa;
            border-color: #007bff;
            transform: translateY(-1px);
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .contact-info {
            flex: 1;
        }
        
        .contact-name {
            font-weight: 600;
            color: #495057;
            margin-bottom: 3px;
        }
        
        .contact-email {
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .contact-meta {
            font-size: 0.8em;
            color: #adb5bd;
            margin-top: 5px;
        }
        
        .contact-actions {
            display: flex;
            gap: 5px;
        }
        
        .btn-edit {
            background: #28a745;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.8em;
            transition: background-color 0.2s;
        }
        
        .btn-edit:hover {
            background: #218838;
        }
        
        .btn-delete {
            background: #dc3545;
            color: white;
            border: none;
            padding: 5px 10px;
            border-radius: 3px;
            cursor: pointer;
            font-size: 0.8em;
            transition: background-color 0.2s;
        }
        
        .btn-delete:hover {
            background: #c82333;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
            color: #495057;
        }
        
        .form-group input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
            transition: border-color 0.2s;
        }
        
        .form-group input:focus {
            outline: none;
            border-color: #007bff;
            box-shadow: 0 0 0 2px rgba(0, 123, 255, 0.25);
        }
        
        .contacts-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            border-bottom: 2px solid #f8f9fa;
            padding-bottom: 15px;
        }
        
        .contacts-count {
            color: #6c757d;
            font-size: 0.9em;
        }
        
        .search-box {
            margin-bottom: 20px;
        }
        
        .search-box input {
            width: 100%;
            padding: 10px;
            border: 1px solid #ced4da;
            border-radius: 4px;
            font-size: 14px;
        }
        
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        
        .empty-state-icon {
            font-size: 3em;
            margin-bottom: 15px;
            opacity: 0.5;
        }
        
        @media (max-width: 1024px) {
            .contacts-container {
                grid-template-columns: 1fr;
            }
            
            .contact-form {
                position: static;
                order: -1;
            }
            
            .contact-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 10px;
            }
            
            .contact-actions {
                align-self: flex-end;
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
                    <a href="mailbox.php" class="btn">← <?php echo __('navigation.back_to_inbox'); ?></a>
                    <a href="compose.php" class="btn compose-btn">✉ <?php echo __('navigation.compose'); ?></a>
                    <a href="search.php" class="btn">🔍 <?php echo __('navigation.search'); ?></a>
                    <a href="profile.php" class="btn">👤 <?php echo __('navigation.profile'); ?></a>
                </div>
            </aside>

            <main class="content">
                <div class="page-header">
                    <h1>📇 Gestión de Contactos</h1>
                    <p>Administra tu lista de contactos de correo electrónico</p>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <div class="contacts-container">
                    <div class="contacts-list">
                        <div class="contacts-header">
                            <h2>📋 Lista de Contactos</h2>
                            <span class="contacts-count"><?php echo count($contacts); ?> contacto(s)</span>
                        </div>
                        
                        <?php if (!empty($contacts)): ?>
                            <div class="search-box">
                                <input type="text" id="searchInput" placeholder="Buscar por nombre o email..." 
                                       onkeyup="searchContacts()">
                            </div>
                            
                            <div id="contactsList">
                                <?php foreach ($contacts as $contact): ?>
                                    <div class="contact-item" data-name="<?php echo htmlspecialchars(strtolower($contact['name'])); ?>" 
                                         data-email="<?php echo htmlspecialchars(strtolower($contact['email'])); ?>">
                                        <div class="contact-info">
                                            <div class="contact-name"><?php echo htmlspecialchars($contact['name']); ?></div>
                                            <div class="contact-email"><?php echo htmlspecialchars($contact['email']); ?></div>
                                            <div class="contact-meta">
                                                <?php if (isset($contact['last_seen'])): ?>
                                                    Último contacto: <?php echo date('d/m/Y H:i', strtotime($contact['last_seen'])); ?>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                        <div class="contact-actions">
                                            <button type="button" class="btn-edit" 
                                                    onclick="editContact('<?php echo $contact['id']; ?>', '<?php echo htmlspecialchars($contact['name'], ENT_QUOTES); ?>', '<?php echo htmlspecialchars($contact['email'], ENT_QUOTES); ?>')">
                                                ✏️ Editar
                                            </button>
                                            <form method="POST" style="display: inline;" 
                                                  onsubmit="return confirm('¿Está seguro de que desea eliminar este contacto?')">
                                                <input type="hidden" name="action" value="delete_contact">
                                                <input type="hidden" name="contact_id" value="<?php echo $contact['id']; ?>">
                                                <button type="submit" class="btn-delete">🗑️ Eliminar</button>
                                            </form>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php else: ?>
                            <div class="empty-state">
                                <div class="empty-state-icon">📭</div>
                                <h3>No hay contactos</h3>
                                <p>Agrega tu primer contacto usando el formulario de la derecha, o los contactos se irán agregando automáticamente conforme recibas correos.</p>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="contact-form">
                        <h2 id="formTitle">➕ Agregar Contacto</h2>
                        
                        <form method="POST" id="contactForm">
                            <input type="hidden" name="action" value="add_contact" id="formAction">
                            <input type="hidden" name="contact_id" value="" id="contactId">
                            
                            <div class="form-group">
                                <label for="name">Nombre:</label>
                                <input type="text" name="name" id="name" required 
                                       placeholder="Ej: Juan Pérez">
                            </div>
                            
                            <div class="form-group">
                                <label for="email">Email:</label>
                                <input type="email" name="email" id="email" required 
                                       placeholder="juan@ejemplo.com">
                            </div>
                            
                            <div class="form-group">
                                <button type="submit" class="btn btn-primary" id="submitBtn">
                                    💾 Agregar Contacto
                                </button>
                                <button type="button" class="btn" id="cancelBtn" 
                                        style="display: none; margin-top: 10px; background: #6c757d;" 
                                        onclick="resetForm()">
                                    ↩️ Cancelar
                                </button>
                            </div>
                        </form>
                        
                        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #e9ecef;">
                            <h3 style="margin-bottom: 15px;">💡 Información</h3>
                            <p style="font-size: 0.9em; color: #6c757d; line-height: 1.5;">
                                Los contactos se agregan automáticamente cuando recibes correos de nuevas direcciones. 
                                También puedes agregarlos manualmente aquí.
                            </p>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        function searchContacts() {
            const searchTerm = document.getElementById('searchInput').value.toLowerCase();
            const contacts = document.querySelectorAll('.contact-item');
            
            contacts.forEach(contact => {
                const name = contact.dataset.name;
                const email = contact.dataset.email;
                
                if (name.includes(searchTerm) || email.includes(searchTerm)) {
                    contact.style.display = 'flex';
                } else {
                    contact.style.display = 'none';
                }
            });
        }
        
        function editContact(id, name, email) {
            document.getElementById('formTitle').textContent = '✏️ Editar Contacto';
            document.getElementById('formAction').value = 'update_contact';
            document.getElementById('contactId').value = id;
            document.getElementById('name').value = name;
            document.getElementById('email').value = email;
            document.getElementById('submitBtn').textContent = '💾 Actualizar Contacto';
            document.getElementById('cancelBtn').style.display = 'block';
            
            // Scroll al formulario
            document.getElementById('contactForm').scrollIntoView({ behavior: 'smooth' });
        }
        
        function resetForm() {
            document.getElementById('formTitle').textContent = '➕ Agregar Contacto';
            document.getElementById('formAction').value = 'add_contact';
            document.getElementById('contactId').value = '';
            document.getElementById('name').value = '';
            document.getElementById('email').value = '';
            document.getElementById('submitBtn').textContent = '💾 Agregar Contacto';
            document.getElementById('cancelBtn').style.display = 'none';
        }
        
        // Limpiar formulario después de agregar exitosamente
        <?php if ($success && $_POST['action'] === 'add_contact'): ?>
            resetForm();
        <?php endif; ?>
    </script>
</body>
</html>
