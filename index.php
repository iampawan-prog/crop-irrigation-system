<?php
session_start();
require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/functions.php';

if (!empty($_SESSION['user_id'])) {
    redirect(basePath() . '/dashboard/index.php');
} else {
    redirect(basePath() . '/auth/login.php');
}
