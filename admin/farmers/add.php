<?php
$requiredRole = 'admin';
require_once __DIR__ . '/../../includes/auth.php';
require_once __DIR__ . '/../../includes/farmer.php';

$pdo = getDB();
$values = ['full_name' => '', 'email' => '', 'username' => ''];
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $values['full_name'] = trim((string) ($_POST['full_name'] ?? ''));
    $values['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));
    $values['username'] = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm_password'] ?? '');

    if (!validFullName($values['full_name'])) {
        $errors[] = 'Enter a full name (letters only, 2 to 100 characters).';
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
        $duplicateCheck = $pdo->prepare(
            'SELECT username = ? AS same_user, email = ? AS same_email
             FROM users WHERE username = ? OR email = ?'
        );
        $duplicateCheck->execute([$values['username'], $values['email'], $values['username'], $values['email']]);
        foreach ($duplicateCheck->fetchAll() as $row) {
            if ($row['same_user']) {
                $errors[] = 'That username is already taken.';
            }
            if ($row['same_email']) {
                $errors[] = 'An account with this email already exists.';
            }
        }
        $errors = array_values(array_unique($errors));
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            $insertUser = $pdo->prepare(
                "INSERT INTO users (username, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, 'farmer', 1)"
            );
            $insertUser->execute([
                $values['username'],
                $values['email'],
                password_hash($password, PASSWORD_DEFAULT),
            ]);
            $farmerId = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO farmer_profiles (user_id, full_name) VALUES (?, ?)')
                ->execute([$farmerId, $values['full_name']]);
            $pdo->commit();

            flash('success', 'Farmer account created.');
            redirect(basePath() . '/admin/farmers/index.php');
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            if ($e->getCode() === '23000') {
                $errors[] = 'That username or email is already registered.';
            } else {
                error_log('Admin farmer creation failed: ' . $e->getMessage());
                $errors[] = 'Could not create the farmer account. Please try again.';
            }
        }
    }
}

$pageTitle = 'Add Farmer';
$activeNav = 'farmers';
include __DIR__ . '/../../includes/header.php';
?>

<a href="index.php" class="text-decoration-none text-muted small"><i class="bi bi-arrow-left"></i> Back to farmers</a>

<div class="row justify-content-center mt-2">
  <div class="col-lg-8">
    <div class="card">
      <div class="card-header"><i class="bi bi-person-plus me-1"></i> Create a farmer account</div>
      <div class="card-body">
        <?php if ($errors): ?>
          <div class="alert alert-danger py-2 small" role="alert">
            <?php foreach ($errors as $error): ?><div><?= h($error) ?></div><?php endforeach; ?>
          </div>
        <?php endif; ?>

        <form method="post" action="" novalidate>
          <?= csrfField() ?>
          <div class="row g-3">
            <div class="col-md-6">
              <label for="full_name" class="form-label">Full name *</label>
              <input type="text" id="full_name" name="full_name" class="form-control" required maxlength="100"
                     autocomplete="name" value="<?= h($values['full_name']) ?>">
            </div>
            <div class="col-md-6">
              <label for="username" class="form-label">Username *</label>
              <input type="text" id="username" name="username" class="form-control" required maxlength="30"
                     autocomplete="username" value="<?= h($values['username']) ?>">
              <div class="form-text">3-30 characters; letters, numbers, and underscores.</div>
            </div>
            <div class="col-12">
              <label for="email" class="form-label">Email address *</label>
              <input type="email" id="email" name="email" class="form-control" required maxlength="100"
                     autocomplete="email" value="<?= h($values['email']) ?>">
            </div>
            <div class="col-md-6">
              <label for="password" class="form-label">Temporary password *</label>
              <input type="password" id="password" name="password" class="form-control" required minlength="8"
                     maxlength="72" autocomplete="new-password">
              <div class="form-text">At least 8 characters with a letter and a number.</div>
            </div>
            <div class="col-md-6">
              <label for="confirm_password" class="form-label">Confirm password *</label>
              <input type="password" id="confirm_password" name="confirm_password" class="form-control" required
                     minlength="8" maxlength="72" autocomplete="new-password">
            </div>
          </div>
          <div class="mt-4 d-flex gap-2">
            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Create farmer</button>
            <a href="index.php" class="btn btn-outline-secondary">Cancel</a>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
