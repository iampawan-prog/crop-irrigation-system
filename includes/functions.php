<?php
/**
 * Small shared helpers used across every module.
 */

/** Absolute-from-root base path of the app, so links work from any subfolder. */
function basePath(): string
{
    // Assumes the app is served from the web root or a single subfolder,
    // e.g. http://localhost/crop-irrigation-system
    return '/crop-irrigation-system';
}

/** Escape output for safe HTML display (XSS prevention — NFR-2). */
function h(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

/** Queue a one-time flash message, shown on the next page load. */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'message' => $message];
}

/** Pop and render any queued flash messages as Bootstrap alerts. */
function renderFlashMessages(): void
{
    if (empty($_SESSION['flash'])) {
        return;
    }
    foreach ($_SESSION['flash'] as $f) {
        $type = $f['type'] === 'error' ? 'danger' : h($f['type']);
        echo '<div class="alert alert-' . $type . ' alert-dismissible fade show" role="alert">'
           . h($f['message'])
           . '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>'
           . '</div>';
    }
    unset($_SESSION['flash']);
}

/** Format a DATE / DATETIME string for display, or a dash if empty. */
function fmtDate(?string $date): string
{
    if (empty($date) || $date === '0000-00-00') {
        return '&mdash;';
    }
    $ts = strtotime($date);
    return $ts ? date('d M Y', $ts) : h($date);
}

function fmtNumber($value, int $decimals = 2): string
{
    if ($value === null || $value === '') {
        return '&mdash;';
    }
    return number_format((float) $value, $decimals);
}

/** Bootstrap badge colour for a crop status. */
function cropStatusBadge(string $status): string
{
    $map = [
        'Planned'            => 'secondary',
        'Growing'            => 'success',
        'Ready for Harvest'  => 'warning text-dark',
        'Harvested'          => 'primary',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . h($status) . '</span>';
}

/** Bootstrap badge colour for an irrigation/generic status. */
function statusBadge(string $status): string
{
    $map = [
        'Scheduled' => 'info text-dark',
        'Completed' => 'success',
        'Pending'   => 'warning text-dark',
    ];
    $cls = $map[$status] ?? 'secondary';
    return '<span class="badge bg-' . $cls . '">' . h($status) . '</span>';
}

/** Redirect helper. */
function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

/** Fetch the full list of crops for populating <select> dropdowns. */
function getAllCrops(PDO $pdo): array
{
    $stmt = $pdo->query('SELECT crop_id, crop_name, crop_type, status FROM crops ORDER BY crop_name ASC');
    return $stmt->fetchAll();
}

/**
 * Validate that a submitted crop_id refers to a real, existing crop.
 * Enforces FR-10: no irrigation/fertilizer/harvest record without a valid crop.
 */
function cropExists(PDO $pdo, $cropId): bool
{
    if (!ctype_digit((string) $cropId)) {
        return false;
    }
    $stmt = $pdo->prepare('SELECT 1 FROM crops WHERE crop_id = ?');
    $stmt->execute([$cropId]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Accept a post-login redirect target only if it is a path inside this
 * application (prevents open redirects). Returns null when unsafe.
 */
function safeRedirectPath(?string $target): ?string
{
    if ($target === null || $target === '') {
        return null;
    }
    $base = basePath() . '/';
    if (strncmp($target, $base, strlen($base)) !== 0) {
        return null;                       // must start with /crop-irrigation-system/
    }
    if (preg_match('~[\x00-\x1F\x7F\\\\]|//|://~', $target)) {
        return null;                       // no control chars, backslashes, // or schemes
    }
    return $target;
}

/** Farmer accounts (for the admin's owner dropdowns and filters). */
function getAllFarmers(PDO $pdo): array
{
    $stmt = $pdo->query(
        "SELECT u.user_id, u.username, u.is_active, COALESCE(p.full_name, u.username) AS name
         FROM users u LEFT JOIN farmer_profiles p ON p.user_id = u.user_id
         WHERE u.role = 'farmer' ORDER BY name ASC"
    );
    return $stmt->fetchAll();
}

/** Returns the farmer's user_id if $id is an existing farmer account, otherwise null. */
function validFarmerId(PDO $pdo, $id): ?int
{
    if (!ctype_digit((string) $id)) {
        return null;
    }
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE user_id = ? AND role = 'farmer'");
    $stmt->execute([$id]);
    $found = $stmt->fetchColumn();
    return $found ? (int) $found : null;
}

/* ---- Fallbacks so the app also runs when PHP's mbstring extension is disabled ---- */
if (!function_exists('mb_strlen')) {
    function mb_strlen(string $s, ?string $encoding = null): int
    {
        $n = preg_match_all('/./us', $s);
        return $n === false ? strlen($s) : $n;
    }
}
if (!function_exists('mb_strtolower')) {
    function mb_strtolower(string $s, ?string $encoding = null): string
    {
        return strtolower($s);
    }
}
if (!function_exists('mb_substr')) {
    function mb_substr(string $s, int $start, ?int $length = null, ?string $encoding = null): string
    {
        $chars = preg_split('//u', $s, -1, PREG_SPLIT_NO_EMPTY);
        if ($chars === false) {
            return substr($s, $start, $length);
        }
        return implode('', array_slice($chars, $start, $length));
    }
}
