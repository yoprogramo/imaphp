<?php
require_once 'config/config.php';

// Solo procesar si es una petición AJAX
if (!isset($_SERVER['HTTP_X_REQUESTED_WITH']) || $_SERVER['HTTP_X_REQUESTED_WITH'] !== 'XMLHttpRequest') {
    http_response_code(400);
    die('Acceso no autorizado');
}

header('Content-Type: application/json');

$action = $_GET['action'] ?? '';
$response = ['success' => false, 'message' => '', 'data' => null];

try {
    switch ($action) {
        case 'get_servers':
            $response['success'] = true;
            $response['data'] = Config::getServers();
            break;
            
        case 'get_server':
            $serverId = $_GET['server_id'] ?? '';
            if (empty($serverId)) {
                throw new Exception('ID de servidor requerido');
            }
            
            $servers = Config::getServers();
            if (!isset($servers[$serverId])) {
                throw new Exception('Servidor no encontrado');
            }
            
            $response['success'] = true;
            $response['data'] = $servers[$serverId];
            break;
            
        case 'save_server':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            if (!$input) {
                throw new Exception('Datos inválidos');
            }
            
            $serverId = $input['server_id'] ?? '';
            $isNew = $input['is_new'] ?? false;
            
            // Validar datos requeridos
            $requiredFields = ['name', 'imap_server', 'imap_port', 'smtp_server', 'smtp_port'];
            foreach ($requiredFields as $field) {
                if (empty($input[$field])) {
                    throw new Exception("Campo requerido: $field");
                }
            }
            
            // Si es nuevo, generar ID único
            if ($isNew || empty($serverId)) {
                $serverId = $input['domain'] ?? strtolower(preg_replace('/[^a-zA-Z0-9]/', '_', $input['name']));
                $serverId = preg_replace('/[^a-zA-Z0-9_]/', '', $serverId);
                
                // Asegurar que el ID sea único
                $servers = Config::getServers();
                $originalId = $serverId;
                $counter = 1;
                while (isset($servers[$serverId])) {
                    $serverId = $originalId . '_' . $counter;
                    $counter++;
                }
            }
            
            // Validar que no se edite el servidor default
            if ($serverId === 'default' && !$isNew) {
                throw new Exception('No se puede editar el servidor por defecto');
            }
            
            // Preparar configuración del servidor
            $serverConfig = [
                'name' => trim($input['name']),
                'description' => trim($input['description'] ?? ''),
                'imap' => [
                    'server' => trim($input['imap_server']),
                    'port' => (int)$input['imap_port'],
                    'ssl' => $input['imap_ssl'] === 'true' || $input['imap_ssl'] === true
                ],
                'smtp' => [
                    'server' => trim($input['smtp_server']),
                    'port' => (int)$input['smtp_port'],
                    'secure' => trim($input['smtp_secure'])
                ]
            ];
            
            // Cargar configuración actual
            $configFile = __DIR__ . '/config/servers.json';
            $config = json_decode(file_get_contents($configFile), true);
            
            // Añadir/actualizar servidor
            $config['servers'][$serverId] = $serverConfig;
            
            // Guardar configuración
            if (file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $response['success'] = true;
                $response['message'] = $isNew ? 'Servidor añadido correctamente' : 'Servidor actualizado correctamente';
                $response['data'] = ['server_id' => $serverId, 'config' => $serverConfig];
            } else {
                throw new Exception('Error al guardar la configuración');
            }
            break;
            
        case 'delete_server':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Método no permitido');
            }
            
            $input = json_decode(file_get_contents('php://input'), true);
            $serverId = $input['server_id'] ?? '';
            
            if (empty($serverId)) {
                throw new Exception('ID de servidor requerido');
            }
            
            if ($serverId === 'default') {
                throw new Exception('No se puede eliminar el servidor por defecto');
            }
            
            // Cargar configuración actual
            $configFile = __DIR__ . '/config/servers.json';
            $config = json_decode(file_get_contents($configFile), true);
            
            if (!isset($config['servers'][$serverId])) {
                throw new Exception('Servidor no encontrado');
            }
            
            // Eliminar servidor
            unset($config['servers'][$serverId]);
            
            // Si era el servidor por defecto, cambiar al 'default'
            if ($config['default_server'] === $serverId) {
                $config['default_server'] = 'default';
            }
            
            // Guardar configuración
            if (file_put_contents($configFile, json_encode($config, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))) {
                $response['success'] = true;
                $response['message'] = 'Servidor eliminado correctamente';
            } else {
                throw new Exception('Error al guardar la configuración');
            }
            break;
            
        default:
            throw new Exception('Acción no válida');
    }
    
} catch (Exception $e) {
    $response['message'] = $e->getMessage();
}

echo json_encode($response);
?>
