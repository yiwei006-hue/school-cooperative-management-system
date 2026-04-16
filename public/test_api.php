<?php
// Simple test file to check API functionality
require_once __DIR__ . '/../app/core/Auth.php';

// 防止越权：该测试页面仅允许管理员访问（不要在这里伪造 session）
Auth::requireRole(['admin']);

echo "<h2>Testing API Search Products</h2>";

// Test database connection
require_once __DIR__ . '/../app/config/database.php';

try {
    $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;
    $db = new PDO($dsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    
    echo "<p style='color: green;'>✓ Database connection successful</p>";
    
    // Test query
    $stmt = $db->prepare('SELECT COUNT(*) as count FROM products WHERE is_active = 1');
    $stmt->execute();
    $result = $stmt->fetch();
    echo "<p>Total active products: " . $result['count'] . "</p>";
    
    // Test search query
    $keyword = 'Calculator';
    $stmt = $db->prepare('
        SELECT id, product_code, name, price, stock_quantity, image_path 
        FROM products 
        WHERE is_active = 1 
        AND (product_code LIKE :kw OR name LIKE :kw)
        ORDER BY name ASC
        LIMIT 5
    ');
    $stmt->execute([':kw' => '%' . $keyword . '%']);
    $products = $stmt->fetchAll();
    
    echo "<p style='color: green;'>✓ Search query successful</p>";
    echo "<p>Found " . count($products) . " products matching 'Calculator'</p>";
    
    if (count($products) > 0) {
        echo "<pre>";
        print_r($products);
        echo "</pre>";
    }
    
} catch (PDOException $e) {
    echo "<p style='color: red;'>✗ Database Error: " . htmlspecialchars($e->getMessage()) . "</p>";
} catch (Exception $e) {
    echo "<p style='color: red;'>✗ Error: " . htmlspecialchars($e->getMessage()) . "</p>";
}
