<?php
session_start();
header('Content-Type: application/json');
if (!isset($_SESSION['user_id'])) { http_response_code(401); echo json_encode(['ok'=>false,'error'=>'Unauthorized']); exit; }
require_once __DIR__ . '/../../config/db.php';

try {
  $raw = file_get_contents('php://input');
  $payload = json_decode($raw ?: '[]', true);
  if (!is_array($payload)) $payload = [];

  $action = strtolower(trim((string)($payload['action'] ?? 'apply')));
  $jobId  = (int)($payload['job_id'] ?? 0);
  $uid    = (int)$_SESSION['user_id'];

  if ($action === 'list') {
    $stmt = $pdo->prepare("SELECT job_id FROM applications WHERE user_id=:uid AND status IN ('pending','accepted')");
    $stmt->execute([':uid'=>$uid]);
    $ids = array_map('intval', array_column($stmt->fetchAll(), 'job_id'));
    echo json_encode(['ok'=>true, 'applied_job_ids'=>$ids]); exit;
  }

  if ($action === 'check') {
    if ($jobId <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Invalid job_id']); exit; }
    $stmt = $pdo->prepare("SELECT status FROM applications WHERE user_id=:uid AND job_id=:jid LIMIT 1");
    $stmt->execute([':uid'=>$uid, ':jid'=>$jobId]);
    $row = $stmt->fetch();
    echo json_encode(['ok'=>true, 'status'=>$row['status'] ?? null]); exit;
  }

  if ($action === 'apply') {
    if ($jobId <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Invalid job_id']); exit; }
    $sql = "INSERT INTO applications (user_id, job_id, status, applied_at, withdrawn_at)
            VALUES (:uid, :jid, 'pending', NOW(), NULL)
            ON DUPLICATE KEY UPDATE status='pending', applied_at=NOW(), withdrawn_at=NULL";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid'=>$uid, ':jid'=>$jobId]);
    echo json_encode(['ok'=>true, 'status'=>'pending', 'job_id'=>$jobId]); exit;
  }

  if ($action === 'withdraw') {
    if ($jobId <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Invalid job_id']); exit; }
    $sql = "UPDATE applications SET status='withdrawn', withdrawn_at=NOW() WHERE user_id=:uid AND job_id=:jid";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid'=>$uid, ':jid'=>$jobId]);
    echo json_encode(['ok'=>true, 'status'=>'withdrawn', 'job_id'=>$jobId]); exit;
  }

  if ($action === 'admin_accept') {
    // check admin via role or is_admin
    $who = $pdo->prepare("SELECT role, IFNULL(is_admin,0) AS is_admin FROM users WHERE id=:id");
    $who->execute([':id'=>$uid]);
    $u = $who->fetch();
    $isAdmin = $u && ( ($u['role'] ?? 'user') === 'admin' || (int)$u['is_admin'] === 1 );
    if (!$isAdmin) { http_response_code(403); echo json_encode(['ok'=>false,'error'=>'Forbidden']); exit; }

    if ($jobId <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Invalid job_id']); exit; }
    $targetUserId = (int)($payload['user_id'] ?? 0);
    if ($targetUserId <= 0) { http_response_code(422); echo json_encode(['ok'=>false,'error'=>'Invalid user_id']); exit; }

    $sql = "UPDATE applications SET status='accepted' WHERE user_id=:uid AND job_id=:jid";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':uid'=>$targetUserId, ':jid'=>$jobId]);
    echo json_encode(['ok'=>true, 'status'=>'accepted']); exit;
  }

  http_response_code(400);
  echo json_encode(['ok'=>false,'error'=>'Unknown action']);
} catch (Throwable $e) {
  http_response_code(500);
  echo json_encode(['ok'=>false, 'error'=>'Server error']);
}

