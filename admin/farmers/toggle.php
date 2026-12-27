<?php
// Activate / deactivate a farmer account. Admin only, POST only, CSRF-checked in auth.php.
require_once __DIR__ . '/../../includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(basePath() . '/admin/farmers/index.php');
}

$pdo = getDB();
$id     = $_POST['farmer_id'] ?? null;
$action = $_POST['action'] ?? '';
$back   = (($_POST['return'] ?? '') === 'view' && ctype_digit((string) $id))
        ? basePath() . '/admin/farmers/view.php?id=' . (int) $id
        : basePath() . '/admin/farmers/index.php';

if (!$id || !ctype_digit((string) $id) || !in_array($action, ['activate', 'deactivate'], true)) {
    flash('error', 'Invalid request.');
    redirect($back);
}

// Only farmer accounts can be toggled: never an administrator, never yourself.
$stmt = $pdo->prepare("SELECT user_id, username FROM users WHERE user_id = ? AND role = 'farmer'");
$stmt->execute([$id]);
$farmer = $stmt->fetch();
if (!$farmer || (int) $farmer['user_id'] === (int) currentUser()['user_id']) {
    flash('error', 'Farmer not found.');
    redirect($back);
}

$pdo->prepare('UPDATE users SET is_active = ? WHERE user_id = ?')->execute([$action === 'activate' ? 1 : 0, $id]);
flash('success', 'Account @' . $farmer['username'] . ($action === 'activate' ? ' activated.' : ' deactivated.'));
redirect($back);
