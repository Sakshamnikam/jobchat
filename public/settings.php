<?php
// require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
$err = $_GET['err'] ?? '';
$ok  = $_GET['ok'] ?? '';
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Settings — YogyaHire</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-light bg-white shadow-sm px-3">
  <a href="index.php" class="navbar-brand d-flex align-items-center">
    <img src="assets/logo.png" alt="YogyaHire" height="40" class="me-2">

  </a>
  <div class="ms-auto d-flex align-items-center gap-2">
    <a href="applied.php" class="btn btn-sm btn-outline-primary">Applied Jobs</a>
    <a href="settings.php" class="btn btn-sm btn-primary">Settings</a>
    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
  </div>
</nav>

<div class="container py-4" style="max-width: 720px;">
  <div class="panel">
    <h5>Account Settings</h5>

    <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
    <?php if ($ok):  ?><div class="alert alert-success"><?= htmlspecialchars($ok)  ?></div><?php endif; ?>

    <form class="mb-4" method="POST" action="api/settings.php">
      <input type="hidden" name="action" value="change_password">
      <div class="mb-3">
        <label class="form-label">Current Password</label>
        <input type="password" name="current_password" class="form-control" required>
      </div>
      <div class="mb-3">
        <label class="form-label">New Password</label>
        <input type="password" name="new_password" class="form-control" minlength="6" required>
      </div>
      <div class="mb-3">
        <label class="form-label">Confirm New Password</label>
        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
      </div>
      <button class="btn btn-primary" type="submit">Change Password</button>
    </form>

    <hr>

    <form method="POST" action="api/settings.php" onsubmit="return confirm('This will permanently delete your account and applications. Proceed?');">
      <input type="hidden" name="action" value="delete_account">
      <div class="mb-3">
        <label class="form-label">Confirm Password</label>
        <input type="password" name="password" class="form-control" required>
      </div>
      <button class="btn btn-danger" type="submit">Delete My Account</button>
    </form>
  </div>
</div>
</body>
</html>
