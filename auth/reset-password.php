<?php
require_once __DIR__ . '/../includes/auth_core.php';
header('Cache-Control: no-store, max-age=0');
header('Referrer-Policy: no-referrer');
if (isLoggedIn()) { redirect(roleHome(currentUser()['role'])); }
$token = is_string($_GET['token'] ?? null) ? $_GET['token'] : (is_string($_POST['token'] ?? null) ? $_POST['token'] : '');
$errors = [];
$valid = preg_match('/^[a-f0-9]{64}$/', $token) === 1;
$userId = null;
if ($valid) {
    $q = getDB()->prepare('SELECT t.user_id FROM password_reset_tokens t JOIN users u ON u.user_id = t.user_id WHERE t.token_hash = ? AND t.consumed_at IS NULL AND t.expires_at > NOW() AND u.is_active = 1 AND u.password_login_enabled = 1 LIMIT 1');
    $q->execute([hash('sha256', $token)]);
    $userId = $q->fetchColumn();
    $valid = $userId !== false;
}
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    if (!$valid) { $errors[] = 'This reset link is invalid, expired, or already used. Request a new link.'; }
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');
    if (strlen($password) < 10 || strlen($password) > 72 || !preg_match('/[A-Za-z]/', $password) || !preg_match('/[0-9]/', $password)) {
        $errors[] = 'Use 10 to 72 characters, including at least one letter and one number.';
    }
    if ($password !== $confirm) { $errors[] = 'Password and confirmation do not match.'; }
    if (!$errors) {
        $pdo = getDB();
        try {
            $pdo->beginTransaction();
            $q = $pdo->prepare('SELECT user_id FROM password_reset_tokens WHERE token_hash = ? AND user_id = ? AND consumed_at IS NULL AND expires_at > NOW() FOR UPDATE');
            $q->execute([hash('sha256', $token), $userId]);
            if (!$q->fetchColumn()) { throw new RuntimeException('This reset link is invalid, expired, or already used. Request a new link.'); }
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ? AND is_active = 1')->execute([password_hash($password, PASSWORD_DEFAULT), $userId]);
            $pdo->prepare('UPDATE password_reset_tokens SET consumed_at = NOW() WHERE token_hash = ?')->execute([hash('sha256', $token)]);
            $pdo->commit();
            flash('success', 'Your password has been changed. You can now log in.');
            redirect(basePath() . '/auth/login.php');
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) { $pdo->rollBack(); }
            $errors[] = $e instanceof RuntimeException ? $e->getMessage() : 'Could not update the password. Please request a fresh reset link.';
        }
    }
}
?>
<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Reset password &middot; <?= h(APP_NAME) ?></title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet"></head><body><div class="auth-wrap"><main class="auth-card wide"><div class="text-center mb-4"><span class="brand-mark">Harvest Ledger</span><h1 class="h3 mt-3">Choose a new password</h1></div>
<?php if ($errors): ?><div class="alert alert-danger small"><?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?></div><?php endif; ?>
<?php if ($valid): ?><form method="post" novalidate><?= csrfField() ?><input type="hidden" name="token" value="<?= h($token) ?>"><div class="mb-3"><label class="form-label" for="password">New password</label><input class="form-control" type="password" id="password" name="password" minlength="10" maxlength="72" autocomplete="new-password" required><div class="form-text">10 to 72 characters, with at least one letter and one number.</div></div><div class="mb-3"><label class="form-label" for="confirm_password">Confirm new password</label><input class="form-control" type="password" id="confirm_password" name="confirm_password" minlength="10" maxlength="72" autocomplete="new-password" required></div><button class="btn btn-primary w-100" type="submit">Update password</button></form><?php else: ?><div class="alert alert-warning small">This reset link is invalid, expired, or already used. <a href="<?= basePath() ?>/auth/forgot-password.php">Request a new link</a>.</div><?php endif; ?>
<p class="text-center small mt-4 mb-0"><a href="<?= basePath() ?>/auth/login.php">Back to log in</a></p></main></div></body></html>
