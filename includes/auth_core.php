<?php
/**
 * Authentication core: current user lookup, login/logout helpers, role homes.
 * Used by protected pages (via auth.php) and by the public login/register pages.
 */

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/csrf.php';
require_once __DIR__ . '/throttle.php';

startSecureSession();

/** Where each role lands after login. */
function roleHome(string $role): string
{
    return basePath() . ($role === 'farmer' ? '/farmer/dashboard.php' : '/dashboard/index.php');
}

/**
 * Load the logged-in user from the database on every request, so a role change
 * or deactivation takes effect immediately. Returns null when nobody is logged in.
 */
function currentUser(bool $refresh = false): ?array
{
    static $user = false;
    if ($refresh) {
        $user = false;
    }
    if ($user !== false) {
        return $user;
    }
    $user = null;
    if (empty($_SESSION['user_id'])) {
        return null;
    }
    try {
        $stmt = getDB()->prepare(
            'SELECT u.user_id, u.username, u.email, u.profile_photo, u.role, u.is_active,
                    COALESCE(p.full_name, u.username) AS display_name
             FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id
             WHERE u.user_id = ? LIMIT 1'
        );
        $stmt->execute([$_SESSION['user_id']]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('currentUser failed: ' . $e->getMessage());
        die('The database is not up to date. Please import database/migrations/001_farmer_portal.sql '
          . '(see README) and reload this page.');
    }
    $user = $row ?: null;
    return $user;
}

function isLoggedIn(): bool
{
    $u = currentUser();
    return $u !== null && (int) $u['is_active'] === 1;
}

function isAdmin(): bool  { $u = currentUser(); return $u && $u['role'] === 'admin'; }
function isFarmer(): bool { $u = currentUser(); return $u && $u['role'] === 'farmer'; }

/** Start an authenticated session for a verified user row. */
function loginUser(PDO $pdo, array $user): void
{
    session_regenerate_id(true);               // prevents session fixation
    $_SESSION = ['user_id' => (int) $user['user_id'], 'last_activity' => time()];
    csrfRotate();
    $pdo->prepare('UPDATE users SET last_login_at = NOW() WHERE user_id = ?')->execute([$user['user_id']]);
    currentUser(true);
}

/** End the session completely and leave a one-time message for the login page. */
function destroySession(?string $flashType = null, ?string $message = null): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
    startSecureSession();
    session_regenerate_id(true);
    if ($flashType && $message) {
        flash($flashType, $message);
    }
    currentUser(true);
}
