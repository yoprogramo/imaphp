<?php
require_once 'config/config.php';
require_once 'classes/I18n.php';

echo "🧪 Testing array translation functionality...\n\n";

$i18n = I18n::getInstance();

$languages = ['es', 'en', 'de'];

foreach ($languages as $lang) {
    $i18n->setLanguage($lang);
    echo "--- Language: $lang ---\n";
    
    // Test the new getTranslationArray method
    $tips = $i18n->getTranslationArray('search.search_tips');
    
    if (is_array($tips)) {
        echo "✅ search_tips is an array with " . count($tips) . " items:\n";
        foreach ($tips as $index => $tip) {
            echo "   " . ($index + 1) . ". " . $tip . "\n";
        }
    } else {
        echo "❌ search_tips is not an array\n";
    }
    
    echo "\n";
}

echo "✅ Array translation test completed!\n";
?>
