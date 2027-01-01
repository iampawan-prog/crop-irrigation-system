<?php
require_once __DIR__ . '/google.php';
$oauth = $_SESSION['google_oauth'] ?? null;
unset($_SESSION['google_oauth']);
if (isset($_GET['error'])) {
    flash('warning', 'Google sign-in was cancelled or could not be completed. You can try again.');
    redirect(basePath() . '/auth/login.php');
}
if (!is_array($oauth) || time() - (int) ($oauth['created'] ?? 0) > 600
    || !isset($_GET['state'], $_GET['code']) || !is_string($_GET['state']) || !is_string($_GET['code'])
    || !hash_equals((string) ($oauth['state'] ?? ''), $_GET['state'])) {
    flash('error', 'Google sign-in expired or could not be validated. Please try again.');
    redirect(basePath() . '/auth/login.php');
}
try {
    googleCompleteLogin($_GET['code'], $oauth);
} catch (Throwable $e) {
    error_log('Google sign-in failed: ' . $e->getMessage());
    flash('error', $e instanceof RuntimeException ? $e->getMessage() : 'Google sign-in failed. Please try again.');
    redirect(basePath() . '/auth/login.php');
}
