<?php
require_once __DIR__ . '/../app/core/Auth.php';
require_once __DIR__ . '/../app/core/Database.php';

Auth::requireRole(['admin']);

$db = Database::getConnection();

// Create user
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'create') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $role = $_POST['role'];

    $stmt = $db->prepare('INSERT INTO users (username, password_hash, role, is_protected, created_at, updated_at) VALUES (:username, :password_hash, :role, 0, NOW(), NOW())');
    $stmt->execute([
        ':username'      => $username,
        ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ':role'          => $role,
    ]);

    header('Location: users.php');
    exit;
}

// Delete user (except protected)
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $db->prepare('DELETE FROM users WHERE id = :id AND is_protected = 0');
    $stmt->execute([':id' => $id]);
    header('Location: users.php');
    exit;
}

$users = $db->query('SELECT id, username, role, is_protected, last_login_at FROM users ORDER BY id ASC')->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Users - School Cooperative</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
<?php include 'partials/navbar.php'; ?>
<main class="container">
    <h1>User Management</h1>

    <table>
        <thead>
        <tr>
            <th>ID</th>
            <th>Username</th>
            <th>Role</th>
            <th>Last Login</th>
            <th>Protected</th>
            <th>Actions</th>
        </tr>
        </thead>
        <tbody>
        <?php foreach ($users as $u): ?>
            <tr>
                <td><?php echo (int)$u['id']; ?></td>
                <td><?php echo htmlspecialchars($u['username']); ?></td>
                <td><?php echo htmlspecialchars($u['role']); ?></td>
                <td><?php echo htmlspecialchars($u['last_login_at']); ?></td>
                <td><?php echo $u['is_protected'] ? 'Yes' : 'No'; ?></td>
                <td>
                    <?php if (!$u['is_protected']): ?>
                        <a href="users.php?delete=<?php echo $u['id']; ?>" class="btn btn-small"
                           onclick="return confirm('Delete this user?');">Delete</a>
                    <?php endif; ?>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>

    <h2>Create New User</h2>
    <form method="post">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label for="username">Username</label>
            <input type="text" name="username" id="username" required>
        </div>
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" name="password" id="password" required>
        </div>
        <div class="form-group">
            <label for="role">Role</label>
            <select name="role" id="role">
                <option value="admin">Administrator</option>
                <option value="teacher">Teacher</option>
                <option value="student">Student</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Create</button>
    </form>
</main>
</body>
</html>

