<?php
// process-scan.php - Start URL scan session cleanly
session_start();
if (!isset($_SESSION['email'])) {
    header("Location: index.php");
    exit();
}

// Clear stale upload scan state so URL scans never show old upload logs or results
unset(
    $_SESSION['upload_mode'],
    $_SESSION['upload_scan_id'],
    $_SESSION['upload_files'],
    $_SESSION['upload_target_label'],
    $_SESSION['upload_scan_logs'],
    $_SESSION['scan_results'],
    $_SESSION['scan_session_cookie']
);

$sessionCookie = trim((string)($_POST['session_cookie'] ?? ''));
if ($sessionCookie !== '' && stripos($sessionCookie, 'JSESSIONID=') === false && strpos($sessionCookie, '=') === false) {
    $sessionCookie = 'JSESSIONID=' . $sessionCookie;
}

$_SESSION['scan_kind'] = 'url';
$_SESSION['target_url'] = trim($_POST['target_url'] ?? '');
$_SESSION['scan_type'] = $_POST['scan_type'] ?? 'quick';
$_SESSION['modules'] = $_POST['modules'] ?? [];
$_SESSION['scan_session_cookie'] = $sessionCookie;

header("Location: scan-progress.php");
exit();
