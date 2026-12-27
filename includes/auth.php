<?php
/**
 * Access guard. Included at the very top of every protected page.
 *
 *  - Visitors who are not logged in are sent to the login page.
 *  - The page's required role comes from $requiredRole, set BEFORE this file
 *    is included. When it is not set the page is admin-only. This makes every
 *    original admin page safe by default (fail closed) once farmers exist.
 *  - Deactivated accounts and wrong-role visitors are turned away here, on the
 *    server, regardless of which links the interface shows.
 *  - Every POST request on a protected page must carry a valid CSRF token.
 */

require_once __DIR__ . '/auth_core.php';

function requireAccess(string $role): void
{
    $user = currentUser();

    if ($user === null || (int) $user['is_active'] !== 1) {
        if (!empty($_SESSION['user_id'])) {
            destroySession('error', 'Your session has ended or your account is inactive. Please log in again.');
        }
        // Remember where the visitor was heading (GET only, same-site paths only).
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $_SESSION['redirect_after_login'] = $_SERVER['REQUEST_URI'] ?? null;
        }
        redirect(basePath() . '/auth/login.php');
    }

    if ($user['role'] !== $role) {
        if (!in_array($user['role'], ['admin', 'farmer'], true)) {
            destroySession('error', 'Unknown account type.');
            redirect(basePath() . '/auth/login.php');
        }
        flash('error', 'You do not have permission to open that page.');
        redirect(roleHome($user['role']));
    }
}

function denyAdminOperationalAccess(): void
{
    if (!isAdmin()) {
        return;
    }

    http_response_code(403);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Forbidden: operational farm records are managed in the farmer portal.');
}

$requiredRole = (isset($requiredRole) && in_array($requiredRole, ['admin', 'farmer'], true)) ? $requiredRole : 'admin';
requireAccess($requiredRole);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    csrfVerifyOrFail();
}
