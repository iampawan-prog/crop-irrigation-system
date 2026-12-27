<?php
require_once __DIR__ . '/includes/auth_core.php';

if (isLoggedIn()) {
    redirect(roleHome(currentUser()['role']));
}
redirect(basePath() . '/auth/login.php');
