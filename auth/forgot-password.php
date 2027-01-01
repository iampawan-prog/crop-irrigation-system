<?php
require_once __DIR__ . '/../includes/auth_core.php';
require_once __DIR__ . '/../config/auth.php';
if (isLoggedIn()) { redirect(roleHome(currentUser()['role'])); }
$errors = [];
$email = '';
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        $errors[] = 'Enter a valid email address.';
    } else {
        $pdo = getDB();
        $q = $pdo->prepare('SELECT user_id, password_login_enabled FROM users WHERE email = ? AND is_active = 1 LIMIT 1');
        $q->execute([$email]);
        $user = $q->fetch();
        if ($user && (int) $user['password_login_enabled'] === 0) {
            $message = 'This account was created with Google. Continue with Google on the login page to sign in.';
        } else {
            $recent = $pdo->prepare('SELECT COUNT(*) FROM password_reset_tokens WHERE (email = ? OR request_ip = ?) AND created_at > (NOW() - INTERVAL 1 HOUR)');
            $recent->execute([$email, clientIp()]);
            if ($user && (int) $recent->fetchColumn() < 5) {
                $token = bin2hex(random_bytes(32));
                $pdo->prepare('UPDATE password_reset_tokens SET consumed_at = NOW() WHERE user_id = ? AND consumed_at IS NULL')->execute([$user['user_id']]);
                $pdo->prepare('INSERT INTO password_reset_tokens (user_id, email, token_hash, request_ip, expires_at) VALUES (?, ?, ?, ?, DATE_ADD(NOW(), INTERVAL 30 MINUTE))')
                    ->execute([$user['user_id'], $email, hash('sha256', $token), clientIp()]);
                $link = rtrim(authSetting('APP_BASE_URL', 'http://localhost' . basePath()), '/') . '/auth/reset-password.php?token=' . rawurlencode($token);
                $from = authSetting('SMTP_FROM', 'no-reply@localhost');
                $subject = 'Reset your Crop Management System password';
                $body = "A password reset was requested for your account.\r\n\r\nOpen this link within 30 minutes to choose a new password:\r\n{$link}\r\n\r\nIf you did not request this, you can ignore this email.";
                $headers = "From: " . str_replace(["\r", "\n"], '', $from) . "\r\nContent-Type: text/plain; charset=UTF-8";
                if (!@mail($email, $subject, $body, $headers)) {
                    error_log('Password reset email could not be sent for user_id ' . (int) $user['user_id']);
                }
            }
            $message = 'If a password-enabled farmer account exists for this address, a reset link will be sent shortly.';
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Forgot password &middot; <?= h(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet"></head><body><div class="auth-wrap"><main class="auth-card wide"><div class="text-center mb-4"><span class="brand-mark">Harvest Ledger</span><h1 class="h3 mt-3">Forgot password?</h1><p>Enter the email address linked to your farmer account.</p></div>
<?php if ($message !== ''): ?><div class="alert alert-info small"><?= h($message) ?></div><?php endif; ?>
<?php if ($errors): ?><div class="alert alert-danger small"><?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
<form method="post" novalidate><?= csrfField() ?><div class="mb-3"><label class="form-label" for="email">Email address</label><input class="form-control" type="email" id="email" name="email" maxlength="100" autocomplete="email" required value="<?= h($email) ?>"></div><button class="btn btn-primary w-100" type="submit">Send reset link</button></form><p class="text-center small mt-4 mb-0"><a href="<?= basePath() ?>/auth/login.php">Back to log in</a></p></main></div></body></html>
