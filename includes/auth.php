<?php
/**
 * Session guard. Included at the very top of every protected page.
 * Redirects unauthenticated visitors to the login page (FR-5).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function isLoggedIn(): bool
{
    return !empty($_SESSION['user_id']);
}

function requireLogin(): void
{
    if (!isLoggedIn()) {
        // Preserve where the user was headed so we can send them back after login.
        $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        redirect(basePath() . '/auth/login.php');
    }
}

requireLogin();
