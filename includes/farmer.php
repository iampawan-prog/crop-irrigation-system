<?php
/**
 * Ownership helpers for the Farmer Portal.
 *
 * RULE: a farmer's pages never trust an id from the browser. Every lookup of a
 * crop or record joins back to crops.user_id = <logged-in farmer>. A record that
 * belongs to someone else behaves exactly like a record that does not exist.
 */

/** Id of the logged-in farmer (taken from the session, never from POST/GET). */
function farmerId(): int
{
    $u = currentUser();
    return (int) ($u['user_id'] ?? 0);
}

/** All crops owned by this farmer, for dropdowns. */
function getOwnedCrops(PDO $pdo, int $userId): array
{
    $stmt = $pdo->prepare('SELECT crop_id, crop_name, crop_type, status FROM crops WHERE user_id = ? ORDER BY crop_name ASC');
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

/** One crop, only if it belongs to this farmer. */
function getOwnedCrop(PDO $pdo, $cropId, int $userId): ?array
{
    if (!ctype_digit((string) $cropId)) {
        return null;
    }
    $stmt = $pdo->prepare('SELECT * FROM crops WHERE crop_id = ? AND user_id = ?');
    $stmt->execute([$cropId, $userId]);
    return $stmt->fetch() ?: null;
}

/** True only when the submitted crop_id is a crop owned by this farmer. */
function ownedCropExists(PDO $pdo, $cropId, int $userId): bool
{
    return getOwnedCrop($pdo, $cropId, $userId) !== null;
}

/**
 * One irrigation / fertilizer / harvest row, only if its crop is owned by this farmer.
 * $table and $idColumn come from the callers' fixed whitelist, never from input.
 */
function getOwnedRecord(PDO $pdo, string $table, $id, int $userId): ?array
{
    $map = ['irrigation' => 'irrigation_id', 'fertilizers' => 'fertilizer_id', 'harvests' => 'harvest_id'];
    if (!isset($map[$table]) || !ctype_digit((string) $id)) {
        return null;
    }
    $col = $map[$table];
    $stmt = $pdo->prepare(
        "SELECT r.*, c.crop_name FROM {$table} r JOIN crops c ON c.crop_id = r.crop_id
         WHERE r.{$col} = ? AND c.user_id = ?"
    );
    $stmt->execute([$id, $userId]);
    return $stmt->fetch() ?: null;
}

/** Same message for "does not exist" and "not yours": nothing is revealed. */
function denyRecord(string $listUrl, string $what = 'Record'): void
{
    flash('error', $what . ' not found.');
    redirect($listUrl);
}

/** Phone: Nepali mobile (97/98 + 8 digits, optional +977) or a 7-15 digit number. */
function validPhone(string $phone): bool
{
    return (bool) preg_match('/^(\+977[- ]?)?9[78]\d{8}$/', $phone)
        || (bool) preg_match('/^\+?[0-9][0-9 \-]{6,14}$/', $phone);
}

function validFullName(string $name): bool
{
    return mb_strlen($name) >= 2 && mb_strlen($name) <= 100
        && (bool) preg_match("/^[\\p{L}\\p{M}][\\p{L}\\p{M} .'\\-]*$/u", $name);
}

function validUsername(string $u): bool
{
    return (bool) preg_match('/^[A-Za-z][A-Za-z0-9_]{2,29}$/', $u);
}

function reservedUsername(string $u): bool
{
    return in_array(strtolower($u), ['admin', 'administrator', 'root', 'system', 'support', 'owner', 'superuser'], true);
}

/** Returns an error message, or null when the password is acceptable. */
function passwordProblem(string $pw): ?string
{
    if (strlen($pw) < 8) {
        return 'Password must be at least 8 characters long.';
    }
    if (strlen($pw) > 72) {
        return 'Password must be at most 72 characters long.';
    }
    if (!preg_match('/[A-Za-z]/', $pw) || !preg_match('/\d/', $pw)) {
        return 'Password must contain at least one letter and one number.';
    }
    return null;
}

/** Validate the profile fields shared by the profile page; returns [errors, cleanValues]. */
function validateProfileInput(array $in): array
{
    $v = [
        'full_name'    => trim((string) ($in['full_name'] ?? '')),
        'phone'        => trim((string) ($in['phone'] ?? '')),
        'address'      => trim((string) ($in['address'] ?? '')),
        'municipality' => trim((string) ($in['municipality'] ?? '')),
        'province'     => trim((string) ($in['province'] ?? '')),
        'district'     => trim((string) ($in['district'] ?? '')),
        'farm_name'    => trim((string) ($in['farm_name'] ?? '')),
    ];
    $errors = [];
    $loc = nepalLocations();

    if (!validFullName($v['full_name'])) {
        $errors[] = 'Enter your full name (letters only, 2 to 100 characters).';
    }
    if ($v['phone'] !== '' && !validPhone($v['phone'])) {
        $errors[] = 'Enter a valid phone number, for example 98XXXXXXXX.';
    }
    if (mb_strlen($v['address']) > 255) {
        $errors[] = 'Address is too long (255 characters maximum).';
    }
    if (mb_strlen($v['municipality']) > 100) {
        $errors[] = 'Municipality name is too long.';
    }
    if ($v['province'] !== '' && !isset($loc[$v['province']])) {
        $errors[] = 'Please choose a valid province.';
    }
    if ($v['district'] !== '') {
        $ok = $v['province'] !== '' && isset($loc[$v['province']]) && in_array($v['district'], $loc[$v['province']], true);
        if (!$ok) {
            $errors[] = 'Please choose a district that belongs to the selected province.';
        }
    }
    if (mb_strlen($v['farm_name']) > 100) {
        $errors[] = 'Farm name is too long (100 characters maximum).';
    }
    return [$errors, $v];
}
