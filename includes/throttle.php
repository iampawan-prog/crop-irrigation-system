<?php
/**
 * Database-backed registration throttling (table login_attempts).
 */

const REGISTER_MAX_PER_IP   = 5;    // registrations per IP per window
const REGISTER_WINDOW_MIN   = 60;   // registration window, minutes

function clientIp(): string
{
    // REMOTE_ADDR only: forwarded headers can be forged by the client.
    $ip = $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
    return substr($ip, 0, 45);
}

function recordAttempt(PDO $pdo, string $type, string $identifier): void
{
    $stmt = $pdo->prepare('INSERT INTO login_attempts (identifier, ip_address, attempt_type) VALUES (?, ?, ?)');
    $stmt->execute([mb_strtolower(substr($identifier, 0, 100)), clientIp(), $type]);
}

function countAttempts(PDO $pdo, string $type, string $column, string $value, int $minutes): int
{
    $col = $column === 'ip_address' ? 'ip_address' : 'identifier';   // whitelist, never user input
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM login_attempts
         WHERE attempt_type = ? AND {$col} = ? AND attempted_at > (NOW() - INTERVAL {$minutes} MINUTE)"
    );
    $stmt->execute([$type, $value]);
    return (int) $stmt->fetchColumn();
}

function isRegisterThrottled(PDO $pdo): bool
{
    return countAttempts($pdo, 'register', 'ip_address', clientIp(), REGISTER_WINDOW_MIN) >= REGISTER_MAX_PER_IP;
}

/** Housekeeping: forget attempts older than a day. */
function purgeOldAttempts(PDO $pdo): void
{
    $pdo->exec('DELETE FROM login_attempts WHERE attempted_at < (NOW() - INTERVAL 1 DAY)');
}
