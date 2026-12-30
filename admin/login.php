<?php
require_once __DIR__ . '/../config/connection.php';
require_once __DIR__ . '/../includes/functions.php';

if (is_admin_logged_in()) {
    header('Location: ' . BASE_URL . '/admin/index.php');
    exit();
}

$error = '';
$username = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $token = $_POST['csrf_token'] ?? '';

    if (!verify_csrf($token)) {
        $error = 'Security token expired. Please refresh and try again.';
    } elseif ($username === '' || $password === '') {
        $error = 'Please enter both username (or email) and password.';
    } else {
        try {
            $sql = 'SELECT id, full_name, username, email, password_hash
                    FROM admins
                    WHERE username = :login1 OR email = :login2
                    LIMIT 1';
            $stmt = $dbconnection->prepare($sql);
            $stmt->execute([
                ':login1' => $username,
                ':login2' => $username,
            ]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                session_regenerate_id(true);
                $_SESSION['admin_id'] = (int)$admin['id'];
                $_SESSION['admin_name'] = $admin['full_name'];
                $_SESSION['admin_username'] = $admin['username'];

                header('Location: ' . BASE_URL . '/admin/index.php');
                exit();
            }

            $error = 'Invalid username/email or password.';
        } catch (PDOException $e) {
            $error = 'Login failed. Please make sure the database table "admins" exists (import database/visit_ethiopia.sql).';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | Visit Ethiopia</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/admin/css/admin.css">
</head>
<body class="login-body">

<div class="card login-card shadow-lg">
    <div class="card-header bg-dark text-white text-center py-4">
        <i class="bi bi-compass fs-2 text-warning"></i>
        <h4 class="mb-0 mt-2">Visit Ethiopia</h4>
        <small class="text-white-50">Administrator Sign In</small>
    </div>

    <div class="card-body p-4">
        <?php if ($error !== ''): ?>
            <div class="alert alert-danger py-2"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="POST" autocomplete="off">
            <?= csrf_field() ?>

            <div class="mb-3">
                <label class="form-label fw-semibold" for="username">Username or Email</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text"
                           id="username"
                           name="username"
                           class="form-control"
                           placeholder="admin"
                           value="<?= e($username) ?>"
                           required
                           autofocus>
                </div>
            </div>

            <div class="mb-4">
                <label class="form-label fw-semibold" for="password">Password</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password"
                           id="password"
                           name="password"
                           class="form-control"
                           placeholder="Enter password"
                           required>
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                <i class="bi bi-box-arrow-in-right me-1"></i> Sign In
            </button>
        </form>

        <div class="text-center mt-4">
            <a href="<?= BASE_URL ?>/index.php" class="text-decoration-none small text-muted">
                <i class="bi bi-arrow-left"></i> Back to Public Website
            </a>
        </div>
    </div>
</div>

</body>
</html>
