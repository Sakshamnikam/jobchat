<?php
// require_once __DIR__ . '/../auth.php'; // ensures session + no-cache
require_once __DIR__ . '/../../config/db.php';

$uid = (int)$_SESSION['user_id'];
$action = $_POST['action'] ?? '';

function redirect_with($ok='', $err='') {
  $q = [];
  if ($ok)  $q['ok']  = $ok;
  if ($err) $q['err'] = $err;
  $qs = $q ? ('?'.http_build_query($q)) : '';
  header("Location: ../settings.php$qs");
  exit;
}

try {
  if ($action === 'change_password') {
    $cur = trim($_POST['current_password'] ?? '');
    $new = trim($_POST['new_password'] ?? '');
    $cnf = trim($_POST['confirm_password'] ?? '');

    if (!$cur || !$new || !$cnf) redirect_with('', 'All fields are required.');
    if ($new !== $cnf) redirect_with('', 'New passwords do not match.');
    if (strlen($new) < 6) redirect_with('', 'New password must be at least 6 characters.');

    $s = $pdo->prepare("SELECT password_hash FROM users WHERE id=:id");
    $s->execute([':id'=>$uid]);
    $u = $s->fetch();
    if (!$u || !password_verify($cur, $u['password_hash'])) redirect_with('', 'Current password is incorrect.');

    $hash = password_hash($new, PASSWORD_DEFAULT);
    $u2 = $pdo->prepare("UPDATE users SET password_hash=:h WHERE id=:id");
    $u2->execute([':h'=>$hash, ':id'=>$uid]);

    redirect_with('Password updated successfully.');
  }

  if ($action === 'delete_account') {
    $pwd = $_POST['password'] ?? '';
    $s = $pdo->prepare("SELECT password_hash FROM users WHERE id=:id");
    $s->execute([':id'=>$uid]);
    $u = $s->fetch();
    if (!$u || !password_verify($pwd, $u['password_hash'])) redirect_with('', 'Password is incorrect.');

    // Delete user (applications cascade by FK)
    $pdo->prepare("DELETE FROM users WHERE id=:id")->execute([':id'=>$uid]);

    // Log out fully
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
      $p = session_get_cookie_params();
      setcookie(session_name(), '', time()-42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();

    header('Location: ../login.php');
    exit;
  }

  redirect_with('', 'Unknown action.');
} catch (Throwable $e) {
  redirect_with('', 'Server error.');
}
