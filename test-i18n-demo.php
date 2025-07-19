<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Prueba del Sistema de Internacionalización</title>
    <style>
        body { font-family: Arial, sans-serif; padding: 20px; line-height: 1.6; }
        .test-section { margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; }
        .success { background: #d4edda; border-color: #c3e6cb; }
        .warning { background: #fff3cd; border-color: #ffeaa7; }
        select { padding: 8px; margin: 10px 0; }
        button { padding: 10px 15px; margin: 5px; cursor: pointer; }
    </style>
</head>
<body>
    <?php
    require_once 'config/config.php';
    Config::load();
    $i18n = I18n::getInstance();
    
    // Procesar cambio de idioma si se solicita
    if (isset($_POST['language'])) {
        $i18n->setLanguage($_POST['language']);
        header('Location: test-i18n-demo.php');
        exit;
    }
    ?>

    <h1>🌍 <?php echo __('app.title'); ?> - Sistema de Internacionalización</h1>
    
    <div class="test-section success">
        <h3>Estado del Sistema</h3>
        <p><strong>Idioma actual:</strong> <?php echo $i18n->getCurrentLanguageName(); ?> (<?php echo $i18n->getCurrentLanguage(); ?>)</p>
        <p><strong>Idiomas disponibles:</strong> <?php echo implode(', ', array_values($i18n->getAvailableLanguages())); ?></p>
    </div>

    <div class="test-section">
        <h3>Cambiar Idioma</h3>
        <form method="POST">
            <select name="language" onchange="this.form.submit()">
                <?php 
                $currentLang = $i18n->getCurrentLanguage();
                foreach ($i18n->getAvailableLanguages() as $code => $name): 
                ?>
                    <option value="<?php echo $code; ?>" <?php echo $code === $currentLang ? 'selected' : ''; ?>>
                        <?php echo $name; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <div class="test-section">
        <h3>Pruebas de Traducciones</h3>
        
        <h4>Navegación:</h4>
        <p>
            <button><?php echo __('navigation.inbox'); ?></button>
            <button><?php echo __('navigation.compose'); ?></button>
            <button><?php echo __('navigation.search'); ?></button>
            <button><?php echo __('navigation.folders'); ?></button>
            <button><?php echo __('navigation.contacts'); ?></button>
            <button><?php echo __('navigation.profile'); ?></button>
        </p>

        <h4>Acciones Comunes:</h4>
        <p>
            <button><?php echo __('common.save'); ?></button>
            <button><?php echo __('common.cancel'); ?></button>
            <button><?php echo __('common.edit'); ?></button>
            <button><?php echo __('common.delete'); ?></button>
            <button><?php echo __('common.search'); ?></button>
        </p>

        <h4>Formularios:</h4>
        <p>
            <strong><?php echo __('login.email_label'); ?></strong> ejemplo@test.com<br>
            <strong><?php echo __('login.password_label'); ?></strong> ********<br>
            <strong><?php echo __('login.server_label'); ?></strong> localhost<br>
        </p>

        <h4>Mensajes:</h4>
        <p><?php echo __('mailbox.messages_selected', null, ['count' => 3]); ?></p>
        <p><?php echo __('compose.send_success'); ?></p>
        <p><?php echo __('profile.preferences_saved'); ?></p>

        <h4>Estados:</h4>
        <p>
            <span style="color: green;">✅ <?php echo __('common.enabled'); ?></span> |
            <span style="color: red;">❌ <?php echo __('common.disabled'); ?></span>
        </p>

        <h4>Búsqueda:</h4>
        <p>
            <button><?php echo __('search.search_button'); ?></button>
            <button><?php echo __('search.clear_button'); ?></button>
            <button><?php echo __('search.advanced_search'); ?></button>
        </p>
        <p>
            <strong><?php echo __('search.subject_label'); ?></strong> Test<br>
            <strong><?php echo __('search.from_label'); ?></strong> user@example.com<br>
            <strong><?php echo __('search.read_status_label'); ?></strong> <?php echo __('search.read_status_unread'); ?><br>
        </p>
    </div>

    <div class="test-section warning">
        <h3>Instrucciones de Prueba</h3>
        <ol>
            <li>Cambia el idioma usando el selector de arriba</li>
            <li>Verifica que todos los textos cambian correctamente</li>
            <li>Prueba con los tres idiomas disponibles: Español, English, Deutsch</li>
            <li>Ve a la página de login y cambia el idioma allí también</li>
            <li>Inicia sesión y cambia el idioma desde el perfil de usuario</li>
            <li>Verifica que las preferencias se guardan correctamente</li>
        </ol>
    </div>

    <div class="test-section">
        <h3>Enlaces de Prueba</h3>
        <p>
            <a href="index.php">🔐 <?php echo __('login.title'); ?></a> |
            <a href="mailbox.php">📧 <?php echo __('mailbox.title'); ?></a> |
            <a href="search.php">🔍 <?php echo __('search.title'); ?></a> |
            <a href="profile.php">👤 <?php echo __('profile.title'); ?></a>
        </p>
    </div>

    <script>
    // Mostrar información de estado cada 5 segundos
    setInterval(function() {
        console.log('🌍 Idioma activo:', '<?php echo $i18n->getCurrentLanguage(); ?>');
    }, 5000);
    </script>

</body>
</html>
