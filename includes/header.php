<?php 
/**
 * Header común para páginas internas de la aplicación
 * Incluye navegación y selector de idioma
 */

if (!isset($i18n)) {
    $i18n = I18n::getInstance();
}

$currentLang = $i18n->getCurrentLanguage();
$availableLanguages = $i18n->getAvailableLanguages();
?>

<header class="header">
    <div class="container">
        <div class="header-content">
            <div class="logo">
                <img src="assets/favicon.svg" alt="Logo" class="logo-icon">
                <div class="logo-text">
                    <span class="logo-main"><?php echo htmlspecialchars(__('app.name')); ?></span>
                    <span class="logo-sub"><?php echo htmlspecialchars(__('app.title')); ?></span>
                </div>
            </div>
            
            <div class="header-actions">
                <!-- Selector de idioma -->
                <div class="language-selector-header">
                    <select id="language-select-header" onchange="changeLanguage(this.value)">
                        <?php foreach ($availableLanguages as $code => $name): ?>
                            <option value="<?php echo $code; ?>" <?php echo $code === $currentLang ? 'selected' : ''; ?>>
                                <?php echo $name; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['email']); ?></span>
                    <a href="profile.php" class="profile-btn" title="<?php echo htmlspecialchars(__('navigation.profile')); ?>">👤</a>
                    <a href="contacts.php" class="profile-btn" title="<?php echo htmlspecialchars(__('navigation.contacts')); ?>">📇</a>
                    <a href="logout.php" class="logout-btn"><?php echo __('navigation.logout'); ?></a>
                </div>
            </div>
        </div>
    </div>
</header>

<script>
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
