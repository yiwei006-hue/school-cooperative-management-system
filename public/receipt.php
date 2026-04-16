<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/models/Product.php';

Auth::requireLogin();
// Student 允许打印/查看销售小票（属于销售协助范围）
Auth::requireRole(['admin', 'teacher', 'student']);

$saleId = (int)($_GET['id'] ?? 0);

if ($saleId === 0) {
    die('Invalid receipt ID');
}

$db = Database::getConnection();

// Get sale information
$stmt = $db->prepare('
    SELECT s.*, u.full_name as cashier_name, u.username as cashier_username
    FROM sales s
    LEFT JOIN users u ON s.cashier_id = u.id
    WHERE s.id = :id
    LIMIT 1
');
$stmt->execute([':id' => $saleId]);
$sale = $stmt->fetch();

if (!$sale) {
    die('Receipt not found');
}

// Get sale items
$stmt = $db->prepare('
    SELECT si.*, p.name as product_name, p.product_code
    FROM sale_items si
    LEFT JOIN products p ON si.product_id = p.id
    WHERE si.sale_id = :sale_id
    ORDER BY si.id
');
$stmt->execute([':sale_id' => $saleId]);
$items = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Receipt - <?php echo htmlspecialchars($sale['invoice_no']); ?></title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Courier New', monospace;
            font-size: 12px;
            padding: 20px;
            background: white;
        }
        
        .receipt {
            max-width: 300px;
            margin: 0 auto;
            border: 1px solid #000;
            padding: 15px;
        }
        
        .header {
            text-align: center;
            border-bottom: 1px dashed #000;
            padding-bottom: 10px;
            margin-bottom: 10px;
        }
        
        .header h1 {
            font-size: 18px;
            margin-bottom: 5px;
        }
        
        .header p {
            font-size: 10px;
        }
        
        .info {
            margin-bottom: 10px;
            line-height: 1.6;
        }
        
        .info-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 3px;
        }
        
        .items {
            border-top: 1px dashed #000;
            border-bottom: 1px dashed #000;
            padding: 10px 0;
            margin: 10px 0;
        }
        
        .item {
            margin-bottom: 8px;
        }
        
        .item-header {
            display: flex;
            justify-content: space-between;
            font-weight: bold;
            margin-bottom: 2px;
        }
        
        .item-details {
            font-size: 10px;
            color: #666;
            margin-left: 10px;
        }
        
        .item-total {
            text-align: right;
            font-weight: bold;
        }
        
        .totals {
            margin-top: 10px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 5px;
        }
        
        .total-row.grand {
            border-top: 1px solid #000;
            padding-top: 5px;
            margin-top: 5px;
            font-weight: bold;
            font-size: 14px;
        }
        
        .footer {
            text-align: center;
            margin-top: 15px;
            padding-top: 10px;
            border-top: 1px dashed #000;
            font-size: 10px;
        }
        
        @media print {
            body {
                padding: 0;
            }
            
            .no-print {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="receipt">
        <div class="header">
            <h1>SCHOOL COOPERATIVE</h1>
            <p>Management System</p>
        </div>
        
        <div class="info">
            <div class="info-row">
                <span>Invoice No:</span>
                <span><strong><?php echo htmlspecialchars($sale['invoice_no']); ?></strong></span>
            </div>
            <div class="info-row">
                <span>Date:</span>
                <span><?php echo date('d/m/Y H:i:s', strtotime($sale['sold_at'])); ?></span>
            </div>
            <div class="info-row">
                <span>Cashier:</span>
                <span><?php echo htmlspecialchars($sale['cashier_name'] ?: $sale['cashier_username']); ?></span>
            </div>
        </div>
        
        <div class="items">
            <?php foreach ($items as $item): ?>
                <div class="item">
                    <div class="item-header">
                        <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                        <span class="item-total">RM <?php echo number_format($item['line_total'], 2); ?></span>
                    </div>
                    <div class="item-details">
                        <?php echo htmlspecialchars($item['product_code']); ?> × <?php echo $item['quantity']; ?> @ RM <?php echo number_format($item['unit_price'], 2); ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        
        <div class="totals">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>RM <?php echo number_format($sale['total_amount'], 2); ?></span>
            </div>
            <div class="total-row">
                <span>Payment Method:</span>
                <span><?php echo strtoupper($sale['payment_method']); ?></span>
            </div>
            <?php if ($sale['payment_method'] === 'cash'): ?>
                <div class="total-row">
                    <span>Cash Received:</span>
                    <span>RM <?php echo number_format($sale['received_amount'], 2); ?></span>
                </div>
                <div class="total-row">
                    <span>Change:</span>
                    <span>RM <?php echo number_format($sale['change_amount'], 2); ?></span>
                </div>
            <?php endif; ?>
            <div class="total-row grand">
                <span>TOTAL:</span>
                <span>RM <?php echo number_format($sale['total_amount'], 2); ?></span>
            </div>
        </div>
        
        <div class="footer">
            <p>Thank you for your purchase!</p>
            <p>Please keep this receipt</p>
        </div>
    </div>
    
    <div class="no-print" style="text-align: center; margin-top: 20px;">
        <button onclick="window.print()" style="padding: 10px 20px; font-size: 14px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer;">
            Print Receipt
        </button>
        <button onclick="window.close()" style="padding: 10px 20px; font-size: 14px; background: #6c757d; color: white; border: none; border-radius: 4px; cursor: pointer; margin-left: 10px;">
            Close
        </button>
    </div>
    
    <script>
        // Auto print when page loads
        window.onload = function() {
            setTimeout(function() {
                window.print();
            }, 500);
        };
    </script>
</body>
</html>
