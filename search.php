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
$searchResults = null;
$searchPerformed = false;

try {
    $imapClient = new ImapClient($_SESSION['email'], $_SESSION['password'], $_SESSION['current_server'] ?? null);
    $imapClient->connect();
    
    // Obtener carpetas para el selector
    $folders = $imapClient->getFolders();
    
    // Obtener sugerencias de búsqueda
    $currentFolder = $_GET['folder'] ?? $_POST['folder'] ?? 'INBOX';
    $suggestions = $imapClient->getSearchSuggestions($currentFolder);
    
    // Procesar búsqueda
    if ($_POST && isset($_POST['action']) && $_POST['action'] === 'search') {
        $searchPerformed = true;
        $page = intval($_GET['page'] ?? 1);
        
        $criteria = [];
        
        // Búsqueda simple o avanzada
        if (!empty($_POST['simple_search'])) {
            $criteria['text'] = trim($_POST['simple_search']);
        } else {
            // Criterios avanzados
            if (!empty($_POST['text'])) $criteria['text'] = trim($_POST['text']);
            if (!empty($_POST['subject'])) $criteria['subject'] = trim($_POST['subject']);
            if (!empty($_POST['from'])) $criteria['from'] = trim($_POST['from']);
            if (!empty($_POST['to'])) $criteria['to'] = trim($_POST['to']);
            if (!empty($_POST['body'])) $criteria['body'] = trim($_POST['body']);
            if (!empty($_POST['date_from'])) $criteria['date_from'] = $_POST['date_from'];
            if (!empty($_POST['date_to'])) $criteria['date_to'] = $_POST['date_to'];
            if (!empty($_POST['read_status']) && $_POST['read_status'] !== 'all') {
                $criteria['read_status'] = $_POST['read_status'];
            }
            if (!empty($_POST['has_attachments'])) $criteria['has_attachments'] = true;
            if (!empty($_POST['size_min'])) $criteria['size_min'] = intval($_POST['size_min']);
            if (!empty($_POST['size_max'])) $criteria['size_max'] = intval($_POST['size_max']);
        }
        
        $searchFolder = $_POST['folder'] ?? 'INBOX';
        
        try {
            $searchResults = $imapClient->searchMessages($searchFolder, $criteria, $page, 20);
        } catch (Exception $e) {
            $error = 'Error en la búsqueda: ' . $e->getMessage();
        }
    }
    
} catch (Exception $e) {
    $error = 'Error al conectar con el servidor: ' . $e->getMessage();
    $folders = [];
    $suggestions = ['subjects' => [], 'senders' => [], 'recipients' => []];
}
?>

<!DOCTYPE html>
<html lang="<?php echo $i18n->getCurrentLanguage(); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo Config::get('APP_NAME', 'IMAP Client'); ?> - <?php echo __('search.title'); ?></title>
    <link rel="stylesheet" href="assets/style.css">
    
    <!-- Favicon -->
    <link rel="icon" type="image/svg+xml" href="assets/favicon.svg">
    <link rel="icon" type="image/png" href="assets/favicon.png">
    <link rel="apple-touch-icon" href="assets/favicon.png">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#764ba2">
    
    <style>
        .search-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .search-tabs {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        
        .search-tab {
            padding: 10px 20px;
            border: 1px solid #ddd;
            background: white;
            cursor: pointer;
            border-radius: 5px 5px 0 0;
            transition: background-color 0.3s;
        }
        
        .search-tab.active {
            background: #007bff;
            color: white;
            border-color: #007bff;
        }
        
        .search-content {
            display: none;
        }
        
        .search-content.active {
            display: block;
        }
        
        .form-row {
            display: flex;
            gap: 15px;
            margin-bottom: 15px;
            flex-wrap: wrap;
        }
        
        .form-group {
            flex: 1;
            min-width: 200px;
        }
        
        .form-group.half {
            flex: 0 0 calc(50% - 7.5px);
        }
        
        .suggestions {
            background: #fff;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .suggestion-group {
            margin-bottom: 15px;
        }
        
        .suggestion-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 5px;
            margin-top: 5px;
        }
        
        .suggestion-tag {
            background: #e9ecef;
            padding: 3px 8px;
            border-radius: 12px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        
        .suggestion-tag:hover {
            background: #007bff;
            color: white;
        }
        
        .search-results {
            margin-top: 20px;
        }
        
        .search-criteria {
            background: #d1ecf1;
            border: 1px solid #bee5eb;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            font-size: 0.9rem;
        }
        
        .tips-box {
            background: #fff3cd;
            border: 1px solid #ffeaa7;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
        }
        
        .tips-box ul {
            margin: 10px 0;
            padding-left: 20px;
        }
        
        .tips-box li {
            margin-bottom: 5px;
        }
        
        @media (max-width: 768px) {
            .form-row {
                flex-direction: column;
            }
            
            .form-group.half {
                flex: 1;
            }
            
            .search-tabs {
                flex-direction: column;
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
                <a href="folders.php" class="btn">📁 <?php echo __('folders.title'); ?></a>
                
                <h3><?php echo __('navigation.folders'); ?></h3>
                <ul class="folder-list">
                    <?php foreach ($folders as $folder): ?>
                        <li>
                            <a href="?folder=<?php echo urlencode($folder); ?>">
                                📁 <?php echo htmlspecialchars($folder); ?>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </aside>

            <main class="content">
                <h2>🔍 <?php echo __('search.title'); ?></h2>

                <?php if ($error): ?>
                    <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
                <?php endif; ?>

                <!-- Formulario de búsqueda -->
                <div class="search-form">
                    <div class="search-tabs">
                        <div class="search-tab active" onclick="showSearchTab('simple')">
                            <?php echo __('search.simple_search'); ?>
                        </div>
                        <div class="search-tab" onclick="showSearchTab('advanced')">
                            <?php echo __('search.advanced_search'); ?>
                        </div>
                    </div>

                    <form method="POST" id="search-form">
                        <input type="hidden" name="action" value="search">
                        
                        <!-- Búsqueda simple -->
                        <div id="simple-search" class="search-content active">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="simple_search"><?php echo __('search.text_label'); ?></label>
                                    <input type="text" id="simple_search" name="simple_search" 
                                           placeholder="<?php echo __('search.search_placeholder'); ?>"
                                           value="<?php echo htmlspecialchars($_POST['simple_search'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="folder"><?php echo __('search.folder_label'); ?></label>
                                    <select id="folder" name="folder">
                                        <?php foreach ($folders as $folder): ?>
                                            <option value="<?php echo htmlspecialchars($folder); ?>" 
                                                    <?php echo ($currentFolder === $folder) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($folder); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <!-- Búsqueda avanzada -->
                        <div id="advanced-search" class="search-content">
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="text"><?php echo __('search.text_label'); ?></label>
                                    <input type="text" id="text" name="text" 
                                           value="<?php echo htmlspecialchars($_POST['text'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="subject"><?php echo __('search.subject_label'); ?></label>
                                    <input type="text" id="subject" name="subject" 
                                           value="<?php echo htmlspecialchars($_POST['subject'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="from"><?php echo __('search.from_label'); ?></label>
                                    <input type="text" id="from" name="from" 
                                           value="<?php echo htmlspecialchars($_POST['from'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="to"><?php echo __('search.to_label'); ?></label>
                                    <input type="text" id="to" name="to" 
                                           value="<?php echo htmlspecialchars($_POST['to'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label for="body"><?php echo __('search.body_label'); ?></label>
                                    <input type="text" id="body" name="body" 
                                           value="<?php echo htmlspecialchars($_POST['body'] ?? ''); ?>">
                                </div>
                                <div class="form-group">
                                    <label for="read_status"><?php echo __('search.read_status_label'); ?></label>
                                    <select id="read_status" name="read_status">
                                        <option value="all"><?php echo __('search.read_status_all'); ?></option>
                                        <option value="read" <?php echo ($_POST['read_status'] ?? '') === 'read' ? 'selected' : ''; ?>>
                                            <?php echo __('search.read_status_read'); ?>
                                        </option>
                                        <option value="unread" <?php echo ($_POST['read_status'] ?? '') === 'unread' ? 'selected' : ''; ?>>
                                            <?php echo __('search.read_status_unread'); ?>
                                        </option>
                                    </select>
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label for="date_from"><?php echo __('search.date_from_label'); ?></label>
                                    <input type="date" id="date_from" name="date_from" 
                                           value="<?php echo htmlspecialchars($_POST['date_from'] ?? ''); ?>">
                                </div>
                                <div class="form-group half">
                                    <label for="date_to"><?php echo __('search.date_to_label'); ?></label>
                                    <input type="date" id="date_to" name="date_to" 
                                           value="<?php echo htmlspecialchars($_POST['date_to'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group half">
                                    <label for="size_min"><?php echo __('search.size_min_label'); ?></label>
                                    <input type="number" id="size_min" name="size_min" min="0"
                                           value="<?php echo htmlspecialchars($_POST['size_min'] ?? ''); ?>">
                                </div>
                                <div class="form-group half">
                                    <label for="size_max"><?php echo __('search.size_max_label'); ?></label>
                                    <input type="number" id="size_max" name="size_max" min="0"
                                           value="<?php echo htmlspecialchars($_POST['size_max'] ?? ''); ?>">
                                </div>
                            </div>
                            
                            <div class="form-row">
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" name="has_attachments" value="1" 
                                               <?php echo !empty($_POST['has_attachments']) ? 'checked' : ''; ?>>
                                        <?php echo __('search.has_attachments_label'); ?>
                                    </label>
                                </div>
                                <div class="form-group">
                                    <label for="folder_adv"><?php echo __('search.folder_label'); ?></label>
                                    <select id="folder_adv" name="folder">
                                        <?php foreach ($folders as $folder): ?>
                                            <option value="<?php echo htmlspecialchars($folder); ?>" 
                                                    <?php echo ($currentFolder === $folder) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($folder); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>

                        <div class="form-row">
                            <button type="submit" class="btn btn-primary">🔍 <?php echo __('search.search_button'); ?></button>
                            <button type="button" class="btn btn-secondary" onclick="clearSearch()">
                                🗑️ <?php echo __('search.clear_button'); ?>
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Sugerencias de búsqueda -->
                <?php if (!empty($suggestions['subjects']) || !empty($suggestions['senders']) || !empty($suggestions['recipients'])): ?>
                <div class="suggestions">
                    <h3><?php echo __('search.suggestions_title'); ?></h3>
                    
                    <?php if (!empty($suggestions['subjects'])): ?>
                    <div class="suggestion-group">
                        <strong><?php echo __('search.popular_subjects'); ?></strong>
                        <div class="suggestion-tags">
                            <?php foreach (array_slice($suggestions['subjects'], 0, 8) as $subject): ?>
                                <span class="suggestion-tag" onclick="fillSearch('subject', '<?php echo htmlspecialchars($subject); ?>')">
                                    <?php echo htmlspecialchars($subject); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($suggestions['senders'])): ?>
                    <div class="suggestion-group">
                        <strong><?php echo __('search.popular_senders'); ?></strong>
                        <div class="suggestion-tags">
                            <?php foreach (array_slice($suggestions['senders'], 0, 6) as $sender): ?>
                                <span class="suggestion-tag" onclick="fillSearch('from', '<?php echo htmlspecialchars($sender); ?>')">
                                    <?php echo htmlspecialchars($sender); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($suggestions['recipients'])): ?>
                    <div class="suggestion-group">
                        <strong><?php echo __('search.popular_recipients'); ?></strong>
                        <div class="suggestion-tags">
                            <?php foreach (array_slice($suggestions['recipients'], 0, 6) as $recipient): ?>
                                <span class="suggestion-tag" onclick="fillSearch('to', '<?php echo htmlspecialchars($recipient); ?>')">
                                    <?php echo htmlspecialchars($recipient); ?>
                                </span>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Resultados de búsqueda -->
                <?php if ($searchPerformed): ?>
                <div class="search-results">
                    <h3><?php echo __('search.results_title'); ?></h3>
                    
                    <?php if ($searchResults && !empty($searchResults['messages'])): ?>
                        <div class="search-criteria">
                            <strong><?php echo __('search.search_criteria'); ?></strong> 
                            <code><?php echo htmlspecialchars($searchResults['searchCriteria']); ?></code>
                        </div>
                        
                        <p><strong><?php echo __('search.results_count', null, ['total' => $searchResults['total']]); ?></strong></p>
                        
                        <!-- Lista de mensajes encontrados -->
                        <div class="messages-table">
                            <table>
                                <thead>
                                    <tr>
                                        <th><?php echo __('mailbox.from'); ?></th>
                                        <th><?php echo __('mailbox.subject'); ?></th>
                                        <th><?php echo __('mailbox.date'); ?></th>
                                        <th><?php echo __('mailbox.size'); ?></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($searchResults['messages'] as $message): ?>
                                        <tr class="message-row <?php echo $message['is_unread'] ? 'unread' : 'read'; ?>">
                                            <td>
                                                <a href="message.php?id=<?php echo $message['id']; ?>&folder=<?php echo urlencode($currentFolder); ?>">
                                                    <?php echo htmlspecialchars($message['from']); ?>
                                                </a>
                                            </td>
                                            <td>
                                                <a href="message.php?id=<?php echo $message['id']; ?>&folder=<?php echo urlencode($currentFolder); ?>">
                                                    <?php if ($message['has_attachments']): ?>📎 <?php endif; ?>
                                                    <?php echo htmlspecialchars($message['subject']); ?>
                                                </a>
                                            </td>
                                            <td><?php echo htmlspecialchars($message['date']); ?></td>
                                            <td><?php echo htmlspecialchars($message['size']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <!-- Paginación -->
                        <?php if ($searchResults['totalPages'] > 1): ?>
                            <div class="pagination">
                                <?php for ($i = 1; $i <= $searchResults['totalPages']; $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&folder=<?php echo urlencode($currentFolder); ?>" 
                                       class="page-link <?php echo $i === $searchResults['currentPage'] ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                            </div>
                        <?php endif; ?>
                        
                    <?php else: ?>
                        <div class="alert alert-info">
                            <?php echo __('search.no_results'); ?>
                        </div>
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Consejos de búsqueda -->
                <div class="tips-box">
                    <h4><?php echo __('search.search_tips_title'); ?></h4>
                    <ul>
                        <?php 
                        // Obtener el array de tips directamente desde las traducciones
                        $searchTips = $i18n->getTranslationArray('search.search_tips');
                        if (is_array($searchTips)) {
                            foreach ($searchTips as $tip) {
                                echo '<li>' . htmlspecialchars($tip) . '</li>';
                            }
                        } else {
                            // Fallback si no se puede obtener el array
                            $fallbackTips = [
                                'Use comillas para buscar frases exactas: "reunión importante"',
                                'Combine múltiples criterios para refinar su búsqueda',
                                'Las fechas deben estar en formato YYYY-MM-DD',
                                'La búsqueda no distingue entre mayúsculas y minúsculas',
                                'Deje campos vacíos si no desea filtrar por ese criterio'
                            ];
                            foreach ($fallbackTips as $tip) {
                                echo '<li>' . htmlspecialchars($tip) . '</li>';
                            }
                        }
                        ?>
                    </ul>
                </div>
            </main>
        </div>
    </div>

    <script>
        function showSearchTab(tab) {
            // Ocultar todos los contenidos
            document.querySelectorAll('.search-content').forEach(content => {
                content.classList.remove('active');
            });
            
            // Desactivar todas las pestañas
            document.querySelectorAll('.search-tab').forEach(tabElement => {
                tabElement.classList.remove('active');
            });
            
            // Mostrar el contenido seleccionado
            document.getElementById(tab + '-search').classList.add('active');
            
            // Activar la pestaña seleccionada
            event.target.classList.add('active');
        }
        
        function fillSearch(field, value) {
            // Cambiar a búsqueda avanzada si es necesario
            if (field !== 'simple_search') {
                showSearchTab('advanced');
                document.querySelectorAll('.search-tab')[1].classList.add('active');
                document.querySelectorAll('.search-tab')[0].classList.remove('active');
            }
            
            // Llenar el campo
            const fieldElement = document.getElementById(field);
            if (fieldElement) {
                fieldElement.value = value;
                fieldElement.focus();
            }
        }
        
        function clearSearch() {
            // Limpiar todos los campos del formulario
            document.getElementById('search-form').reset();
            
            // Volver a la búsqueda simple
            showSearchTab('simple');
            document.querySelectorAll('.search-tab')[0].classList.add('active');
            document.querySelectorAll('.search-tab')[1].classList.remove('active');
        }
        
        // Mantener la pestaña activa después de enviar el formulario
        <?php if ($searchPerformed && !empty($_POST) && empty($_POST['simple_search'])): ?>
        document.addEventListener('DOMContentLoaded', function() {
            showSearchTab('advanced');
            document.querySelectorAll('.search-tab')[1].classList.add('active');
            document.querySelectorAll('.search-tab')[0].classList.remove('active');
        });
        <?php endif; ?>
    </script>
</body>
</html>
