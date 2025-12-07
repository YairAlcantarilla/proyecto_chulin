<?php
header('Content-Type: application/json');
echo json_encode([
    'success' => true,
    'message' => 'API funcionando correctamente',
    'php_version' => phpversion(),
    'server' => $_SERVER['SERVER_SOFTWARE']
]);
?>