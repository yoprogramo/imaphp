<?php
// Script para verificar configuración de subida de archivos
echo "Configuración de PHP para subida de archivos:\n";
echo "upload_max_filesize: " . ini_get('upload_max_filesize') . "\n";
echo "post_max_size: " . ini_get('post_max_size') . "\n";
echo "max_file_uploads: " . ini_get('max_file_uploads') . "\n";
echo "memory_limit: " . ini_get('memory_limit') . "\n";
echo "max_execution_time: " . ini_get('max_execution_time') . "\n";
echo "max_input_time: " . ini_get('max_input_time') . "\n";

// Convertir a bytes para comparación
function convertToBytes($value) {
    $value = trim($value);
    $last = strtolower($value[strlen($value)-1]);
    $value = (int) $value;
    switch($last) {
        case 'g': $value *= 1024;
        case 'm': $value *= 1024;
        case 'k': $value *= 1024;
    }
    return $value;
}

$upload_max = convertToBytes(ini_get('upload_max_filesize'));
$post_max = convertToBytes(ini_get('post_max_size'));

echo "\nEn bytes:\n";
echo "upload_max_filesize: " . $upload_max . " bytes\n";
echo "post_max_size: " . $post_max . " bytes\n";

if ($upload_max > 10 * 1024 * 1024) {
    echo "✓ Configuración adecuada para archivos de 10MB\n";
} else {
    echo "⚠️ Configuración puede ser limitada para archivos grandes\n";
}
?>
