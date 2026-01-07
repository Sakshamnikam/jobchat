<?php
$REQUIRE_ADMIN = true;
require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/../config/db.php';
$role = $_SESSION['role'] ?? '';
$isAdmin = $role === 'admin' || (!empty($_SESSION['is_admin']) && (int)$_SESSION['is_admin'] === 1);
if (!isset($_SESSION['user_id']) || !$isAdmin) { header('Location: login_admin.php'); exit; }

require_once __DIR__ . '/../config/db.php';

// All pending/accepted applications with user + job info
$sql = "SELECT a.user_id, a.job_id, a.status, a.applied_at,
               u.name AS user_name, u.email AS user_email,
               j.title, j.company, j.location
        FROM applications a
        JOIN users u ON u.id = a.user_id
        JOIN jobs  j ON j.id = a.job_id
        WHERE a.status IN ('pending','accepted')
        ORDER BY a.applied_at DESC";
$rows = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);
?>
<!doctype html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin — Applications</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="assets/styles.css" rel="stylesheet">
</head>
<body>
<nav class="navbar navbar-light bg-white shadow-sm px-3">
  <span class="navbar-brand h5 mb-0">Admin — YogyaHire</span>
  <div class="ms-auto d-flex align-items-center gap-2">
    <a href="index.php" class="btn btn-sm btn-outline-secondary">User App</a>
    <a href="logout.php" class="btn btn-sm btn-outline-secondary">Logout</a>
  </div>
</nav>

<div class="container py-4">
  <div class="panel">
    <h5 class="mb-3">Applications</h5>
    <div class="table-responsive">
      <table class="table align-middle">
        <thead>
          <tr>
            <th>When</th>
            <th>User</th>
            <th>Email</th>
            <th>Job</th>
            <th>Company</th>
            <th>Location</th>
            <th>Status</th>
            <th>Action</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r):
          $badge = $r['status']==='accepted' ? 'badge-accepted' : 'badge-pending'; ?>
          <tr>
            <td><?= htmlspecialchars($r['applied_at']) ?></td>
            <td><?= htmlspecialchars($r['user_name']) ?></td>
            <td><?= htmlspecialchars($r['user_email']) ?></td>
            <td><?= htmlspecialchars($r['title']) ?></td>
            <td><?= htmlspecialchars($r['company']) ?></td>
            <td><?= htmlspecialchars($r['location']) ?></td>
            <td><span class="<?= $badge ?>"><?= strtoupper($r['status']) ?></span></td>
            <td>
              <?php if ($r['status'] === 'pending'): ?>
                <button class="btn btn-sm btn-success accept-btn"
                        data-user-id="<?= (int)$r['user_id'] ?>"
                        data-job-id="<?= (int)$r['job_id'] ?>">Accept</button>
              <?php else: ?>
                <span class="text-muted">—</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
document.addEventListener('click', async (e) => {
  const btn = e.target.closest('.accept-btn');
  if (!btn) return;
  const uid = btn.dataset.userId;
  const jid = btn.dataset.jobId;

  btn.disabled = true; btn.textContent = 'Accepting...';

  try {
    const res = await fetch('api/apply.php', {
      method: 'POST',
      headers: {'Content-Type':'application/json'},
      body: JSON.stringify({ action: 'admin_accept', user_id: uid, job_id: jid })
    });
    const data = await res.json();
    if (data.ok) {
      const row = btn.closest('tr');
      row.querySelector('td:nth-child(7)').innerHTML = '<span class="badge-accepted">ACCEPTED</span>';
      btn.remove();
    } else {
      alert('Failed to accept: ' + (data.error || 'Unknown error'));
      btn.disabled = false; btn.textContent = 'Accept';
    }
  } catch (err) {
    alert('Network error');
    btn.disabled = false; btn.textContent = 'Accept';
  }
});
</script>
</body>
</html>
