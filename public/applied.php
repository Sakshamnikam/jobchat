<?php
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';

$uid = (int)$_SESSION['user_id'];

try {
    $sql = "SELECT a.job_id, a.applied_at, a.status,
                   j.title, j.company, j.location, j.is_remote, j.job_type,
                   j.min_experience, j.salary_min, j.salary_max, j.skills, j.description
            FROM applications a
            JOIN jobs j ON j.id = a.job_id
            WHERE a.user_id = :uid
              AND a.status IN ('pending','accepted')
            ORDER BY a.applied_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid' => $uid]);
    $apps = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) {
    // If anything goes wrong, still render the page
    $apps = [];
}
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1" />
  <title>Applied Jobs — YogyaHire</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="assets/styles.css" rel="stylesheet">
  <meta http-equiv="Cache-Control" content="no-store, no-cache, must-revalidate, max-age=0">
  <meta http-equiv="Pragma" content="no-cache">
  <meta http-equiv="Expires" content="0">
</head>
<body>
<nav class="navbar navbar-light bg-white shadow-sm px-3">
  <a href="index.php" class="navbar-brand d-flex align-items-center">
    <img src="assets/logo.png" alt="YogyaHire" height="40" class="me-2">
  </a>
  <div class="ms-auto d-flex align-items-center gap-2">
    <a href="applied.php" class="btn btn-sm btn-primary">Applied Jobs</a>
    <a href="settings.php" class="btn btn-sm btn-outline-secondary">Settings</a>
    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
  </div>
</nav>

<div class="container py-4">
  <div class="panel">
    <div class="d-flex justify-content-between align-items-center">
      <h5 class="mb-0">Applied Jobs</h5>
      <small class="text-secondary"><?= count($apps) ?> application(s)</small>
    </div>

    <div class="pt-3 jobs-grid">
      <?php if (!$apps): ?>
        <p class="jobs-empty">You haven’t applied to any jobs yet.</p>
      <?php else: foreach ($apps as $j):
        $status = $j['status'];
        $badge  = $status === 'accepted' ? 'badge-accepted' : 'badge-pending';
      ?>
        <div class="job">
          <div class="job-head">
            <div class="title">
              <?= htmlspecialchars($j['title']) ?>
              <span class="text-secondary">— <?= htmlspecialchars($j['company']) ?></span>
              <span class="<?= $badge ?> ms-2"><?= strtoupper($status) ?></span>
            </div>
            <button class="btn btn-outline-danger btn-sm withdraw-btn" data-job-id="<?= (int)$j['job_id'] ?>">
              Withdraw
            </button>
          </div>

          <div class="meta">
            Location: <?= htmlspecialchars($j['location']) ?> <?= $j['is_remote'] ? '(Remote)' : '' ?>
            • <?= htmlspecialchars($j['job_type']) ?>
            • Req. Exp: <?= (int)$j['min_experience'] ?>+ yrs
          </div>
          <div class="meta">Salary: <?= $j['salary_min'] ?? '-' ?> - <?= $j['salary_max'] ?? '-' ?> INR / month</div>

          <div class="skills">
            <?php foreach (array_filter(array_map('trim', explode(',', $j['skills'] ?? ''))) as $s): ?>
              <span class="badge-skill"><?= htmlspecialchars($s) ?></span>
            <?php endforeach; ?>
          </div>

          <p class="desc"><?= htmlspecialchars($j['description'] ?? '') ?></p>
          <small class="text-secondary">Applied on: <?= htmlspecialchars($j['applied_at']) ?></small>
        </div>
      <?php endforeach; endif; ?>
    </div>
  </div>
</div>

<script>
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.withdraw-btn');
  if (!btn) return;

  const jobId = btn.dataset.jobId;
  btn.disabled = true; btn.textContent = 'Withdrawing...';

  try {
    const res = await fetch('api/apply.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ action: 'withdraw', job_id: jobId })
    });
    const data = await res.json();
    if (data.ok) {
      btn.closest('.job')?.remove();
    } else {
      alert('Failed to withdraw: ' + (data.error || 'Unknown error'));
      btn.disabled = false; btn.textContent = 'Withdraw';
    }
  } catch (err) {
    alert('Network error');
    btn.disabled = false; btn.textContent = 'Withdraw';
  }
});
</script>
</body>
</html>
