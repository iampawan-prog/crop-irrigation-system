<?php
/** Credentials and mail settings are supplied by the Apache/PHP environment. */
function authSetting(string $name, string $default = ''): string
{
    $value = getenv($name);
    if ($value === false || trim($value) === '') {
        // Apache SetEnv is available through $_SERVER in some XAMPP/PHP setups
        // even when getenv() does not return it.
        $value = $_SERVER[$name] ?? $_ENV[$name] ?? $value;
    }
    return is_string($value) && trim($value) !== '' ? trim($value) : $default;
}

function googleOAuthConfigured(): bool
{
    return authSetting('GOOGLE_CLIENT_ID') !== ''
        && authSetting('GOOGLE_CLIENT_SECRET') !== ''
        && function_exists('curl_init');
}

function googleOAuthConfigurationMessage(): string
{
    if (authSetting('GOOGLE_CLIENT_ID') === '' || authSetting('GOOGLE_CLIENT_SECRET') === '') {
        return 'Google sign-in needs GOOGLE_CLIENT_ID and GOOGLE_CLIENT_SECRET. Add both with Apache SetEnv in C:\\xampp\\apache\\conf\\extra\\httpd-xampp.conf, then restart Apache.';
    }
    if (!function_exists('curl_init')) {
        return 'Google sign-in needs PHP cURL enabled. Enable extension=curl in php.ini and restart Apache.';
    }
    return 'Google sign-in is not available right now. Check the local OAuth configuration and Apache error log.';
}

function googleRedirectUri(): string
{
    return authSetting('GOOGLE_REDIRECT_URI', rtrim(authSetting('APP_BASE_URL', 'http://localhost' . basePath()), '/')
        . '/auth/google-callback.php');
}
