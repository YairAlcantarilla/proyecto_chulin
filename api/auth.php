<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Access-Control-Allow-Origin: *');
header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$host = 'localhost';
$dbname = 'vinilo_db';
$username = 'root';
$password = '';

try {
    $conn = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    $action = $_GET['action'] ?? '';
    $data = json_decode(file_get_contents('php://input'), true);
    
    if ($action === 'register') {
        // ✅ REGISTRO - Ahora acepta is_admin
        $isAdmin = isset($data['is_admin']) ? (int)$data['is_admin'] : 0;
        
        $query = "INSERT INTO users (name, email, password, is_admin) VALUES (:name, :email, :password, :is_admin)";
        $stmt = $conn->prepare($query);
        
        $hashedPassword = password_hash($data['password'], PASSWORD_DEFAULT);
        
        $stmt->execute([
            ':name' => $data['name'],
            ':email' => $data['email'],
            ':password' => $hashedPassword,
            ':is_admin' => $isAdmin
        ]);
        
        $userId = $conn->lastInsertId();
        
        // Obtener usuario
        $userQuery = "SELECT id, name, email, is_admin FROM users WHERE id = :id";
        $userStmt = $conn->prepare($userQuery);
        $userStmt->execute([':id' => $userId]);
        $user = $userStmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'message' => $isAdmin ? 'Administrador creado exitosamente' : 'Registro exitoso',
            'data' => [
                'user' => $user,
                'token' => base64_encode($userId)
            ]
        ]);
        
    } elseif ($action === 'login') {
        // LOGIN
        $query = "SELECT id, name, email, password, is_admin FROM users WHERE email = :email";
        $stmt = $conn->prepare($query);
        $stmt->execute([':email' => $data['email']]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$user || !password_verify($data['password'], $user['password'])) {
            echo json_encode([
                'success' => false,
                'message' => 'Credenciales incorrectas'
            ]);
            exit;
        }
        
        unset($user['password']);
        
        echo json_encode([
            'success' => true,
            'message' => 'Login exitoso',
            'data' => [
                'user' => $user,
                'token' => base64_encode($user['id'])
            ]
        ]);
    }
    
} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
?>