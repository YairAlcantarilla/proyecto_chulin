<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: GET, POST');
header('Access-Control-Allow-Headers: Content-Type, User-ID');

$host = 'localhost';
$dbname = 'vinilo_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // OBTENER PEDIDOS
        $query = "SELECT * FROM orders ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Obtener items de cada pedido
        foreach ($orders as &$order) {
            $itemsQuery = "SELECT * FROM order_items WHERE order_id = :order_id";
            $itemsStmt = $conn->prepare($itemsQuery);
            $itemsStmt->execute([':order_id' => $order['id']]);
            $order['items'] = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        echo json_encode([
            'success' => true,
            'data' => $orders
        ]);
        
    } elseif ($method === 'POST') {
        // CREAR PEDIDO
        $data = json_decode(file_get_contents('php://input'), true);
        
        // Iniciar transacción
        $conn->beginTransaction();
        
        // Calcular total
        $total = 0;
        foreach ($data['items'] as $item) {
            $total += floatval($item['price']) * intval($item['quantity']);
        }
        
        // Insertar orden
        $orderQuery = "INSERT INTO orders (
                        customer_name, customer_email, customer_phone,
                        shipping_address, shipping_city, shipping_zip, shipping_country,
                        payment_method, total, status
                      ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 'completed')";
        
        $orderStmt = $conn->prepare($orderQuery);
        $orderStmt->execute([
            $data['customer_name'],
            $data['customer_email'],
            $data['customer_phone'] ?? '',
            $data['shipping_address'],
            $data['shipping_city'] ?? '',
            $data['shipping_zip'] ?? '',
            $data['shipping_country'] ?? '',
            $data['payment_method'] ?? 'Tarjeta',
            $total
        ]);
        
        $orderId = $conn->lastInsertId();
        
        // Insertar items
        $itemQuery = "INSERT INTO order_items (
                        order_id, product_id, product_title, product_artist,
                        product_price, quantity, subtotal
                      ) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $itemStmt = $conn->prepare($itemQuery);
        
        // Actualizar stock
        $stockQuery = "UPDATE products SET stock = stock - ? WHERE id = ?";
        $stockStmt = $conn->prepare($stockQuery);
        
        foreach ($data['items'] as $item) {
            $subtotal = floatval($item['price']) * intval($item['quantity']);
            
            $itemStmt->execute([
                $orderId,
                $item['id'],
                $item['title'],
                $item['artist'],
                $item['price'],
                $item['quantity'],
                $subtotal
            ]);
            
            $stockStmt->execute([
                $item['quantity'],
                $item['id']
            ]);
        }
        
        $conn->commit();
        
        echo json_encode([
            'success' => true,
            'message' => 'Pedido creado exitosamente',
            'data' => [
                'order_id' => $orderId,
                'total' => $total
            ]
        ]);
    }
    
} catch(Exception $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>