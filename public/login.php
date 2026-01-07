<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    if ($email && $password) {
        $stmt = $pdo->prepare('SELECT id, name, email, password_hash FROM users WHERE email = ?');
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            header('Location: /jobchat/public/index.php');
            exit;
        } else {
            $err = 'Invalid email or password';
        }
    } else {
        $err = 'Please enter email and password';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Login — YogyaHire</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="/assets/styles.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center" style="min-height:100vh;">
 <nav class="navbar navbar-light bg-white shadow-sm fixed-top">
  <div class="container d-flex align-items-center">
    <a href="index.php" class="navbar-brand d-flex align-items-center">
      <img src="assets/logo.png" alt="YogyaHire Logo" height="45" class="me-2">
    </a>
  </div>
</nav>

<!-- Add margin so content starts below navbar -->
<div style="margin-top: 80px;"></div>

<div class="container" style="max-width: 480px;">
  <div class="card p-4">
    <h3 class="mb-3">YogyaHire Login</h3>
    <?php if ($err): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>
    <form method="POST">
      <div class="mb-3">
        <label class="form-label">Email</label>
        <input type="email" name="email" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Password</label>
        <div class="input-group">
          <input type="password" id="password" name="password" class="form-control" required>
          <span class="input-group-text" id="togglePassword" style="cursor:pointer;">👁️</span>
        </div>
      </div>
      <div class="d-grid gap-2">
        <button class="btn btn-success" type="submit">Login</button>
        <a href="register.php" class="btn btn-primary">Create an account</a>
      </div>
    </form>
  </div>
  <!-- e.g., on login.php -->
<div class="text-center mt-3">
  <a href="login_admin.php" class="small text-muted">Admin login</a>
</div>

</div>

<script>
  const togglePassword = document.getElementById('togglePassword');
  const passwordField = document.getElementById('password');

  togglePassword.addEventListener('click', function () {
    const type = passwordField.getAttribute('type') === 'password' ? 'text' : 'password';
    passwordField.setAttribute('type', type);
    this.textContent = type === 'password' ? '👁️' : '🙈'; // eye open / eye closed
  });
</script>
</body>
</html>
