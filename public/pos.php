<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';
require_once __DIR__ . '/../app/models/Product.php';
require_once __DIR__ . '/../app/models/Sale.php';
require_once __DIR__ . '/../app/models/SaleItem.php';

// Student 只允许协助销售（POS），不允许财务/商品维护
Auth::requireRole(['admin', 'teacher', 'student']);

if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Add item to cart
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'add_to_cart') {
    $code = trim($_POST['product_code'] ?? '');
    $qty = max(1, (int)($_POST['quantity'] ?? 1));

    if ($code !== '') {
        $db = Database::getConnection();
        // Search by exact product_code match first, then try exact name match
        // Try product_code first
        $stmt = $db->prepare('
            SELECT * FROM products 
            WHERE is_active = 1 
            AND product_code = :code
            LIMIT 1
        ');
        $stmt->execute([':code' => $code]);
        $product = $stmt->fetch();
        
        // If not found by code, try by name
        if (!$product) {
            $stmt = $db->prepare('
                SELECT * FROM products 
                WHERE is_active = 1 
                AND name = :code
                LIMIT 1
            ');
            $stmt->execute([':code' => $code]);
            $product = $stmt->fetch();
        }

        if ($product) {
            $id = $product['id'];
            if (!isset($_SESSION['cart'][$id])) {
                $_SESSION['cart'][$id] = [
                    'product_id' => $id,
                    'name'       => $product['name'],
                    'price'      => (float)$product['price'],
                    'image_path' => $product['image_path'] ?? null,
                    'qty'        => 0,
                ];
            }
            $_SESSION['cart'][$id]['qty'] += $qty;
            $_SESSION['pos_message'] = 'Product "' . htmlspecialchars($product['name']) . '" added to cart.';
        } else {
            $_SESSION['pos_error'] = 'Product not found: ' . htmlspecialchars($code) . '. Please check the product code or name.';
        }
    } else {
        $_SESSION['pos_error'] = 'Please enter a product code or name.';
    }

    header('Location: pos.php');
    exit;
}

// Remove item
if (isset($_GET['remove'])) {
    $id = (int)$_GET['remove'];
    unset($_SESSION['cart'][$id]);
    header('Location: pos.php');
    exit;
}

// Process Transaction
$message = '';
$lastSaleId = null;
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'process_transaction') {
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $received = (float)($_POST['received_amount'] ?? 0);
    $cart = $_SESSION['cart'];

    $total = 0;
    foreach ($cart as $item) {
        $total += $item['qty'] * $item['price'];
    }

    if ($total > 0) {
        // Validate payment
        if ($paymentMethod === 'cash' && $received < $total) {
            $_SESSION['pos_error'] = 'Received amount is less than total amount.';
            header('Location: pos.php');
            exit;
        }

        $user = Auth::user();
        $changeAmount = ($paymentMethod === 'cash') ? max(0, $received - $total) : 0;
        
        $saleId = Sale::create([
            'cashier_id'      => $user['id'],
            'student_id'      => null,
            'total_amount'    => $total,
            'payment_method'  => $paymentMethod,
            'received_amount' => $received,
            'change_amount'   => $changeAmount,
        ]);

        foreach ($cart as $item) {
            SaleItem::create([
                'sale_id'    => $saleId,
                'product_id' => $item['product_id'],
                'quantity'   => $item['qty'],
                'unit_price' => $item['price'],
                'line_total' => $item['qty'] * $item['price'],
            ]);
            Product::decreaseStock($item['product_id'], $item['qty']);
        }

        $_SESSION['cart'] = [];
        $_SESSION['last_sale_id'] = $saleId;
        $_SESSION['pos_message'] = 'Transaction completed successfully. Sale ID: ' . $saleId;
        header('Location: pos.php');
        exit;
    } else {
        $_SESSION['pos_error'] = 'Cart is empty.';
        header('Location: pos.php');
        exit;
    }
}

// Get last sale ID for receipt printing
$lastSaleId = $_SESSION['last_sale_id'] ?? null;
// Clear last sale ID after displaying (so it doesn't show on next page load)
if ($lastSaleId && !isset($_GET['print_receipt'])) {
    // Keep it for this page load, will be cleared after
}

// Calculate totals
$cart = $_SESSION['cart'];
$totalQty = 0;
$totalAmount = 0;
foreach ($cart as $item) {
    $totalQty += $item['qty'];
    $totalAmount += $item['qty'] * $item['price'];
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>POS - School Cooperative</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'partials/navbar.php'; ?>
<main class="container">
    <h1>Sales / POS</h1>

    <?php if ($message): ?>
        <div class="alert" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?php echo htmlspecialchars($message); ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['pos_message'])): ?>
        <div class="alert" style="background: #d4edda; color: #155724; border: 1px solid #c3e6cb; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?php 
            echo htmlspecialchars($_SESSION['pos_message']); 
            unset($_SESSION['pos_message']);
            ?>
        </div>
    <?php endif; ?>
    
    <?php if (isset($_SESSION['pos_error'])): ?>
        <div class="alert" style="background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; padding: 0.75rem; border-radius: 4px; margin-bottom: 1rem;">
            <?php 
            echo htmlspecialchars($_SESSION['pos_error']); 
            unset($_SESSION['pos_error']);
            ?>
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem; margin-bottom: 2rem;">
        <!-- Left: Product Search -->
        <section style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-top: 0; display: flex; align-items: center; gap: 0.5rem;">
                <span style="font-size: 1.2rem;">📦</span> Scan Barcode / Search Product
            </h2>
            
            <div class="form-group">
                <label for="barcode_input">Product Code</label>
                <input type="text" id="barcode_input" placeholder="Scan barcode or type product code..." 
                       style="font-size: 1rem; padding: 0.75rem;" autofocus>
            </div>
            
            <div class="form-group">
                <label for="search_input">Search Product</label>
                <input type="text" id="search_input" placeholder="Type product name..." 
                       style="font-size: 1rem; padding: 0.75rem;">
            </div>
            
            <div id="product_results" style="max-height: 400px; overflow-y: auto; margin-top: 1rem; border-top: 1px solid #eee; padding-top: 1rem;">
                <p style="color: #999; text-align: center; padding: 2rem;">Start typing to search products...</p>
            </div>
        </section>

        <!-- Right: Cart -->
        <section style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
            <h2 style="margin-top: 0;">Shopping Cart</h2>
            <div id="cart_content">
                <?php if (empty($cart)): ?>
                    <p style="color: #999; text-align: center; padding: 2rem;">Cart is empty.</p>
                <?php else: ?>
                    <table style="width: 100%; margin-bottom: 1rem;">
                        <thead>
                        <tr style="background: #f5f5f5;">
                            <th style="padding: 0.5rem; text-align: left; font-size: 0.9rem;">Product</th>
                            <th style="padding: 0.5rem; text-align: right; font-size: 0.9rem;">Price</th>
                            <th style="padding: 0.5rem; text-align: center; font-size: 0.9rem;">Qty</th>
                            <th style="padding: 0.5rem; text-align: right; font-size: 0.9rem;">Total</th>
                            <th style="padding: 0.5rem;"></th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($cart as $row): ?>
                            <tr style="border-bottom: 1px solid #eee;">
                                <td style="padding: 0.75rem 0.5rem;">
                                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                                        <?php if (!empty($row['image_path']) && file_exists(__DIR__ . '/../' . $row['image_path'])): ?>
                                            <img src="../<?php echo htmlspecialchars($row['image_path']); ?>" 
                                                 alt="<?php echo htmlspecialchars($row['name']); ?>" 
                                                 style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;">
                                        <?php endif; ?>
                                        <span style="font-weight: 500;"><?php echo htmlspecialchars($row['name']); ?></span>
                                    </div>
                                </td>
                                <td style="padding: 0.75rem 0.5rem; text-align: right;">RM <?php echo number_format($row['price'], 2); ?></td>
                                <td style="padding: 0.75rem 0.5rem; text-align: center;"><?php echo (int)$row['qty']; ?></td>
                                <td style="padding: 0.75rem 0.5rem; text-align: right; font-weight: 600;">RM <?php echo number_format($row['qty'] * $row['price'], 2); ?></td>
                                <td style="padding: 0.75rem 0.5rem;">
                                    <a href="pos.php?remove=<?php echo $row['product_id']; ?>" 
                                       style="color: #dc3545; text-decoration: none; font-size: 0.9rem;">✕</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                    <div style="border-top: 2px solid #333; padding-top: 1rem; margin-top: 1rem;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                            <strong>Total Items:</strong>
                            <strong><?php echo $totalQty; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 1.2rem;">
                            <strong>Total Amount:</strong>
                            <strong style="color: #28a745;">RM <?php echo number_format($totalAmount, 2); ?></strong>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>

    <section style="background: white; padding: 1.5rem; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <h2 style="margin-top: 0;">Payment</h2>
        
        <?php if (!empty($cart)): ?>
            <div style="margin-bottom: 1.5rem; padding: 1rem; background: #f8f9fa; border-radius: 6px;">
                <div style="display: flex; justify-content: space-between; margin-bottom: 0.5rem;">
                    <strong>Total Items:</strong>
                    <strong><?php echo $totalQty; ?></strong>
                </div>
                <div style="display: flex; justify-content: space-between; font-size: 1.3rem; font-weight: 700; color: #28a745; margin-top: 0.5rem;">
                    <strong>Total Price:</strong>
                    <strong>RM <?php echo number_format($totalAmount, 2); ?></strong>
                </div>
            </div>
        <?php endif; ?>
        
        <form method="post" id="payment_form">
            <input type="hidden" name="action" value="process_transaction">
            
            <div class="form-group">
                <label for="payment_method">Payment Method</label>
                <select id="payment_method" name="payment_method" required style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-size: 1rem;">
                    <option value="cash">Cash</option>
                    <option value="transfer">Transfer</option>
                </select>
            </div>
            
            <div class="form-group" id="cash_received_group">
                <label for="received_amount">Cash Received (RM)</label>
                <input type="number" step="0.01" id="received_amount" name="received_amount" 
                       value="<?php echo number_format($totalAmount, 2, '.', ''); ?>" 
                       min="0" style="width: 100%; padding: 0.75rem; border: 1px solid #ccc; border-radius: 4px; font-size: 1rem;">
            </div>
            
            <div id="change_display" style="margin-bottom: 1rem; padding: 0.75rem; background: #e7f3ff; border-radius: 4px; display: none;">
                <div style="display: flex; justify-content: space-between; font-weight: 600;">
                    <span>Change:</span>
                    <span id="change_amount" style="color: #007bff; font-size: 1.1rem;">RM 0.00</span>
                </div>
            </div>
            
            <div style="display: flex; gap: 1rem;">
                <button type="submit" class="btn btn-primary" style="flex: 1; padding: 0.75rem; font-size: 1rem;">
                    Process Transaction
                </button>
                <?php if ($lastSaleId): ?>
                    <a href="receipt.php?id=<?php echo $lastSaleId; ?>" target="_blank" class="btn" style="flex: 1; padding: 0.75rem; font-size: 1rem; text-align: center; text-decoration: none; background: #6c757d; color: white; border-radius: 4px;">
                        Print Receipt
                    </a>
                    <?php 
                    // Clear last sale ID after showing the button once
                    unset($_SESSION['last_sale_id']); 
                    ?>
                <?php endif; ?>
            </div>
        </form>
    </section>
</main>

<script>
let searchTimeout;
const barcodeInput = document.getElementById('barcode_input');
const searchInput = document.getElementById('search_input');
const productResults = document.getElementById('product_results');

// Barcode scanner - auto submit on Enter
barcodeInput.addEventListener('keypress', function(e) {
    if (e.key === 'Enter') {
        e.preventDefault();
        const code = this.value.trim();
        if (code) {
            // First try to find exact match by code or name
            searchAndAddProduct(code);
        }
    }
});

// Function to search and add product
function searchAndAddProduct(searchTerm) {
    fetch(`api_search_products.php?q=${encodeURIComponent(searchTerm)}`)
        .then(response => response.json())
        .then(data => {
            const products = Array.isArray(data) ? data : [];
            
            if (products.length === 0) {
                // No products found, try direct add (maybe exact code match)
                addProductByCode(searchTerm);
                return;
            }
            
            // If exactly one product found, add it directly
            if (products.length === 1) {
                addProductToCart(products[0].id, products[0].product_code);
                barcodeInput.value = '';
                return;
            }
            
            // Multiple products found - show them in results
            let html = '<div style="display: grid; gap: 0.75rem; margin-top: 1rem;">';
            html += '<p style="font-weight: 600; margin-bottom: 0.5rem;">Multiple products found. Click to add:</p>';
            products.forEach(product => {
                const imageUrl = product.image_path ? `../${product.image_path}` : '';
                const hasImage = product.image_path && imageUrl;
                const productCode = String(product.product_code || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const productName = escapeHtml(product.name || '');
                html += `
                    <div onclick="addProductToCart(${product.id}, '${productCode}')" 
                         style="display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid #e0e0e0; border-radius: 6px; cursor: pointer; transition: all 0.2s; background: white;"
                         onmouseover="this.style.borderColor='#007bff'; this.style.boxShadow='0 2px 8px rgba(0,123,255,0.2)'"
                         onmouseout="this.style.borderColor='#e0e0e0'; this.style.boxShadow='none'">
                        ${hasImage ? `<img src="${imageUrl}" alt="${productName}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">` : '<div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.8rem;">No Image</div>'}
                        <div style="flex: 1;">
                            <div style="font-weight: 600; margin-bottom: 0.25rem; color: #333;">${productName}</div>
                            <div style="font-size: 0.85rem; color: #666;">Code: ${escapeHtml(product.product_code || '')}</div>
                            <div style="font-size: 0.85rem; color: #666;">Stock: ${product.stock_quantity || 0}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 1.2rem; font-weight: 700; color: #007bff;">RM ${parseFloat(product.price || 0).toFixed(2)}</div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            productResults.innerHTML = html;
        })
        .catch(error => {
            console.error('Search error:', error);
            // Fallback to direct add
            addProductByCode(searchTerm);
        });
}

// Product search - debounced
searchInput.addEventListener('input', function() {
    clearTimeout(searchTimeout);
    const keyword = this.value.trim();
    
    if (keyword.length < 2) {
        productResults.innerHTML = '<p style="color: #999; text-align: center; padding: 2rem;">Start typing to search products...</p>';
        return;
    }
    
    searchTimeout = setTimeout(() => {
        searchProducts(keyword);
    }, 300);
});

function searchProducts(keyword) {
    productResults.innerHTML = '<p style="color: #999; text-align: center; padding: 2rem;">Searching...</p>';
    
    fetch(`api_search_products.php?q=${encodeURIComponent(keyword)}`)
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok');
            }
            return response.json();
        })
        .then(data => {
            // Check if response has error property
            if (data.error) {
                throw new Error(data.error);
            }
            
            // Check if data is an array
            const products = Array.isArray(data) ? data : [];
            
            if (products.length === 0) {
                productResults.innerHTML = '<p style="color: #999; text-align: center; padding: 2rem;">No products found.</p>';
                return;
            }
            
            let html = '<div style="display: grid; gap: 0.75rem;">';
            products.forEach(product => {
                const imageUrl = product.image_path ? `../${product.image_path}` : '';
                const hasImage = product.image_path && imageUrl;
                const productCode = String(product.product_code || '').replace(/'/g, "\\'").replace(/"/g, '&quot;');
                const productName = escapeHtml(product.name || '');
                html += `
                    <div onclick="addProductToCart(${product.id}, '${productCode}')" 
                         style="display: flex; align-items: center; gap: 1rem; padding: 1rem; border: 1px solid #e0e0e0; border-radius: 6px; cursor: pointer; transition: all 0.2s; background: white;"
                         onmouseover="this.style.borderColor='#007bff'; this.style.boxShadow='0 2px 8px rgba(0,123,255,0.2)'"
                         onmouseout="this.style.borderColor='#e0e0e0'; this.style.boxShadow='none'">
                        ${hasImage ? `<img src="${imageUrl}" alt="${productName}" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">` : '<div style="width: 60px; height: 60px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 0.8rem;">No Image</div>'}
                        <div style="flex: 1;">
                            <div style="font-weight: 600; margin-bottom: 0.25rem; color: #333;">${productName}</div>
                            <div style="font-size: 0.85rem; color: #666;">Code: ${escapeHtml(product.product_code || '')}</div>
                            <div style="font-size: 0.85rem; color: #666;">Stock: ${product.stock_quantity || 0}</div>
                        </div>
                        <div style="text-align: right;">
                            <div style="font-size: 1.2rem; font-weight: 700; color: #007bff;">RM ${parseFloat(product.price || 0).toFixed(2)}</div>
                        </div>
                    </div>
                `;
            });
            html += '</div>';
            productResults.innerHTML = html;
        })
        .catch(error => {
            console.error('Search error:', error);
            productResults.innerHTML = '<p style="color: #dc3545; text-align: center; padding: 2rem;">Error searching products. Please try again.</p>';
        });
}

function addProductByCode(code) {
    if (!code || code.trim() === '') {
        return;
    }
    
    // Show loading indicator
    const originalValue = barcodeInput.value;
    barcodeInput.disabled = true;
    barcodeInput.style.opacity = '0.6';
    
    // Create and submit form
    const form = document.createElement('form');
    form.method = 'POST';
    form.style.display = 'none';
    form.innerHTML = `
        <input type="hidden" name="action" value="add_to_cart">
        <input type="hidden" name="product_code" value="${escapeHtml(code.trim())}">
        <input type="hidden" name="quantity" value="1">
    `;
    document.body.appendChild(form);
    form.submit();
}

function addProductToCart(productId, productCode) {
    const form = document.createElement('form');
    form.method = 'POST';
    form.innerHTML = `
        <input type="hidden" name="action" value="add_to_cart">
        <input type="hidden" name="product_code" value="${escapeHtml(productCode)}">
        <input type="hidden" name="quantity" value="1">
    `;
    document.body.appendChild(form);
    form.submit();
}

function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

// Payment method and change calculation
const paymentMethod = document.getElementById('payment_method');
const receivedAmount = document.getElementById('received_amount');
const cashReceivedGroup = document.getElementById('cash_received_group');
const changeDisplay = document.getElementById('change_display');
const changeAmount = document.getElementById('change_amount');
const paymentForm = document.getElementById('payment_form');

// Get total amount from PHP
const totalAmount = <?php echo number_format($totalAmount, 2, '.', ''); ?>;

// Update payment method handler
paymentMethod.addEventListener('change', function() {
    if (this.value === 'transfer') {
        cashReceivedGroup.style.display = 'none';
        changeDisplay.style.display = 'none';
        receivedAmount.value = totalAmount.toFixed(2);
        receivedAmount.removeAttribute('required');
    } else {
        cashReceivedGroup.style.display = 'block';
        receivedAmount.setAttribute('required', 'required');
        calculateChange();
    }
});

// Calculate change
function calculateChange() {
    const received = parseFloat(receivedAmount.value) || 0;
    const change = received - totalAmount;
    
    if (paymentMethod.value === 'cash' && received >= totalAmount && totalAmount > 0) {
        changeDisplay.style.display = 'block';
        changeAmount.textContent = 'RM ' + change.toFixed(2);
        changeAmount.style.color = change >= 0 ? '#28a745' : '#dc3545';
    } else {
        changeDisplay.style.display = 'none';
    }
}

// Update change when received amount changes
receivedAmount.addEventListener('input', calculateChange);
receivedAmount.addEventListener('change', calculateChange);

// Initial calculation
if (paymentMethod.value === 'cash') {
    calculateChange();
}

// Form validation
paymentForm.addEventListener('submit', function(e) {
    if (paymentMethod.value === 'cash') {
        const received = parseFloat(receivedAmount.value) || 0;
        if (received < totalAmount) {
            e.preventDefault();
            alert('Received amount must be greater than or equal to total amount.');
            receivedAmount.focus();
            return false;
        }
    }
});
</script>

<style>
#product_results::-webkit-scrollbar {
    width: 6px;
}
#product_results::-webkit-scrollbar-track {
    background: #f1f1f1;
    border-radius: 3px;
}
#product_results::-webkit-scrollbar-thumb {
    background: #888;
    border-radius: 3px;
}
#product_results::-webkit-scrollbar-thumb:hover {
    background: #555;
}
</style>

</body>
</html>

