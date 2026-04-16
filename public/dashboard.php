<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';

Auth::requireLogin();
// Student 不允许查看财务信息（Dashboard 含收入等指标）
Auth::requireRole(['admin', 'teacher']);

$db = Database::getConnection();

// Total products
$stmt = $db->query('SELECT COUNT(*) AS total_products FROM products WHERE is_active = 1');
$totalProducts = $stmt->fetch()['total_products'] ?? 0;

// Today sales
$stmt = $db->query("
    SELECT 
        IFNULL(SUM(total_amount), 0) AS total_revenue,
        COUNT(*) AS total_transactions
    FROM sales
    WHERE DATE(sold_at) = CURDATE()
");
$today = $stmt->fetch();

// Low stock
$stmt = $db->query("
    SELECT product_code, name, stock_quantity, low_stock_threshold
    FROM products
    WHERE stock_quantity <= low_stock_threshold
    ORDER BY stock_quantity ASC
    LIMIT 10
");
$lowStock = $stmt->fetchAll();

$user = Auth::user();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Dashboard - School Cooperative</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'partials/navbar.php'; ?>
<main class="container">
    <h1>Dashboard</h1>
    <div class="cards">
        <div class="card">
            <h3>Total Products</h3>
            <p><?php echo (int)$totalProducts; ?></p>
        </div>
        <div class="card">
            <h3>Today Revenue (RM)</h3>
            <p><?php echo number_format($today['total_revenue'] ?? 0, 2); ?></p>
        </div>
        <div class="card">
            <h3>Today Transactions</h3>
            <p><?php echo (int)($today['total_transactions'] ?? 0); ?></p>
        </div>
    </div>

    <section>
        <h2>Quick Actions</h2>
        <div class="actions">
            <a href="pos.php" class="btn">New Transaction</a>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <a href="products.php?action=create" class="btn">Add Product</a>
                <a href="reports.php" class="btn">View Reports</a>
            <?php endif; ?>
        </div>
    </section>

    <section>
        <h2>Low Stock Alerts</h2>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Stock</th>
                <th>Threshold</th>
            </tr>
            </thead>
            <tbody>
            <?php if (empty($lowStock)): ?>
                <tr><td colspan="4">No low stock products.</td></tr>
            <?php else: ?>
                <?php foreach ($lowStock as $p): ?>
                    <tr class="low-stock">
                        <td><?php echo htmlspecialchars($p['product_code']); ?></td>
                        <td><?php echo htmlspecialchars($p['name']); ?></td>
                        <td><?php echo (int)$p['stock_quantity']; ?></td>
                        <td><?php echo (int)$p['low_stock_threshold']; ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>User Info</h2>
        <ul>
            <li>Username: <?php echo htmlspecialchars($user['username']); ?></li>
            <li>Role: <?php echo htmlspecialchars($user['role']); ?></li>
            <li>System Version: 1.0.0</li>
        </ul>
    </section>
</main>
</body>
</html>

