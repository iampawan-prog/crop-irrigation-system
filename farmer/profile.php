<?php
$requiredRole = 'farmer';
require_once __DIR__ . '/../includes/auth.php';      // role check + CSRF check for every POST
require_once __DIR__ . '/../includes/farmer.php';
require_once __DIR__ . '/../includes/nepal_locations.php';

$pdo = getDB();
$uid = farmerId();          // always the logged-in farmer; nothing in the form can change whose profile this is
$locations = nepalLocations();

$loadProfile = function () use ($pdo, $uid): array {
    $q = $pdo->prepare(
        'SELECT u.username, u.email, u.profile_photo, p.full_name, p.phone, p.address, p.municipality, p.district, p.province, p.farm_name
         FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id WHERE u.user_id = ?'
    );
    $q->execute([$uid]);
    return $q->fetch() ?: [];
};

$errors = ['profile' => [], 'account' => [], 'password' => []];
$profile = $loadProfile();
$form = $profile;           // values shown in the forms

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $which = $_POST['form_type'] ?? '';

    // ---------------- 1. personal / farm details ----------------
    if ($which === 'profile') {
        $photoPath = $profile['profile_photo'] ?? null;
        if (!empty($_FILES['profile_photo']['name'])) {
            $f = $_FILES['profile_photo'];
            $types = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
            $mime = ($f['error'] === UPLOAD_ERR_OK && $f['size'] <= 4194304) ? (new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']) : '';
            if (!isset($types[$mime]) || !@getimagesize($f['tmp_name'])) $errors['profile'][] = 'Choose a JPG, PNG, or WebP image under 4 MB.';
            else {
                $dir = __DIR__ . '/../assets/uploads/avatars';
                if (!is_dir($dir)) mkdir($dir, 0755, true);
                $filename = bin2hex(random_bytes(16)) . '.' . $types[$mime];
                if (move_uploaded_file($f['tmp_name'], $dir . '/' . $filename)) $photoPath = 'assets/uploads/avatars/' . $filename;
                else $errors['profile'][] = 'The photo could not be saved.';
            }
        }
        [$errs, $v] = validateProfileInput($_POST);
        $form = array_merge($form, $v);
        $errors['profile'] = array_merge($errors['profile'], $errs);
        if (!$errors['profile']) {
            $pdo->prepare(
                'INSERT INTO farmer_profiles (user_id, full_name, phone, address, municipality, district, province, farm_name)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE full_name = VALUES(full_name), phone = VALUES(phone), address = VALUES(address),
                     municipality = VALUES(municipality), district = VALUES(district), province = VALUES(province),
                     farm_name = VALUES(farm_name)'
            )->execute([$uid, $v['full_name'], $v['phone'] ?: null, $v['address'] ?: null, $v['municipality'] ?: null,
                        $v['district'] ?: null, $v['province'] ?: null, $v['farm_name'] ?: null]);
            $pdo->prepare('UPDATE users SET profile_photo = ? WHERE user_id = ?')->execute([$photoPath, $uid]);
            flash('success', 'Profile updated.');
            redirect(basePath() . '/farmer/profile.php');
        }
    }

    // ---------------- 2. username / email (needs the current password) ----------------
    elseif ($which === 'account') {
        $newUser  = trim((string) ($_POST['username'] ?? ''));
        $newEmail = strtolower(trim((string) ($_POST['email'] ?? '')));
        $current  = (string) ($_POST['current_password'] ?? '');
        $form['username'] = $newUser;
        $form['email'] = $newEmail;
        $errs = [];

        if (!validUsername($newUser)) {
            $errs[] = 'Username must be 3 to 30 characters: start with a letter, then letters, numbers or underscore.';
        } elseif (reservedUsername($newUser) && strcasecmp($newUser, $profile['username']) !== 0) {
            $errs[] = 'That username is reserved. Please choose another.';
        }
        if ($newEmail === '' || strlen($newEmail) > 100 || !filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
            $errs[] = 'Enter a valid email address.';
        }
        if (!$errs) {
            $q = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
            $q->execute([$uid]);
            if (!password_verify($current, (string) $q->fetchColumn())) {
                $errs[] = 'Your current password is incorrect.';
            }
        }
        if (!$errs) {
            $dup = $pdo->prepare('SELECT username = ? AS same_user, email = ? AS same_email FROM users WHERE (username = ? OR email = ?) AND user_id <> ?');
            $dup->execute([$newUser, $newEmail, $newUser, $newEmail, $uid]);
            foreach ($dup->fetchAll() as $row) {
                if ($row['same_user'])  { $errs[] = 'That username is already taken.'; }
                if ($row['same_email']) { $errs[] = 'That email is already used by another account.'; }
            }
        }
        $errors['account'] = array_values(array_unique($errs));
        if (!$errs) {
            try {
                $pdo->prepare('UPDATE users SET username = ?, email = ? WHERE user_id = ?')->execute([$newUser, $newEmail, $uid]);
                flash('success', 'Account details updated.');
                redirect(basePath() . '/farmer/profile.php');
            } catch (PDOException $e) {
                if ($e->getCode() !== '23000') { throw $e; }
                $errors['account'][] = 'That username or email is already in use.';
            }
        }
    }

    // ---------------- 3. password ----------------
    elseif ($which === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new     = (string) ($_POST['new_password'] ?? '');
        $confirm = (string) ($_POST['confirm_password'] ?? '');
        $errs = [];

        $q = $pdo->prepare('SELECT password_hash FROM users WHERE user_id = ?');
        $q->execute([$uid]);
        if ($current === '' || !password_verify($current, (string) $q->fetchColumn())) {
            $errs[] = 'Your current password is incorrect.';
        } elseif ($problem = passwordProblem($new)) {
            $errs[] = $problem;
        } elseif ($new !== $confirm) {
            $errs[] = 'New password and confirmation do not match.';
        } elseif (hash_equals($current, $new)) {
            $errs[] = 'Choose a password different from your current one.';
        }
        $errors['password'] = $errs;
        if (!$errs) {
            $pdo->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $uid]);
            session_regenerate_id(true);
            csrfRotate();
            flash('success', 'Password changed successfully.');
            redirect(basePath() . '/farmer/profile.php');
        }
    }
    // role / is_active are never read from the request: there is no code path that can change them here.
}

$pageTitle = 'My Profile';
$activeNav = 'profile';
include __DIR__ . '/../includes/header.php';

$showErrors = function (array $list) {
    if (!$list) { return; }
    echo '<div class="alert alert-danger py-2 small">';
    foreach ($list as $e) { echo '<div>' . h($e) . '</div>'; }
    echo '</div>';
};
?>

<div class="row g-3">
  <div class="col-lg-7">
    <div class="card mb-3">
      <div class="card-header">Personal and farm details</div>
      <div class="card-body">
        <?php $showErrors($errors['profile']); ?>
        <form method="post" action="" enctype="multipart/form-data" novalidate>
          <?= csrfField() ?>
          <input type="hidden" name="form_type" value="profile">
          <div class="profile-photo-picker mb-3"><img src="<?= !empty($profile['profile_photo']) ? basePath() . '/' . h($profile['profile_photo']) : basePath() . '/assets/images/farmer-avatar.svg' ?>" alt="Profile photo" id="profilePhotoPreview"><div><label for="profile_photo" class="form-label">Profile photo</label><input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp"><small class="text-muted">JPG, PNG, or WebP, up to 4 MB.</small></div></div>
          <div class="row g-3">
            <div class="col-md-6">
              <label class="form-label">Full name *</label>
              <input type="text" name="full_name" class="form-control" required maxlength="100" value="<?= h($form['full_name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Phone number</label>
              <input type="text" name="phone" class="form-control" maxlength="20" placeholder="98XXXXXXXX" value="<?= h($form['phone'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Farm name</label>
              <input type="text" name="farm_name" class="form-control" maxlength="100" value="<?= h($form['farm_name'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Address</label>
              <input type="text" name="address" class="form-control" maxlength="255" value="<?= h($form['address'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Municipality / Rural municipality</label>
              <input type="text" name="municipality" class="form-control" maxlength="100" value="<?= h($form['municipality'] ?? '') ?>">
            </div>
            <div class="col-md-6">
              <label class="form-label">Province</label>
              <select name="province" id="province" class="form-select">
                <option value="">Select province&hellip;</option>
                <?php foreach (array_keys($locations) as $prov): ?>
                  <option value="<?= h($prov) ?>" <?= ($form['province'] ?? '') === $prov ? 'selected' : '' ?>><?= h($prov) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-6">
              <label class="form-label">District</label>
              <select name="district" id="district" class="form-select" data-selected="<?= h($form['district'] ?? '') ?>">
                <option value="">Select district&hellip;</option>
              </select>
            </div>
          </div>
          <div class="mt-4"><button type="submit" class="btn btn-primary"><i class="bi bi-check-lg"></i> Save profile</button></div>
        </form>
      </div>
    </div>
  </div>

  <div class="col-lg-5">
    <div class="card mb-3">
      <div class="card-header">Account (username and email)</div>
      <div class="card-body">
        <?php $showErrors($errors['account']); ?>
        <form method="post" action="" novalidate>
          <?= csrfField() ?>
          <input type="hidden" name="form_type" value="account">
          <div class="mb-3">
            <label class="form-label">Username</label>
            <input type="text" name="username" class="form-control" required maxlength="30" value="<?= h($form['username'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" name="email" class="form-control" required maxlength="100" value="<?= h($form['email'] ?? '') ?>">
          </div>
          <div class="mb-3">
            <label class="form-label">Current password</label>
            <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
            <div class="form-text">Needed to confirm any change to your username or email.</div>
          </div>
          <button type="submit" class="btn btn-outline-primary">Update account</button>
        </form>
      </div>
    </div>

    <div class="card">
      <div class="card-header">Change password</div>
      <div class="card-body">
        <?php $showErrors($errors['password']); ?>
        <form method="post" action="" novalidate>
          <?= csrfField() ?>
          <input type="hidden" name="form_type" value="password">
          <div class="mb-3">
            <label class="form-label">Current password</label>
            <input type="password" name="current_password" class="form-control" required autocomplete="current-password">
          </div>
          <div class="mb-3">
            <label class="form-label">New password</label>
            <input type="password" name="new_password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password">
            <div class="form-text">At least 8 characters with a letter and a number.</div>
          </div>
          <div class="mb-3">
            <label class="form-label">Confirm new password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password">
          </div>
          <button type="submit" class="btn btn-outline-primary">Change password</button>
        </form>
      </div>
    </div>
  </div>
</div>

<script>
document.getElementById('profile_photo')?.addEventListener('change', function () {
  if (this.files && this.files[0]) document.getElementById('profilePhotoPreview').src = URL.createObjectURL(this.files[0]);
});
</script>

<script>
// Province -> district dropdown (the server re-validates the pair on save).
(function () {
  var data = <?= json_encode($locations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var prov = document.getElementById('province');
  var dist = document.getElementById('district');
  function fill() {
    var keep = dist.getAttribute('data-selected') || '';
    dist.innerHTML = '<option value="">Select district\u2026</option>';
    (data[prov.value] || []).forEach(function (d) {
      var o = document.createElement('option');
      o.value = d; o.textContent = d;
      if (d === keep) { o.selected = true; }
      dist.appendChild(o);
    });
    dist.setAttribute('data-selected', '');
  }
  prov.addEventListener('change', fill);
  fill();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
