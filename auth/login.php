<?php
require_once __DIR__ . '/../includes/auth_core.php';

// Already logged in? go straight to the right dashboard.
if (isLoggedIn()) {
    redirect(roleHome(currentUser()['role']));
}

$errors = [];
$identifier = '';
// A fixed bcrypt hash, verified when the account does not exist, so the response time
// does not reveal whether a username is registered.
const DUMMY_HASH = '$2y$10$TST0gOb0fyEonf29G.REaOUsCoGGPgnaJEWnLqmx1dmXf0b1X27BK';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $identifier = trim((string) ($_POST['identifier'] ?? ''));
    $password   = (string) ($_POST['password'] ?? '');

    if ($identifier === '' || $password === '') {
        $errors[] = 'Please enter your username or email and your password.';
    } else {
        $pdo = getDB();
        if (mt_rand(1, 50) === 1) {
            purgeOldAttempts($pdo);
        }

        $stmt = $pdo->prepare(
            'SELECT user_id, username, password_hash, role, is_active, password_login_enabled FROM users
             WHERE username = ? OR email = ? ORDER BY (username = ?) DESC LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier, $identifier]);
        $user = $stmt->fetch();

        $hash = $user['password_hash'] ?? DUMMY_HASH;
        $passwordOk = password_verify($password, $hash) && $user && (int) $user['password_login_enabled'] === 1;

        if (!$passwordOk) {
            $errors[] = $user && (int) $user['password_login_enabled'] === 0
                ? 'This account uses Google sign-in. Continue with Google to access it.'
                : 'Invalid username/email or password.';
        } elseif ((int) $user['is_active'] !== 1) {
            // Only revealed after the correct password was given.
            $errors[] = 'This account has been deactivated. Please contact the administrator.';
        } else {
            $wanted = $_SESSION['redirect_after_login'] ?? null;
            loginUser($pdo, $user);

            $target = safeRedirectPath(is_string($wanted) ? $wanted : null);
            if ($target !== null) {
                // Only honour a saved deep link that belongs to this user's own area.
                $inFarmerArea = strncmp($target, basePath() . '/farmer/', strlen(basePath() . '/farmer/')) === 0;
                if (($user['role'] === 'farmer') !== $inFarmerArea) {
                    $target = null;
                }
            }
            redirect($target ?? roleHome($user['role']));
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Log in &middot; <?= h(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Zilla+Slab:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap login-page">
  <section class="login-story" aria-label="Smart farming">
    <span class="login-story-brand"><i class="bi bi-flower1" aria-hidden="true"></i><span><strong>Harvest Ledger</strong><small>Crop &amp; Irrigation Management System</small></span></span>
    <p class="login-story-tagline">Smart farming, better tomorrow.</p>
    <div class="login-story-copy"><i class="bi bi-cloud-sun" aria-hidden="true"></i><span>Plan your crops, manage irrigation, and keep your farm moving forward.</span></div>
  </section>
  <div class="auth-card login-card">
    <div class="login-card-mark"><i class="bi bi-flower1" aria-hidden="true"></i></div>
    <div class="text-center mb-4"><h1>Welcome back</h1><p>Log in to manage your crops and irrigation.</p></div>

    <?php renderFlashMessages(); ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger py-2 small">
        <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
      <?= csrfField() ?>
      <div class="mb-3">
        <label for="identifier" class="form-label">Username or email</label>
        <div class="login-input-wrap"><i class="bi bi-person" aria-hidden="true"></i><input type="text" class="form-control" id="identifier" name="identifier" required autofocus
               maxlength="100" autocomplete="username" value="<?= h($identifier) ?>">
        </div>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <div class="login-input-wrap"><i class="bi bi-lock" aria-hidden="true"></i><input type="password" class="form-control" id="password" name="password" required autocomplete="current-password"><button type="button" class="login-password-toggle" aria-label="Show password"><i class="bi bi-eye" aria-hidden="true"></i></button></div>
      </div>
      <button type="submit" class="btn btn-primary w-100">Log in</button>
    </form>

    <div class="text-center small my-3"><a href="<?= basePath() ?>/auth/forgot-password.php">Forgot password?</a></div>
    <div class="auth-divider"><span>or</span></div>
    <a class="btn btn-google w-100" href="<?= basePath() ?>/auth/google-login.php">
      <svg aria-hidden="true" viewBox="0 0 48 48" width="20" height="20"><path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5z"/><path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.73 7.18l7.26 5.63c4.24-3.92 7.51-9.71 7.51-17.28z"/><path fill="#FBBC05" d="M10.54 28.59A14.4 14.4 0 0 1 9.75 24c0-1.59.28-3.13.78-4.59l-7.98-6.19A23.95 23.95 0 0 0 0 24c0 3.87.93 7.54 2.56 10.78l7.98-6.19z"/><path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.91-5.78l-7.26-5.63c-2.01 1.35-4.59 2.16-8.65 2.16-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 43.62 14.62 48 24 48z"/></svg>
      <span>Continue with Google</span>
    </a>

    <p class="text-center small mt-4 mb-0">
      New farmer? <a href="<?= basePath() ?>/auth/register.php">Create an account</a>
    </p>
  </div>
</div>
<script>document.querySelector('.login-password-toggle')?.addEventListener('click',function(){const p=document.getElementById('password');const show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-label',show?'Hide password':'Show password');this.innerHTML='<i class="bi '+(show?'bi-eye-slash':'bi-eye')+'" aria-hidden="true"></i>';});</script>
</body>
</html>
