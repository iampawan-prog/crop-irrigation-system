<?php
/**
 * CSRF protection. csrfField() prints the hidden token inside a form;
 * csrfVerifyOrFail() rejects any POST whose token does not match the session.
 * Protected pages are verified automatically from includes/auth.php.
 */

function csrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrfRotate(): void
{
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function csrfValid(): bool
{
    $sent = $_POST['csrf_token'] ?? '';
    return is_string($sent) && !empty($_SESSION['csrf_token'])
        && hash_equals($_SESSION['csrf_token'], $sent);
}

function csrfVerifyOrFail(): void
{
    if (csrfValid()) {
        return;
    }
    http_response_code(419);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Request rejected</title>'
       . '<meta name="viewport" content="width=device-width, initial-scale=1"></head>'
       . '<body style="font-family:Arial,sans-serif;max-width:520px;margin:12vh auto;padding:0 1rem;color:#24291F;">'
       . '<h2>Request rejected</h2>'
       . '<p>The form was invalid or your session expired, so nothing was changed. '
       . 'Please go back, reload the page and try again.</p>'
       . '<p><a href="' . htmlspecialchars(basePath(), ENT_QUOTES, 'UTF-8') . '/index.php">Back to the application</a></p>'
       . '</body></html>';
    exit;
}
