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
            'SELECT user_id, username, password_hash, role, is_active FROM users
             WHERE username = ? OR email = ? ORDER BY (username = ?) DESC LIMIT 1'
        );
        $stmt->execute([$identifier, $identifier, $identifier]);
        $user = $stmt->fetch();

        $hash = $user['password_hash'] ?? DUMMY_HASH;
        $passwordOk = password_verify($password, $hash) && $user;

        if (!$passwordOk) {
            $errors[] = 'Invalid username/email or password.';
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

    <p class="text-center small mt-4 mb-0">
      New farmer? <a href="<?= basePath() ?>/auth/register.php">Create an account</a>
    </p>
  </div>
</div>
<script>document.querySelector('.login-password-toggle')?.addEventListener('click',function(){const p=document.getElementById('password');const show=p.type==='password';p.type=show?'text':'password';this.setAttribute('aria-label',show?'Hide password':'Show password');this.innerHTML='<i class="bi '+(show?'bi-eye-slash':'bi-eye')+'" aria-hidden="true"></i>';});</script>
</body>
</html>
