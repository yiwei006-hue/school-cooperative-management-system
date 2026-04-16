<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';

Auth::requireRole(['admin']);

$db = Database::getConnection();

$period = $_GET['period'] ?? 'daily';

if ($period === 'monthly') {
    $sql = "
        SELECT DATE_FORMAT(sold_at, '%Y-%m') AS label,
               SUM(total_amount) AS total_revenue,
               COUNT(*) AS transaction_count,
               AVG(total_amount) AS avg_transaction
        FROM sales
        GROUP BY DATE_FORMAT(sold_at, '%Y-%m')
        ORDER BY label DESC
        LIMIT 12
    ";
} elseif ($period === 'yearly') {
    $sql = "
        SELECT DATE_FORMAT(sold_at, '%Y') AS label,
               SUM(total_amount) AS total_revenue,
               COUNT(*) AS transaction_count,
               AVG(total_amount) AS avg_transaction
        FROM sales
        GROUP BY DATE_FORMAT(sold_at, '%Y')
        ORDER BY label DESC
        LIMIT 5
    ";
} else {
    $period = 'daily';
    $sql = "
        SELECT DATE(sold_at) AS label,
               SUM(total_amount) AS total_revenue,
               COUNT(*) AS transaction_count,
               AVG(total_amount) AS avg_transaction
        FROM sales
        GROUP BY DATE(sold_at)
        ORDER BY label DESC
        LIMIT 30
    ";
}

$stmt = $db->query($sql);
$rows = $stmt->fetchAll();

// Best selling products
$stmt = $db->query("
    SELECT p.product_code, p.name, SUM(si.quantity) AS total_qty
    FROM sale_items si
    JOIN products p ON p.id = si.product_id
    GROUP BY si.product_id
    ORDER BY total_qty DESC
    LIMIT 10
");
$bestSelling = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Reports - School Cooperative</title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body>
<?php include 'partials/navbar.php'; ?>
<main class="container">
    <h1>Financial Reports</h1>

    <form method="get">
        <label for="period">Period</label>
        <select name="period" id="period" onchange="this.form.submit()">
            <option value="daily" <?php if ($period === 'daily') echo 'selected'; ?>>Daily</option>
            <option value="monthly" <?php if ($period === 'monthly') echo 'selected'; ?>>Monthly</option>
            <option value="yearly" <?php if ($period === 'yearly') echo 'selected'; ?>>Yearly</option>
        </select>
    </form>

    <canvas id="salesChart" height="100"></canvas>

    <section>
        <h2>Summary</h2>
        <table>
            <thead>
            <tr>
                <th>Period</th>
                <th>Total Revenue (RM)</th>
                <th>Transactions</th>
                <th>Avg Transaction (RM)</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <td><?php echo htmlspecialchars($r['label']); ?></td>
                    <td><?php echo number_format($r['total_revenue'], 2); ?></td>
                    <td><?php echo (int)$r['transaction_count']; ?></td>
                    <td><?php echo number_format($r['avg_transaction'], 2); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>

    <section>
        <h2>Best Selling Products</h2>
        <table>
            <thead>
            <tr>
                <th>Code</th>
                <th>Name</th>
                <th>Quantity Sold</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($bestSelling as $p): ?>
                <tr>
                    <td><?php echo htmlspecialchars($p['product_code']); ?></td>
                    <td><?php echo htmlspecialchars($p['name']); ?></td>
                    <td><?php echo (int)$p['total_qty']; ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </section>
</main>

<script>
    const labels = <?php echo json_encode(array_column($rows, 'label')); ?>;
    const totals = <?php echo json_encode(array_map('floatval', array_column($rows, 'total_revenue'))); ?>;

    const ctx = document.getElementById('salesChart').getContext('2d');
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue (RM)',
                data: totals,
                borderColor: 'rgba(37, 99, 235, 1)',
                backgroundColor: 'rgba(37, 99, 235, 0.2)',
                tension: 0.2,
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
</script>
</body>
</html>

