<?php
/**
 * public/auth.php
 *
 * Usage on normal user pages (index.php, applied.php, settings.php):
 *   require_once __DIR__ . '/auth.php';
 *
 * Usage on admin-only pages (admin.php):
 *   $REQUIRE_ADMIN = true;
 *   require_once __DIR__ . '/auth.php';
 */

//// 1) Start session exactly once
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

//// 2) Strong no-cache (prevents back/forward cache after logout)
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Cache-Control: post-check=0, pre-check=0', false);
header('Pragma: no-cache');
header('Expires: Sat, 26 Jul 1997 05:00:00 GMT');

//// 3) Must be logged in
if (empty($_SESSION['user_id'])) {
    header('Location: login.php');
    exit;
}

//// 4) Optional: admin enforcement
// If the including page sets $REQUIRE_ADMIN = true before requiring this file,
// we verify the current session has admin role/flag.
if (!empty($REQUIRE_ADMIN)) {
    $role    = $_SESSION['role']    ?? 'user';
    $isAdmin = ($_SESSION['is_admin'] ?? 0) == 1 || $role === 'admin';
    if (!$isAdmin) {
        // redirect to admin login if not an admin
        header('Location: login_admin.php');
        exit;
    }
}
