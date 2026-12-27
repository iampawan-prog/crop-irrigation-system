<?php
/**
 * Secure session bootstrap. Every entry point (protected pages, login,
 * register, logout) starts its session through this one function.
 */

const SESSION_IDLE_TIMEOUT = 3600; // seconds of inactivity before auto logout (60 min)

function startSecureSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
          || (($_SERVER['SERVER_PORT'] ?? '') === '443');

    ini_set('session.use_strict_mode', '1');   // refuse session ids the server did not create
    ini_set('session.use_only_cookies', '1');  // never accept session ids from the URL
    ini_set('session.use_trans_sid', '0');

    session_name('CIS_SESSID');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => basePath() . '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();

    $now = time();
    if (isset($_SESSION['last_activity']) && ($now - $_SESSION['last_activity']) > SESSION_IDLE_TIMEOUT) {
        $_SESSION = [];
        session_regenerate_id(true);
        $_SESSION['flash'][] = ['type' => 'warning', 'message' => 'You were logged out after a period of inactivity. Please log in again.'];
    }
    $_SESSION['last_activity'] = $now;
}
