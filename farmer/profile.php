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
        [$errs, $v] = validateProfileInput($_POST);
        $form = array_merge($form, $v);
        $errors['profile'] = array_merge($errors['profile'], $errs);
        $photoUpload = null;
        $file = $_FILES['profile_photo'] ?? null;
        if (is_array($file) && ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $types = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
            $validUpload = ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK
                && ($file['size'] ?? 0) <= 4194304
                && !empty($file['tmp_name']);
            $mime = $validUpload ? (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']) : '';
            $imageInfo = $validUpload ? @getimagesize($file['tmp_name']) : false;
            if (!isset($types[$mime]) || $imageInfo === false) {
                $errors['profile'][] = 'Choose a JPG, PNG, or WebP image under 4 MB.';
            } else {
                $photoUpload = ['tmp_name' => $file['tmp_name'], 'extension' => $types[$mime]];
            }
        }
        if (!$errors['profile'] && $photoUpload !== null) {
            $dir = __DIR__ . '/../assets/uploads/avatars';
            if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
                $errors['profile'][] = 'The photo could not be saved.';
            } else {
                $filename = bin2hex(random_bytes(16)) . '.' . $photoUpload['extension'];
                if (move_uploaded_file($photoUpload['tmp_name'], $dir . '/' . $filename)) {
                    $photoPath = 'assets/uploads/avatars/' . $filename;
                } else {
                    $errors['profile'][] = 'The photo could not be saved.';
                }
            }
        }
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
$hideTopbarTitle = true;
$profileEditing = $_SERVER['REQUEST_METHOD'] === 'POST'
    && ($_POST['form_type'] ?? '') === 'profile'
    && !empty($errors['profile']);
$profilePhotoSource = !empty($profile['profile_photo'])
    ? basePath() . '/' . ltrim((string) $profile['profile_photo'], '/')
    : basePath() . '/assets/images/farmer-avatar.svg';
$profileDetails = [
    ['icon' => 'bi-person-fill', 'label' => 'Full Name', 'value' => $profile['full_name'] ?? ''],
    ['icon' => 'bi-telephone-fill', 'label' => 'Phone Number', 'value' => $profile['phone'] ?? ''],
    ['icon' => 'bi-house-heart-fill', 'label' => 'Farm Name', 'value' => $profile['farm_name'] ?? ''],
    ['icon' => 'bi-geo-alt-fill', 'label' => 'Address', 'value' => $profile['address'] ?? ''],
    ['icon' => 'bi-building', 'label' => 'Municipality', 'value' => $profile['municipality'] ?? ''],
    ['icon' => 'bi-map-fill', 'label' => 'Province', 'value' => $profile['province'] ?? ''],
    ['icon' => 'bi-geo', 'label' => 'District', 'value' => $profile['district'] ?? ''],
];
include __DIR__ . '/../includes/header.php';

$showErrors = function (array $list) {
    if (!$list) { return; }
    echo '<div class="alert alert-danger py-2 small">';
    foreach ($list as $e) { echo '<div>' . h($e) . '</div>'; }
    echo '</div>';
};
?>

<div class="farmer-profile-page">
  <section class="profile-hero" aria-labelledby="profileHeroTitle">
    <img class="profile-hero-image" src="<?= basePath() ?>/assets/images/profile-banner.png" alt="Sunrise over cornfields and mountains, with the My Profile heading and account security message">
    <div class="visually-hidden">
      <h2 id="profileHeroTitle">My Profile</h2>
      <p>Manage your information and keep your account secure.</p>
    </div>
  </section>

  <div class="profile-layout">
    <div class="profile-primary-column">
      <section class="profile-card profile-personal-card" aria-labelledby="personalInfoTitle">
        <div class="profile-card-heading">
          <h3 id="personalInfoTitle"><i class="bi bi-person-fill" aria-hidden="true"></i> Personal Information</h3>
          <button type="button" class="btn profile-edit-button" id="editProfileButton" <?= $profileEditing ? 'hidden' : '' ?>>
            <i class="bi bi-pencil-fill" aria-hidden="true"></i> Edit Profile
          </button>
        </div>
        <div class="profile-personal-body">
          <?php $showErrors($errors['profile']); ?>
          <form method="post" action="" enctype="multipart/form-data" id="profileForm" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="form_type" value="profile">
            <input type="file" class="profile-file-input" id="profile_photo" name="profile_photo" accept="image/jpeg,image/png,image/webp">
            <div class="profile-personal-grid">
              <div class="profile-portrait">
                <div class="profile-portrait-frame">
                  <img src="<?= h($profilePhotoSource) ?>" alt="Your profile photo" id="profilePhotoPreview">
                  <label for="profile_photo" class="profile-photo-camera" aria-label="Change profile photo" title="Change profile photo">
                    <i class="bi bi-camera-fill" aria-hidden="true"></i>
                  </label>
                </div>
                <span class="profile-photo-caption">Farmer profile</span>
                <span class="profile-photo-help">JPG, PNG or WebP<br>up to 4 MB</span>
              </div>

              <dl class="profile-detail-list" id="profileReadOnlyDetails" <?= $profileEditing ? 'hidden' : '' ?>>
                <?php foreach ($profileDetails as $detail): ?>
                  <div class="profile-detail-row">
                    <dt><i class="bi <?= h($detail['icon']) ?>" aria-hidden="true"></i><span><?= h($detail['label']) ?></span></dt>
                    <dd><?= $detail['value'] !== '' ? h((string) $detail['value']) : '<span class="profile-not-provided">Not provided</span>' ?></dd>
                  </div>
                <?php endforeach; ?>
              </dl>

              <div class="profile-form-fields" id="profileEditFields" <?= $profileEditing ? '' : 'hidden' ?>>
                <div class="row g-3">
                  <div class="col-md-6">
                    <label class="form-label" for="full_name">Full Name *</label>
                    <input type="text" name="full_name" id="full_name" class="form-control" required maxlength="100" value="<?= h($form['full_name'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="phone">Phone Number</label>
                    <input type="text" name="phone" id="phone" class="form-control" maxlength="20" placeholder="98XXXXXXXX" value="<?= h($form['phone'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="farm_name">Farm Name</label>
                    <input type="text" name="farm_name" id="farm_name" class="form-control" maxlength="100" value="<?= h($form['farm_name'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="address">Address</label>
                    <input type="text" name="address" id="address" class="form-control" maxlength="255" value="<?= h($form['address'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="municipality">Municipality</label>
                    <input type="text" name="municipality" id="municipality" class="form-control" maxlength="100" value="<?= h($form['municipality'] ?? '') ?>">
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="province">Province</label>
                    <select name="province" id="province" class="form-select">
                      <option value="">Select province&hellip;</option>
                      <?php foreach (array_keys($locations) as $prov): ?>
                        <option value="<?= h($prov) ?>" <?= ($form['province'] ?? '') === $prov ? 'selected' : '' ?>><?= h($prov) ?></option>
                      <?php endforeach; ?>
                    </select>
                  </div>
                  <div class="col-md-6">
                    <label class="form-label" for="district">District</label>
                    <select name="district" id="district" class="form-select" data-selected="<?= h($form['district'] ?? '') ?>">
                      <option value="">Select district&hellip;</option>
                    </select>
                  </div>
                </div>
              </div>
            </div>
            <div class="profile-form-actions" id="profileFormActions" <?= $profileEditing ? '' : 'hidden' ?>>
              <button type="button" class="btn profile-cancel-button" id="cancelProfileEdit">Cancel</button>
              <button type="submit" class="btn profile-submit-button"><i class="bi bi-check-lg" aria-hidden="true"></i> Save Profile</button>
            </div>
          </form>
        </div>
      </section>

      <div class="profile-tip"><i class="bi bi-info-circle-fill" aria-hidden="true"></i><span>Keep your profile updated for a better farming experience!</span><i class="bi bi-leaf-fill profile-tip-leaf" aria-hidden="true"></i></div>
    </div>

    <div class="profile-account-column">
      <section class="profile-card" aria-labelledby="accountSettingsTitle">
        <div class="profile-card-heading">
          <h3 id="accountSettingsTitle"><i class="bi bi-shield-fill-check" aria-hidden="true"></i> Account Settings</h3>
        </div>
        <div class="profile-card-content">
          <?php $showErrors($errors['account']); ?>
          <form method="post" action="" class="profile-settings-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="form_type" value="account">
            <div class="profile-input-row">
              <label for="account_username"><i class="bi bi-person-fill" aria-hidden="true"></i><span>Username</span></label>
              <input type="text" name="username" id="account_username" class="form-control" required maxlength="30" value="<?= h($form['username'] ?? '') ?>">
            </div>
            <div class="profile-input-row">
              <label for="account_email"><i class="bi bi-envelope-fill" aria-hidden="true"></i><span>Email</span></label>
              <input type="email" name="email" id="account_email" class="form-control" required maxlength="100" value="<?= h($form['email'] ?? '') ?>">
            </div>
            <div class="profile-input-row">
              <label for="account_current_password"><i class="bi bi-lock-fill" aria-hidden="true"></i><span>Current Password</span></label>
              <div class="profile-password-field">
                <input type="password" name="current_password" id="account_current_password" class="form-control" required autocomplete="current-password" placeholder="Enter current password">
                <button type="button" class="profile-password-toggle" data-password-toggle="account_current_password" aria-label="Show current password"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <button type="submit" class="btn profile-action-button"><i class="bi bi-arrow-repeat" aria-hidden="true"></i> Update Account</button>
          </form>
        </div>
      </section>

      <section class="profile-card" aria-labelledby="changePasswordTitle">
        <div class="profile-card-heading">
          <h3 id="changePasswordTitle"><i class="bi bi-lock-fill" aria-hidden="true"></i> Change Password</h3>
        </div>
        <div class="profile-card-content">
          <?php $showErrors($errors['password']); ?>
          <form method="post" action="" class="profile-settings-form" novalidate>
            <?= csrfField() ?>
            <input type="hidden" name="form_type" value="password">
            <div class="profile-input-row">
              <label for="password_current"><i class="bi bi-lock-fill" aria-hidden="true"></i><span>Current Password</span></label>
              <div class="profile-password-field">
                <input type="password" name="current_password" id="password_current" class="form-control" required autocomplete="current-password" placeholder="Enter current password">
                <button type="button" class="profile-password-toggle" data-password-toggle="password_current" aria-label="Show current password"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <div class="profile-input-row">
              <label for="new_password"><i class="bi bi-lock-fill" aria-hidden="true"></i><span>New Password</span></label>
              <div class="profile-password-field">
                <input type="password" name="new_password" id="new_password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Enter new password">
                <button type="button" class="profile-password-toggle" data-password-toggle="new_password" aria-label="Show new password"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <div class="profile-input-row">
              <label for="confirm_password"><i class="bi bi-lock-fill" aria-hidden="true"></i><span>Confirm New Password</span></label>
              <div class="profile-password-field">
                <input type="password" name="confirm_password" id="confirm_password" class="form-control" required minlength="8" maxlength="72" autocomplete="new-password" placeholder="Confirm new password">
                <button type="button" class="profile-password-toggle" data-password-toggle="confirm_password" aria-label="Show password confirmation"><i class="bi bi-eye" aria-hidden="true"></i></button>
              </div>
            </div>
            <p class="profile-password-hint">Use at least 8 characters, including a letter and a number.</p>
            <button type="submit" class="btn profile-action-button"><i class="bi bi-key-fill" aria-hidden="true"></i> Change Password</button>
          </form>
        </div>
      </section>
    </div>
  </div>
</div>

<script>
(function () {
  var profileForm = document.getElementById('profileForm');
  var editButton = document.getElementById('editProfileButton');
  var cancelButton = document.getElementById('cancelProfileEdit');
  var readOnlyDetails = document.getElementById('profileReadOnlyDetails');
  var editFields = document.getElementById('profileEditFields');
  var formActions = document.getElementById('profileFormActions');
  var photoInput = document.getElementById('profile_photo');
  var photoPreview = document.getElementById('profilePhotoPreview');
  var originalPhoto = photoPreview.src;
  var previewUrl = '';

  function setProfileEditing(editing) {
    readOnlyDetails.hidden = editing;
    editFields.hidden = !editing;
    formActions.hidden = !editing;
    editButton.hidden = editing;
    if (editing) document.getElementById('full_name').focus();
  }

  editButton.addEventListener('click', function () {
    setProfileEditing(true);
  });
  cancelButton.addEventListener('click', function () {
    profileForm.reset();
    photoPreview.src = originalPhoto;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = '';
    setProfileEditing(false);
  });
  photoInput.addEventListener('change', function () {
    if (!this.files || !this.files[0]) return;
    if (previewUrl) URL.revokeObjectURL(previewUrl);
    previewUrl = URL.createObjectURL(this.files[0]);
    photoPreview.src = previewUrl;
    setProfileEditing(true);
  });
  document.querySelectorAll('[data-password-toggle]').forEach(function (button) {
    button.addEventListener('click', function () {
      var field = document.getElementById(this.getAttribute('data-password-toggle'));
      var showing = field.type === 'password';
      field.type = showing ? 'text' : 'password';
      this.setAttribute('aria-label', (showing ? 'Hide ' : 'Show ') + field.labels[0].textContent.toLowerCase());
      this.innerHTML = '<i class="bi ' + (showing ? 'bi-eye-slash' : 'bi-eye') + '" aria-hidden="true"></i>';
    });
  });
})();
</script>

<script>
(function () {
  var data = <?= json_encode($locations, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
  var province = document.getElementById('province');
  var district = document.getElementById('district');
  if (!province || !district) return;
  function fillDistricts() {
    var selected = district.getAttribute('data-selected') || '';
    district.innerHTML = '<option value="">Select district\u2026</option>';
    (data[province.value] || []).forEach(function (name) {
      var option = document.createElement('option');
      option.value = name;
      option.textContent = name;
      option.selected = name === selected;
      district.appendChild(option);
    });
    district.setAttribute('data-selected', '');
  }
  province.addEventListener('change', function () {
    district.setAttribute('data-selected', '');
    fillDistricts();
  });
  fillDistricts();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
