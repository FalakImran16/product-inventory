<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';
startSecureSession();

if (isAdminLoggedIn()) {
    header('Location: index.php');
    exit;
}

$error = '';
$usernameInput = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $usernameInput = trim((string)($_POST['username'] ?? ''));
    $passwordInput = (string)($_POST['password'] ?? '');

    if ($usernameInput === '' || $passwordInput === '') {
        $error = 'Please enter both username and password.';
    } else {
        try {
            $pdo = getDbConnection();
            $stmt = $pdo->prepare(
                'SELECT id, username, password_hash FROM admins WHERE username = :username LIMIT 1'
            );
            $stmt->execute([':username' => $usernameInput]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($passwordInput, (string)$admin['password_hash'])) {
                setSignedSessionAdmin((int)$admin['id'], (string)$admin['username']);
                header('Location: index.php');
                exit;
            }

            $error = 'Invalid username or password.';
        } catch (Throwable $e) {
            $error = 'Unable to sign in right now. Please check database configuration.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login - Product Inventory System</title>
  <link rel="stylesheet" href="./assets/css/bootstrap.min.css">
</head>
<body class="bg-light d-flex align-items-center min-vh-100">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-5 col-lg-4">
        <div class="card shadow-sm border-0">
          <div class="card-body p-4">
            <h1 class="h4 mb-1">Inventory Admin</h1>
            <p class="text-muted small mb-4">Sign in to manage products</p>

            <?php if ($error !== ''): ?>
              <div class="alert alert-danger py-2 small" role="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
              </div>
            <?php endif; ?>

            <form method="POST" action="login.php" novalidate>
              <div class="mb-3">
                <label for="username" class="form-label">Username</label>
                <input
                  type="text"
                  class="form-control"
                  id="username"
                  name="username"
                  value="<?= htmlspecialchars($usernameInput, ENT_QUOTES, 'UTF-8') ?>"
                  required
                  autofocus
                >
              </div>
              <div class="mb-3">
                <label for="password" class="form-label">Password</label>
                <input
                  type="password"
                  class="form-control"
                  id="password"
                  name="password"
                  required
                >
              </div>
              <button type="submit" class="btn btn-primary w-100">Sign In</button>
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
  <script src="./assets/js/bootstrap.bundle.min.js"></script>
</body>
</html>