<?php
require_once 'config.php';

$db = new Database();
$pdo = $db->getConnection();

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($action) {
    case 'list':
        // ✅ LISTAR TODOS LOS USUARIOS
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, is_admin, created_at FROM users ORDER BY created_at DESC");
            $stmt->execute();
            $users = $stmt->fetchAll();
            
            sendResponse(true, $users, 'Usuarios obtenidos correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
    
    case 'get':
        // OBTENER DATOS DE UN USUARIO
        $userId = $_GET['user_id'] ?? null;
        
        if (!$userId) {
            sendResponse(false, null, 'Falta el ID del usuario');
        }
        
        try {
            $stmt = $pdo->prepare("SELECT id, name, email, phone, address, city, zip, country, is_admin, created_at FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendResponse(false, null, 'Usuario no encontrado');
            }
            
            sendResponse(true, $user, 'Usuario obtenido correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
        
    case 'update':
        if ($method === 'PUT') {
            $userId = $input['user_id'] ?? null;
            $name = sanitizeInput($input['name'] ?? '');
            $email = sanitizeInput($input['email'] ?? '');
            $password = $input['password'] ?? null;
            $phone = sanitizeInput($input['phone'] ?? '');
            $address = sanitizeInput($input['address'] ?? '');
            $city = sanitizeInput($input['city'] ?? '');
            $zip = sanitizeInput($input['zip'] ?? '');
            $country = sanitizeInput($input['country'] ?? '');
            
            if (!$userId || !$name || !$email) {
                sendResponse(false, null, 'Faltan datos obligatorios (user_id, name, email)');
            }

            try {
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                if (!$stmt->fetch()) {
                    sendResponse(false, null, 'Usuario no encontrado con ID: ' . $userId);
                }

                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $userId]);
                if ($stmt->fetch()) {
                    sendResponse(false, null, 'El email ya está en uso por otro usuario');
                }

                if ($password && !empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, phone = ?, address = ?, city = ?, zip = ?, country = ? WHERE id = ?");
                    $result = $stmt->execute([$name, $email, $hashedPassword, $phone, $address, $city, $zip, $country, $userId]);
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, city = ?, zip = ?, country = ? WHERE id = ?");
                    $result = $stmt->execute([$name, $email, $phone, $address, $city, $zip, $country, $userId]);
                }

                if (!$result) {
                    sendResponse(false, null, 'No se pudo actualizar el usuario');
                }

                $stmt = $pdo->prepare("SELECT id, name, email, is_admin, phone, address, city, zip, country, created_at FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();

                sendResponse(true, $user, 'Usuario actualizado correctamente' . ($password ? ' (contraseña cambiada)' : ''));

            } catch (PDOException $e) {
                sendResponse(false, null, 'Error BD: ' . $e->getMessage());
            }
        } else {
            sendResponse(false, null, 'Método no permitido. Use PUT, recibido: ' . $method);
        }
        break;
    
    case 'toggle_admin':
        // ✅ CAMBIAR STATUS DE ADMINISTRADOR
        if ($method !== 'PUT') {
            sendResponse(false, null, 'Método no permitido. Use PUT');
        }
        
        $userId = $input['user_id'] ?? null;
        $isAdmin = isset($input['is_admin']) ? (int)$input['is_admin'] : null;
        
        if (!$userId || $isAdmin === null) {
            sendResponse(false, null, 'Faltan datos: user_id e is_admin son obligatorios');
        }
        
        try {
            // Verificar que el usuario existe
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendResponse(false, null, 'Usuario no encontrado');
            }
            
            // Actualizar status de admin
            $stmt = $pdo->prepare("UPDATE users SET is_admin = ? WHERE id = ?");
            $stmt->execute([$isAdmin, $userId]);
            
            $message = $isAdmin ? 'Usuario promovido a administrador' : 'Privilegios de administrador removidos';
            
            sendResponse(true, ['user_id' => $userId, 'is_admin' => $isAdmin], $message);
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
    
    case 'delete':
        // ✅ ELIMINAR USUARIO
        if ($method !== 'DELETE') {
            sendResponse(false, null, 'Método no permitido. Use DELETE');
        }
        
        $userId = $input['id'] ?? null;
        
        if (!$userId) {
            sendResponse(false, null, 'Falta el ID del usuario');
        }
        
        try {
            // Verificar que el usuario existe
            $stmt = $pdo->prepare("SELECT id, name FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            $user = $stmt->fetch();
            
            if (!$user) {
                sendResponse(false, null, 'Usuario no encontrado');
            }
            
            // Eliminar usuario (las foreign keys con ON DELETE CASCADE eliminarán pedidos y métodos de pago automáticamente)
            $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmt->execute([$userId]);
            
            sendResponse(true, ['id' => $userId], 'Usuario eliminado correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;

    default:
        sendResponse(false, null, 'Acción no válida: ' . $action);
        break;
}
?>