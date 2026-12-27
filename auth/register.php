<?php
require_once __DIR__ . '/../includes/auth_core.php';
require_once __DIR__ . '/../includes/farmer.php';

if (isLoggedIn()) {
    redirect(roleHome(currentUser()['role']));
}

$errors = [];
$values = ['full_name' => '', 'email' => '', 'username' => ''];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrfVerifyOrFail();
    $pdo = getDB();

    $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $values['email']     = strtolower(trim((string) ($_POST['email'] ?? '')));
    $values['username']  = trim((string) ($_POST['username'] ?? ''));
    $password            = (string) ($_POST['password'] ?? '');
    $confirm             = (string) ($_POST['confirm_password'] ?? '');

    // Honeypot: real people never see or fill this field.
    if (trim((string) ($_POST['website'] ?? '')) !== '') {
        redirect(basePath() . '/auth/login.php');
    }

    if (isRegisterThrottled($pdo)) {
        $errors[] = 'Too many registrations from this connection. Please try again later.';
    } else {
        if (!validFullName($values['full_name'])) {
            $errors[] = 'Enter your full name (letters only, 2 to 100 characters).';
        }
        if ($values['email'] === '' || strlen($values['email']) > 100 || !filter_var($values['email'], FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Enter a valid email address.';
        }
        if (!validUsername($values['username'])) {
            $errors[] = 'Username must be 3 to 30 characters: start with a letter, then letters, numbers or underscore.';
        } elseif (reservedUsername($values['username'])) {
            $errors[] = 'That username is reserved. Please choose another.';
        }
        if ($problem = passwordProblem($password)) {
            $errors[] = $problem;
        } elseif ($password !== $confirm) {
            $errors[] = 'Password and confirmation do not match.';
        }

        if (!$errors) {
            $chk = $pdo->prepare('SELECT username = ? AS same_user, email = ? AS same_email FROM users WHERE username = ? OR email = ?');
            $chk->execute([$values['username'], $values['email'], $values['username'], $values['email']]);
            foreach ($chk->fetchAll() as $row) {
                if ($row['same_user'])  { $errors['u'] = 'That username is already taken.'; }
                if ($row['same_email']) { $errors['e'] = 'An account with this email already exists.'; }
            }
            $errors = array_values($errors);
        }

        if (!$errors) {
            try {
                $pdo->beginTransaction();
                // The role is fixed here on the server. It is never read from the form.
                $ins = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, is_active) VALUES (?, ?, ?, 'farmer', 1)");
                $ins->execute([$values['username'], $values['email'], password_hash($password, PASSWORD_DEFAULT)]);
                $newId = (int) $pdo->lastInsertId();
                $pdo->prepare('INSERT INTO farmer_profiles (user_id, full_name) VALUES (?, ?)')->execute([$newId, $values['full_name']]);
                $pdo->commit();

                recordAttempt($pdo, 'register', $values['username']);
                loginUser($pdo, ['user_id' => $newId]);
                flash('success', 'Welcome, ' . $values['full_name'] . '! Your account is ready. Add your first crop to get started.');
                redirect(roleHome('farmer'));
            } catch (PDOException $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                if ($e->getCode() === '23000') {      // duplicate key: lost a race with another sign-up
                    $errors[] = 'That username or email is already registered.';
                } else {
                    error_log('Registration failed: ' . $e->getMessage());
                    $errors[] = 'Could not create the account. Please try again.';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Create account &middot; <?= h(APP_NAME) ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link href="https://fonts.googleapis.com/css2?family=Zilla+Slab:wght@600;700&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
  <link href="<?= basePath() ?>/assets/css/style.css" rel="stylesheet">
</head>
<body>
<div class="auth-wrap">
  <div class="auth-card wide">
    <div class="text-center mb-4">
      <span class="brand-mark"><i class="bi bi-flower2 me-1"></i>Harvest Ledger</span><br>
      <small class="text-muted">Create your farmer account</small>
    </div>

    <?php if ($errors): ?>
      <div class="alert alert-danger py-2 small">
        <?php foreach ($errors as $e): ?><div><?= h($e) ?></div><?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" action="" novalidate>
      <?= csrfField() ?>
      <div style="position:absolute;left:-9999px;" aria-hidden="true">
        <label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label>
      </div>
      <div class="mb-3">
        <label for="full_name" class="form-label">Full name</label>
        <input type="text" class="form-control" id="full_name" name="full_name" required maxlength="100"
               autocomplete="name" autofocus value="<?= h($values['full_name']) ?>">
      </div>
      <div class="mb-3">
        <label for="email" class="form-label">Email address</label>
        <input type="email" class="form-control" id="email" name="email" required maxlength="100"
               autocomplete="email" value="<?= h($values['email']) ?>">
      </div>
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username" required maxlength="30"
               autocomplete="username" value="<?= h($values['username']) ?>">
        <div class="form-text">3&ndash;30 characters. Letters, numbers and underscore.</div>
      </div>
      <div class="row g-3 mb-3">
        <div class="col-sm-6">
          <label for="password" class="form-label">Password</label>
          <input type="password" class="form-control" id="password" name="password" required minlength="8" maxlength="72" autocomplete="new-password">
        </div>
        <div class="col-sm-6">
          <label for="confirm_password" class="form-label">Confirm password</label>
          <input type="password" class="form-control" id="confirm_password" name="confirm_password" required minlength="8" maxlength="72" autocomplete="new-password">
        </div>
        <div class="col-12 form-text mt-1">At least 8 characters with a letter and a number.</div>
      </div>
      <button type="submit" class="btn btn-primary w-100">Create account</button>
    </form>

    <p class="text-center small mt-4 mb-0">
      Already registered? <a href="<?= basePath() ?>/auth/login.php">Log in</a>
    </p>
  </div>
</div>
</body>
</html>
