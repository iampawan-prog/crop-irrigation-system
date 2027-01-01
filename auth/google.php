<?php
require_once __DIR__ . '/../includes/auth_core.php';
require_once __DIR__ . '/../config/auth.php';

function googleHttpJson(string $url, ?array $post = null): array
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_CONNECTTIMEOUT => 8,
        CURLOPT_TIMEOUT => 15, CURLOPT_SSL_VERIFYPEER => true, CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_HTTPHEADER => ['Accept: application/json']]);
    if ($post !== null) {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($post));
    }
    $body = curl_exec($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
    curl_close($ch);
    if (!is_string($body) || $status < 200 || $status >= 300) {
        throw new RuntimeException('Google authentication request failed.');
    }
    $data = json_decode($body, true);
    if (!is_array($data)) { throw new RuntimeException('Google returned an invalid response.'); }
    return $data;
}

function googleStartLogin(): void
{
    if (!googleOAuthConfigured()) {
        flash('error', 'Google sign-in is not configured yet. Please use your password or contact the administrator.');
        redirect(basePath() . '/auth/login.php');
    }
    $state = bin2hex(random_bytes(32));
    $nonce = bin2hex(random_bytes(32));
    $verifier = rtrim(strtr(base64_encode(random_bytes(48)), '+/', '-_'), '=');
    $_SESSION['google_oauth'] = ['state' => $state, 'nonce' => $nonce, 'verifier' => $verifier, 'created' => time()];
    $params = ['client_id' => authSetting('GOOGLE_CLIENT_ID'), 'redirect_uri' => googleRedirectUri(),
        'response_type' => 'code', 'scope' => 'openid email profile', 'state' => $state, 'nonce' => $nonce,
        'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '='),
        'code_challenge_method' => 'S256', 'prompt' => 'select_account'];
    redirect('https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
}

function googleCompleteLogin(string $code, array $oauth): void
{
    $tokens = googleHttpJson('https://oauth2.googleapis.com/token', ['code' => $code,
        'client_id' => authSetting('GOOGLE_CLIENT_ID'), 'client_secret' => authSetting('GOOGLE_CLIENT_SECRET'),
        'redirect_uri' => googleRedirectUri(), 'grant_type' => 'authorization_code', 'code_verifier' => $oauth['verifier']]);
    if (empty($tokens['id_token']) || !is_string($tokens['id_token'])) {
        throw new RuntimeException('Google did not return an identity token.');
    }
    // Google's HTTPS tokeninfo endpoint validates the token signature and lifetime.
    $claims = googleHttpJson('https://oauth2.googleapis.com/tokeninfo?id_token=' . rawurlencode($tokens['id_token']));
    $issuer = (string) ($claims['iss'] ?? '');
    if (!in_array($issuer, ['https://accounts.google.com', 'accounts.google.com'], true)
        || !hash_equals(authSetting('GOOGLE_CLIENT_ID'), (string) ($claims['aud'] ?? ''))
        || (int) ($claims['exp'] ?? 0) <= time()
        || !hash_equals((string) $oauth['nonce'], (string) ($claims['nonce'] ?? ''))
        || !in_array(strtolower((string) ($claims['email_verified'] ?? '')), ['true', '1'], true)
        || empty($claims['sub']) || empty($claims['email'])) {
        throw new RuntimeException('Google identity details could not be verified. Please try again.');
    }
    $googleId = (string) $claims['sub'];
    $email = strtolower(trim((string) $claims['email']));
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 100) {
        throw new RuntimeException('Google returned an invalid email address.');
    }
    $pdo = getDB();
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare('SELECT user_id, username, email, role, is_active, google_sub FROM users WHERE google_sub = ? OR email = ? FOR UPDATE');
        $stmt->execute([$googleId, $email]);
        $rows = $stmt->fetchAll();
        if (count($rows) > 1) {
            throw new RuntimeException('The Google account and email match different existing accounts. Contact the administrator for help linking them.');
        }
        $user = null;
        foreach ($rows as $row) {
            if ($row['google_sub'] === $googleId || strtolower($row['email']) === $email) { $user = $row; break; }
        }
        if ($user) {
            if ($user['role'] !== 'farmer') {
                throw new RuntimeException('Google sign-in is available for farmer accounts only. Use the administrator password to sign in.');
            }
            if ((int) $user['is_active'] !== 1) {
                throw new RuntimeException('This farmer account has been deactivated. Please contact the administrator.');
            }
            if ($user['google_sub'] !== null && !hash_equals((string) $user['google_sub'], $googleId)) {
                throw new RuntimeException('This email is already linked to a different Google account.');
            }
            $pdo->prepare('UPDATE users SET google_sub = ? WHERE user_id = ? AND google_sub IS NULL')->execute([$googleId, $user['user_id']]);
            $id = (int) $user['user_id'];
        } else {
            $fullName = trim((string) ($claims['name'] ?? ''));
            if ($fullName === '') { $fullName = strstr($email, '@', true) ?: 'Farmer'; }
            $base = strtolower((string) strstr($email, '@', true));
            $base = trim(preg_replace('/[^a-z0-9_]+/', '_', $base) ?? '', '_');
            if (!preg_match('/^[a-z]/', $base)) { $base = 'farmer_' . $base; }
            $base = substr($base ?: 'farmer', 0, 23);
            do {
                $username = $base . '_' . bin2hex(random_bytes(3));
                $check = $pdo->prepare('SELECT 1 FROM users WHERE username = ?');
                $check->execute([$username]);
            } while ($check->fetchColumn());
            $ins = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, is_active, google_sub, password_login_enabled) VALUES (?, ?, ?, 'farmer', 1, ?, 0)");
            $ins->execute([$username, $email, password_hash(bin2hex(random_bytes(48)), PASSWORD_DEFAULT), $googleId]);
            $id = (int) $pdo->lastInsertId();
            $pdo->prepare('INSERT INTO farmer_profiles (user_id, full_name) VALUES (?, ?)')->execute([$id, substr($fullName, 0, 100)]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) { $pdo->rollBack(); }
        throw $e;
    }
    loginUser($pdo, ['user_id' => $id]);
    redirect(roleHome('farmer'));
}
