<?php
/** Credentials and mail settings are supplied by the Apache/PHP environment. */
function authSetting(string $name, string $default = ''): string
{
    $value = getenv($name);
    return $value === false ? $default : trim($value);
}

function googleOAuthConfigured(): bool
{
    return authSetting('GOOGLE_CLIENT_ID') !== ''
        && authSetting('GOOGLE_CLIENT_SECRET') !== ''
        && function_exists('curl_init');
}

function googleRedirectUri(): string
{
    return authSetting('GOOGLE_REDIRECT_URI', rtrim(authSetting('APP_BASE_URL', 'http://localhost' . basePath()), '/')
        . '/auth/google-callback.php');
}
