<?php
require_once 'config.php';

$db = new Database();
$pdo = $db->getConnection();

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

switch ($action) {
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
                // Verificar que el usuario existe
                $stmt = $pdo->prepare("SELECT id FROM users WHERE id = ?");
                $stmt->execute([$userId]);
                if (!$stmt->fetch()) {
                    sendResponse(false, null, 'Usuario no encontrado con ID: ' . $userId);
                }

                // Verificar que el email no esté en uso por otro usuario
                $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
                $stmt->execute([$email, $userId]);
                if ($stmt->fetch()) {
                    sendResponse(false, null, 'El email ya está en uso por otro usuario');
                }

                // Actualizar usuario
                if ($password && !empty($password)) {
                    // Actualizar con contraseña
                    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, password = ?, phone = ?, address = ?, city = ?, zip = ?, country = ? WHERE id = ?");
                    $result = $stmt->execute([$name, $email, $hashedPassword, $phone, $address, $city, $zip, $country, $userId]);
                } else {
                    // Actualizar sin contraseña
                    $stmt = $pdo->prepare("UPDATE users SET name = ?, email = ?, phone = ?, address = ?, city = ?, zip = ?, country = ? WHERE id = ?");
                    $result = $stmt->execute([$name, $email, $phone, $address, $city, $zip, $country, $userId]);
                }

                if (!$result) {
                    sendResponse(false, null, 'No se pudo actualizar el usuario');
                }

                // Obtener datos actualizados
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

    default:
        sendResponse(false, null, 'Acción no válida: ' . $action);
        break;
}
?>
```

Ahora prueba:

1. **Abre tu navegador en:** `http://localhost/vinilo/index.html`
2. **Inicia sesión** con uno de tus usuarios (por ejemplo: `alejandroarjona771@gmail.com`)
3. **Abre la consola** del navegador (F12)
4. **Haz clic en tu nombre** → "Editar Cuenta Rápida"
5. **Cambia tu nombre** a algo diferente (por ejemplo: "Jorge Arjona Actualizado")
6. **Cambia tu contraseña** (por ejemplo: "123456")
7. **Haz clic en "Guardar Cambios"**

Ahora en la consola deberías ver:
```
📤 Enviando al servidor: {user_id: 3, name: "Jorge Arjona Actualizado", email: "alejandroarjona771@gmail.com", password: "123456"}
📥 Status de respuesta: 200
📄 Respuesta raw: {"success":true,"message":"Usuario actualizado correctamente (contraseña cambiada)","data":{...}}
📦 Datos parseados: {success: true, ...}