<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}
?>

<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>YogyaHire — Minimal</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">

</head>
<body>
<nav class="navbar navbar-light bg-white shadow-sm px-3 fixed-top">
  <a href="index.php" class="navbar-brand d-flex align-items-center">
    <img src="assets/logo.png" alt="YogyaHire Logo" height="45" class="me-2">
    <!-- <span class="fw-bold text-dark">YogyaHire</span> -->
  </a>

  <div class="ms-auto d-flex align-items-center gap-3">
    <a href="applied.php" class="btn btn-sm btn-outline-primary">Applied Jobs</a>
    <a href="settings.php" class="btn btn-sm btn-outline-warning">Settings</a>
    <span class="text-secondary small">Hi, <?= htmlspecialchars($_SESSION['name'] ?? 'User') ?></span>
    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
  </div>
</nav>

       
<div class="container py-4">
  <!-- Chat panel (top) -->
   <br></br>
   <br></br>
  <div class="panel mb-4">

    <div class="d-flex justify-content-between align-items-center mb-2">
      <h5 class="mb-0">Chat</h5>
      <button id="showall-btn" class="btn btn-sm btn-outline-success me-2">Show All Jobs</button>
      <button id="restart-btn" class="btn btn-sm btn-outline-secondary">Restart</button>
    </div>
    <div id="chat-window"><!-- messages + buttons render here --></div>
  </div>

  <!-- Jobs list (bottom) -->
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Matched Jobs</h5>
      <small class="text-secondary">Choose options to see matches</small>
    </div>
    <div id="jobs" class="pt-3 jobs-grid"></div>
  </div>
</div>

<script src="assets/chat.js"></script>
</body>
</html>
