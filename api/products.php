<?php
// Mostrar todos los errores para depuración
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Headers
header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, User-ID');

// Configuración de BD
$host = 'localhost';
$dbname = 'vinilo_db';
$username = 'root';
$password = '';

try {
    // Conectar a la BD
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $method = $_SERVER['REQUEST_METHOD'];
    
    if ($method === 'GET') {
        // OBTENER PRODUCTOS
        $query = "SELECT * FROM products ORDER BY created_at DESC";
        $stmt = $conn->prepare($query);
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $products
        ]);
        
    } elseif ($method === 'POST') {
        // CREAR PRODUCTO
        $data = json_decode(file_get_contents('php://input'), true);
        
        $query = "INSERT INTO products (title, artist, genre, price, year, stock, img) 
                  VALUES (:title, :artist, :genre, :price, :year, :stock, :img)";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':title' => $data['title'],
            ':artist' => $data['artist'],
            ':genre' => $data['genre'],
            ':price' => $data['price'],
            ':year' => $data['year'],
            ':stock' => $data['stock'],
            ':img' => $data['img'] ?? 'https://images.unsplash.com/photo-1619983081593-e2ba5b543168?w=400'
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Producto creado exitosamente',
            'data' => ['id' => $conn->lastInsertId()]
        ]);
        
    } elseif ($method === 'PUT') {
        // ACTUALIZAR PRODUCTO
        $data = json_decode(file_get_contents('php://input'), true);
        
        $query = "UPDATE products SET 
                  title = :title,
                  artist = :artist,
                  genre = :genre,
                  price = :price,
                  year = :year,
                  stock = :stock,
                  img = :img
                  WHERE id = :id";
        
        $stmt = $conn->prepare($query);
        $stmt->execute([
            ':id' => $data['id'],
            ':title' => $data['title'],
            ':artist' => $data['artist'],
            ':genre' => $data['genre'],
            ':price' => $data['price'],
            ':year' => $data['year'],
            ':stock' => $data['stock'],
            ':img' => $data['img']
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Producto actualizado exitosamente'
        ]);
        
    } elseif ($method === 'DELETE') {
        // ELIMINAR PRODUCTO
        $data = json_decode(file_get_contents('php://input'), true);
        
        $query = "DELETE FROM products WHERE id = :id";
        $stmt = $conn->prepare($query);
        $stmt->execute([':id' => $data['id']]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Producto eliminado exitosamente'
        ]);
    }
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error de base de datos: ' . $e->getMessage()
    ]);
} catch(Exception $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>