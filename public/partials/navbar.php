<?php
require_once __DIR__ . '/../../app/core/Auth.php';
$user = Auth::user();
?>
<header class="navbar">
    <div class="navbar-brand">
        <span>School Cooperative</span>
    </div>
    <nav class="navbar-nav">
        <?php if ($user && in_array($user['role'], ['admin', 'teacher'], true)): ?>
            <a href="dashboard.php">Dashboard</a>
        <?php endif; ?>

        <?php if ($user): ?>
            <a href="products.php">Products</a>
        <?php endif; ?>

        <?php if ($user): ?>
            <a href="pos.php">Sales / POS</a>
        <?php endif; ?>

        <?php if ($user && $user['role'] === 'admin'): ?>
            <a href="reports.php">Reports</a>
            <a href="users.php">Users</a>
        <?php endif; ?>
    </nav>
    <div class="navbar-user">
        <?php if ($user): ?>
            <span><?php echo htmlspecialchars($user['username']); ?> (<?php echo htmlspecialchars($user['role']); ?>)</span>
            <a href="logout.php" class="btn btn-small">Logout</a>
        <?php endif; ?>
    </div>
</header>

