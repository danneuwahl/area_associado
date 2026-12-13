<?php
declare(strict_types=1);

$basePath = getenv('APP_BASE_PATH') ?: '/area_associado';
$basePath = '/' . trim($basePath, '/');
if ($basePath === '/') {
    $basePath = '';
}

define('BASE_PATH', $basePath);
define('APP_ENV', getenv('APP_ENV') ?: 'local');

date_default_timezone_set(getenv('APP_TIMEZONE') ?: 'America/Sao_Paulo');

function appFlag(string $name, bool $default = false): bool
{
    $value = getenv($name);
    if ($value === false || $value === '') {
        return $default;
    }

    return filter_var($value, FILTER_VALIDATE_BOOL);
}

function demoMode(): bool
{
    $enabled = appFlag('APP_DEMO_MODE');
    if ($enabled && !in_array(APP_ENV, ['local', 'preview', 'test'], true)) {
        throw new RuntimeException('APP_DEMO_MODE is allowed only in local, preview, or test environments.');
    }

    return $enabled;
}

$secret = getenv('APP_SECRET') ?: '';
if (APP_ENV === 'production' && strlen($secret) < 64) {
    throw new RuntimeException('APP_SECRET must be configured with at least 64 characters in production.');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.cookie_httponly', '1');

    $preview = APP_ENV === 'preview';
    $secure = appFlag('APP_COOKIE_SECURE') || in_array(APP_ENV, ['production', 'preview'], true);
    session_name('astraya_member');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => BASE_PATH . '/',
        'secure' => $secure,
        'httponly' => true,
        'samesite' => $preview ? 'None' : 'Lax',
    ]);
    session_start();
}

require_once __DIR__ . '/helpers.php';
require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/PublicationRepository.php';
require_once __DIR__ . '/AuthService.php';
