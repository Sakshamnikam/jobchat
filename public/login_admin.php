<?php
session_start();
require_once __DIR__ . '/../config/db.php';

$err = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = trim($_POST['email'] ?? '');
  $password = $_POST['password'] ?? '';
  if ($email && $password) {
    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role, IFNULL(is_admin,0) AS is_admin FROM users WHERE email = ?');
    $stmt->execute([$email]);
    $user = $stmt->fetch();
    $isAdmin = ($user && ( ($user['role'] ?? 'user') === 'admin' || (int)$user['is_admin'] === 1 ));
    if ($user && $isAdmin && password_verify($password,$user['password_hash'])) {
      $_SESSION['user_id'] = $user['id'];
      $_SESSION['name']    = $user['name'];
      $_SESSION['role']    = $user['role'] ?? 'admin';
      $_SESSION['is_admin']= $user['is_admin'];
      header('Location: admin.php'); exit;
    } 
    else {
      $err = 'Invalid credentials or not an admin.';
    }
  } else {
    $err = 'Enter email and password.';
  }
}
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Login — YogyaHire</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="d-flex align-items-center" style="min-height:100vh;">
<div class="container" style="max-width:420px;">
  <div class="card p-4">
    <h3 class="mb-3">Admin Login</h3>
    <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <form method="POST">
      <div class="mb-3"><label class="form-label">Email</label><input type="email" name="email" class="form-control" required></div>
      <div class="mb-3"><label class="form-label">Password</label><input type="password" name="password" class="form-control" required></div>
      <button class="btn btn-primary w-100" type="submit">Login</button>
    </form>
  </div>
</div>
</body>
</html>
