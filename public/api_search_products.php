<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Set JSON header
header('Content-Type: application/json');

try {
    // Check if user is logged in
    if (!isset($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }
    
    // Check user role (Student 允许用于 POS 搜索商品)
    $userRole = isset($_SESSION['role']) ? $_SESSION['role'] : '';
    if (!in_array($userRole, ['admin', 'teacher', 'student'], true)) {
        http_response_code(403);
        echo json_encode(['error' => 'Access denied']);
        exit;
    }

    // Get search keyword
    $keyword = isset($_GET['q']) ? trim($_GET['q']) : '';
    $products = [];

    // Only search if keyword is provided
    if ($keyword !== '') {
        // Load database configuration
        require_once __DIR__ . '/../app/config/database.php';
        
        // Create database connection
        $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
        $db = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]);

        // Prepare and execute query
        $stmt = $db->prepare('
            SELECT id, product_code, name, price, stock_quantity, image_path 
            FROM products 
            WHERE is_active = 1 
            AND (product_code LIKE :kw OR name LIKE :kw)
            ORDER BY product_code ASC, name ASC
            LIMIT 20
        ');
        
        $searchTerm = '%' . $keyword . '%';
        $stmt->execute([':kw' => $searchTerm]);
        $products = $stmt->fetchAll();
        
        // Format data
        foreach ($products as &$product) {
            $product['id'] = (int)$product['id'];
            $product['price'] = (float)$product['price'];
            $product['stock_quantity'] = (int)$product['stock_quantity'];
            if (empty($product['image_path'])) {
                $product['image_path'] = null;
            }
        }
        unset($product);
    }

    // Return JSON response
    echo json_encode($products, JSON_UNESCAPED_UNICODE | JSON_NUMERIC_CHECK);
    
} catch (PDOException $e) {
    // Log database errors
    error_log('API Search Products PDO Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Database connection error']);
    
} catch (Exception $e) {
    // Log general errors
    error_log('API Search Products Error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['error' => 'Server error occurred']);
}
