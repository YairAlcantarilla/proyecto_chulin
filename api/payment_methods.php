<?php
require_once 'config.php';

$db = new Database();
$pdo = $db->getConnection();

$action = $_GET['action'] ?? 'list';
$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true);

// Obtener user_id del header
$userId = $_SERVER['HTTP_USER_ID'] ?? null;

if (!$userId) {
    sendResponse(false, null, 'Usuario no autenticado');
}

switch ($action) {
    case 'list':
        // LISTAR métodos de pago del usuario
        try {
            $stmt = $pdo->prepare("
                SELECT id, card_last4, card_brand, card_holder_name, 
                       expiry_month, expiry_year, is_default, created_at 
                FROM payment_methods 
                WHERE user_id = ? 
                ORDER BY is_default DESC, created_at DESC
            ");
            $stmt->execute([$userId]);
            $methods = $stmt->fetchAll();
            
            sendResponse(true, $methods, 'Métodos de pago obtenidos correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
        
    case 'add':
        // AGREGAR nuevo método de pago
        if ($method !== 'POST') {
            sendResponse(false, null, 'Método no permitido. Use POST');
        }
        
        $cardLast4 = sanitizeInput($input['card_last4'] ?? '');
        $cardBrand = sanitizeInput($input['card_brand'] ?? 'Unknown');
        $cardHolderName = sanitizeInput($input['card_holder_name'] ?? '');
        $expiryMonth = sanitizeInput($input['expiry_month'] ?? '');
        $expiryYear = sanitizeInput($input['expiry_year'] ?? '');
        
        if (!$cardLast4 || !$cardHolderName || !$expiryMonth || !$expiryYear) {
            sendResponse(false, null, 'Faltan datos obligatorios');
        }
        
        // Validaciones
        if (strlen($cardLast4) !== 4 || !ctype_digit($cardLast4)) {
            sendResponse(false, null, 'Los últimos 4 dígitos deben ser numéricos');
        }
        
        if (!ctype_digit($expiryMonth) || $expiryMonth < 1 || $expiryMonth > 12) {
            sendResponse(false, null, 'Mes de expiración inválido');
        }
        
        if (strlen($expiryYear) !== 4 || !ctype_digit($expiryYear)) {
            sendResponse(false, null, 'Año de expiración inválido (formato: YYYY)');
        }
        
        try {
            // Verificar si ya existe esta tarjeta
            $stmt = $pdo->prepare("
                SELECT id FROM payment_methods 
                WHERE user_id = ? AND card_last4 = ?
            ");
            $stmt->execute([$userId, $cardLast4]);
            
            if ($stmt->fetch()) {
                sendResponse(false, null, 'Ya tienes registrada una tarjeta con estos últimos 4 dígitos');
            }
            
            // Si es la primera tarjeta, marcarla como predeterminada
            $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM payment_methods WHERE user_id = ?");
            $stmt->execute([$userId]);
            $isFirst = $stmt->fetch()['count'] == 0;
            
            // Insertar nueva tarjeta
            $stmt = $pdo->prepare("
                INSERT INTO payment_methods 
                (user_id, card_last4, card_brand, card_holder_name, expiry_month, expiry_year, is_default) 
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                $userId, 
                $cardLast4, 
                $cardBrand,
                $cardHolderName, 
                $expiryMonth, 
                $expiryYear,
                $isFirst ? 1 : 0
            ]);
            
            $newId = $pdo->lastInsertId();
            
            // Obtener la tarjeta recién creada
            $stmt = $pdo->prepare("SELECT * FROM payment_methods WHERE id = ?");
            $stmt->execute([$newId]);
            $newMethod = $stmt->fetch();
            
            sendResponse(true, $newMethod, 'Método de pago agregado correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
        
    case 'delete':
        // ELIMINAR método de pago
        if ($method !== 'DELETE') {
            sendResponse(false, null, 'Método no permitido. Use DELETE');
        }
        
        $methodId = $input['method_id'] ?? null;
        
        if (!$methodId) {
            sendResponse(false, null, 'Falta el ID del método de pago');
        }
        
        try {
            // Verificar que la tarjeta pertenece al usuario
            $stmt = $pdo->prepare("
                SELECT id, is_default FROM payment_methods 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$methodId, $userId]);
            $method = $stmt->fetch();
            
            if (!$method) {
                sendResponse(false, null, 'Método de pago no encontrado o no autorizado');
            }
            
            // Eliminar
            $stmt = $pdo->prepare("DELETE FROM payment_methods WHERE id = ? AND user_id = ?");
            $stmt->execute([$methodId, $userId]);
            
            // Si era la predeterminada, hacer que la primera restante sea predeterminada
            if ($method['is_default']) {
                $stmt = $pdo->prepare("
                    UPDATE payment_methods 
                    SET is_default = 1 
                    WHERE user_id = ? 
                    ORDER BY created_at DESC 
                    LIMIT 1
                ");
                $stmt->execute([$userId]);
            }
            
            sendResponse(true, ['id' => $methodId], 'Método de pago eliminado correctamente');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
        
    case 'set_default':
        // ESTABLECER como predeterminado
        if ($method !== 'PUT') {
            sendResponse(false, null, 'Método no permitido. Use PUT');
        }
        
        $methodId = $input['method_id'] ?? null;
        
        if (!$methodId) {
            sendResponse(false, null, 'Falta el ID del método de pago');
        }
        
        try {
            // Verificar que la tarjeta pertenece al usuario
            $stmt = $pdo->prepare("
                SELECT id FROM payment_methods 
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$methodId, $userId]);
            
            if (!$stmt->fetch()) {
                sendResponse(false, null, 'Método de pago no encontrado');
            }
            
            // Quitar predeterminado de todas
            $stmt = $pdo->prepare("UPDATE payment_methods SET is_default = 0 WHERE user_id = ?");
            $stmt->execute([$userId]);
            
            // Establecer como predeterminado
            $stmt = $pdo->prepare("UPDATE payment_methods SET is_default = 1 WHERE id = ?");
            $stmt->execute([$methodId]);
            
            sendResponse(true, ['id' => $methodId], 'Método predeterminado actualizado');
            
        } catch (PDOException $e) {
            sendResponse(false, null, 'Error BD: ' . $e->getMessage());
        }
        break;
        
    default:
        sendResponse(false, null, 'Acción no válida: ' . $action);
        break;
}
?>