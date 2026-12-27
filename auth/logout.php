<?php
require_once __DIR__ . '/../includes/auth_core.php';

// Logging out changes state, so it only works as a POST with a valid CSRF token.
// A plain link or an image tag on another site cannot log anybody out.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(isLoggedIn() ? roleHome(currentUser()['role']) : basePath() . '/auth/login.php');
}
csrfVerifyOrFail();

destroySession('success', 'You have been logged out.');
redirect(basePath() . '/auth/login.php');
