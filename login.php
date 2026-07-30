<?php
require_once __DIR__ . '/config/config.php';

if (is_logged_in()) { header('Location: dashboard.php'); exit; }

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $u = trim($_POST['username'] ?? '');
    $p = trim($_POST['password'] ?? '');
    try {
        if (login($u, $p)) {
            header('Location: dashboard.php');
            exit;
        }
        $error = 'Invalid username or password.';
    } catch (Throwable $ex) {
        $error = 'Database Connection/Query Error: ' . $ex->getMessage();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · <?= e(APP_NAME) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
    <style>
        body { background:linear-gradient(135deg,#224abe,#4e73df); min-height:100vh; }
        .login-card { max-width:420px; margin:8vh auto; border-radius:1rem; }
    </style>
</head>
<body>
<div class="container">
    <div class="card login-card shadow">
        <div class="card-body p-4 p-md-5">
            <div class="text-center mb-4">
                <i class="bi bi-book-half fs-1 text-primary"></i>
                <h3 class="mt-2 mb-0">DIU Library</h3>
                <small class="text-muted">Management System</small>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-person"></i></span>
                        <input name="username" class="form-control" required autofocus value="admin">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <div class="input-group">
                        <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        <input type="password" name="password" class="form-control" required>
                    </div>
                </div>
                <button class="btn btn-primary w-100 py-2">Sign in</button>
            </form>

            <div class="mt-4 small text-muted">
                <p class="mb-1"><strong>Demo accounts</strong> (passwords shown):</p>
                <ul class="mb-0">
                    <li><code>admin</code> / <code>admin123</code> — full access</li>
                    <li><code>librarian</code> / <code>librarian123</code> — staff</li>
                    <li><code>member</code> / <code>member123</code> — read-only</li>
                </ul>
            </div>
        </div>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
