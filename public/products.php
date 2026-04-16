<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/models/Product.php';

Auth::requireLogin();

$action = $_GET['action'] ?? 'index';

// Student 允许查看商品（只读），但不允许新增/编辑/删除
Auth::requireRole(['admin', 'teacher', 'student']);
$user = Auth::user();

// 只有 admin 才能进入新增/编辑界面（GET 也要拦）
if ($user && $user['role'] !== 'admin' && in_array($action, ['create', 'edit'], true)) {
    http_response_code(403);
    echo 'Access denied.';
    exit;
}

if ($action === 'create' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['admin']); // only admin can create
    $data = $_POST;
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($file['type'], $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('product_', true) . '.' . $extension;
            $uploadPath = __DIR__ . '/../assets/images/products/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $data['image_path'] = 'assets/images/products/' . $filename;
            }
        }
    }
    
    Product::create($data);
    header('Location: products.php');
    exit;
}

if ($action === 'update' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    Auth::requireRole(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    $data = $_POST;
    
    // Handle image upload
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['image'];
        $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
        if (in_array($file['type'], $allowedTypes) && $file['size'] <= 5 * 1024 * 1024) {
            // Delete old image if exists
            $oldProduct = Product::find($id);
            if ($oldProduct && $oldProduct['image_path']) {
                $oldImagePath = __DIR__ . '/../' . $oldProduct['image_path'];
                if (file_exists($oldImagePath)) {
                    unlink($oldImagePath);
                }
            }
            
            $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
            $filename = uniqid('product_', true) . '.' . $extension;
            $uploadPath = __DIR__ . '/../assets/images/products/' . $filename;
            if (move_uploaded_file($file['tmp_name'], $uploadPath)) {
                $data['image_path'] = 'assets/images/products/' . $filename;
            }
        }
    }
    
    // Handle image deletion
    if (isset($_POST['delete_image']) && $_POST['delete_image'] === '1') {
        $oldProduct = Product::find($id);
        if ($oldProduct && $oldProduct['image_path']) {
            $oldImagePath = __DIR__ . '/../' . $oldProduct['image_path'];
            if (file_exists($oldImagePath)) {
                unlink($oldImagePath);
            }
        }
        $data['image_path'] = null;
    }
    
    Product::update($id, $data);
    header('Location: products.php');
    exit;
}

if ($action === 'delete_image') {
    Auth::requireRole(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    Product::deleteImage($id);
    header('Location: products.php?action=edit&id=' . $id);
    exit;
}

if ($action === 'delete') {
    Auth::requireRole(['admin']);
    $id = (int)($_GET['id'] ?? 0);
    Product::softDelete($id);
    header('Location: products.php');
    exit;
}

$keyword = $_GET['q'] ?? '';
$products = Product::search($keyword);
$editingProduct = null;
if ($action === 'edit') {
    $id = (int)($_GET['id'] ?? 0);
    $editingProduct = Product::find($id);
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Products - School Cooperative</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'partials/navbar.php'; ?>
<main class="container">
    <h1>Products</h1>

    <form method="get">
        <input type="text" name="q" placeholder="Search by code or name" value="<?php echo htmlspecialchars($keyword); ?>">
        <button type="submit" class="btn">Search</button>
        <?php if ($user && $user['role'] === 'admin'): ?>
            <a href="products.php?action=create" class="btn">Add New</a>
        <?php endif; ?>
    </form>

    <table>
        <thead>
        <tr>
            <th>Image</th>
            <th>Code</th>
            <th>Name</th>
            <th>Price (RM)</th>
            <th>Stock</th>
            <?php if ($user && $user['role'] === 'admin'): ?>
                <th>Actions</th>
            <?php endif; ?>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($products as $p): ?>
            <tr>
                <td>
                    <?php if (!empty($p['image_path']) && file_exists(__DIR__ . '/../' . $p['image_path'])): ?>
                        <img src="../<?php echo htmlspecialchars($p['image_path']); ?>" 
                             alt="<?php echo htmlspecialchars($p['name']); ?>" 
                             style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px;">
                    <?php else: ?>
                        <div style="width: 50px; height: 50px; background: #f0f0f0; border-radius: 4px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 12px;">No Image</div>
                    <?php endif; ?>
                </td>
                <td><?php echo htmlspecialchars($p['product_code']); ?></td>
                <td><?php echo htmlspecialchars($p['name']); ?></td>
                <td><?php echo number_format($p['price'], 2); ?></td>
                <td><?php echo (int)$p['stock_quantity']; ?></td>
                <?php if ($user && $user['role'] === 'admin'): ?>
                    <td>
                        <a href="products.php?action=edit&id=<?php echo $p['id']; ?>" class="btn btn-small">Edit</a>
                        <a href="products.php?action=delete&id=<?php echo $p['id']; ?>" class="btn btn-small"
                           onclick="return confirm('Delete this product?');">Delete</a>
                    </td>
                <?php endif; ?>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <?php if (($action === 'create' || $editingProduct) && $user && $user['role'] === 'admin'): ?>
        <h2><?php echo $editingProduct ? 'Edit Product' : 'Add Product'; ?></h2>
        <form method="post" enctype="multipart/form-data"
              action="products.php?action=<?php echo $editingProduct ? 'update&id=' . $editingProduct['id'] : 'create'; ?>">
            <div class="form-group">
                <label for="image">Product Image</label>
                <?php if ($editingProduct && !empty($editingProduct['image_path']) && file_exists(__DIR__ . '/../' . $editingProduct['image_path'])): ?>
                    <div style="margin-bottom: 10px;">
                        <img src="../<?php echo htmlspecialchars($editingProduct['image_path']); ?>" 
                             alt="Current image" 
                             style="max-width: 200px; max-height: 200px; border-radius: 4px; border: 1px solid #ddd;">
                        <br>
                        <label style="margin-top: 5px; display: inline-block;">
                            <input type="checkbox" name="delete_image" value="1"> Delete current image
                        </label>
                    </div>
                <?php endif; ?>
                <input type="file" name="image" id="image" accept="image/jpeg,image/jpg,image/png,image/gif,image/webp">
                <small style="display: block; color: #666; margin-top: 5px;">Max size: 5MB. Allowed formats: JPEG, PNG, GIF, WebP</small>
            </div>
            <div class="form-group">
                <label for="product_code">Product Code</label>
                <input type="text" name="product_code" id="product_code" required
                       value="<?php echo htmlspecialchars($editingProduct['product_code'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="name">Name</label>
                <input type="text" name="name" id="name" required
                       value="<?php echo htmlspecialchars($editingProduct['name'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="description">Description</label>
                <input type="text" name="description" id="description"
                       value="<?php echo htmlspecialchars($editingProduct['description'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="price">Price (RM)</label>
                <input type="number" step="0.01" name="price" id="price" required
                       value="<?php echo htmlspecialchars($editingProduct['price'] ?? ''); ?>">
            </div>
            <div class="form-group">
                <label for="stock_quantity">Stock Quantity</label>
                <input type="number" name="stock_quantity" id="stock_quantity" required
                       value="<?php echo htmlspecialchars($editingProduct['stock_quantity'] ?? '0'); ?>">
            </div>
            <div class="form-group">
                <label for="low_stock_threshold">Low Stock Threshold</label>
                <input type="number" name="low_stock_threshold" id="low_stock_threshold"
                       value="<?php echo htmlspecialchars($editingProduct['low_stock_threshold'] ?? '0'); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save</button>
            <a href="products.php" class="btn">Cancel</a>
        </form>
    <?php endif; ?>
</main>
</body>
</html>

