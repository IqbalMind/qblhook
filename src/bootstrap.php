<?php
declare(strict_types=1);

date_default_timezone_set('UTC');

if (!defined('QBL_ROOT_DIR')) {
    define('QBL_ROOT_DIR', dirname(__DIR__));
}

if (!defined('QBL_DATA_DIR')) {
    $envDataDir = getenv('QBLHOOK_DATA_DIR');
    define('QBL_DATA_DIR', ($envDataDir !== false && $envDataDir !== '') ? rtrim($envDataDir, '/\\') : (QBL_ROOT_DIR . '/data'));
}

/**
 * Generate a cryptographically secure lowercase RFC 4122 UUIDv4.
 */
function qbl_uuid4(): string
{
    $bytes = random_bytes(16);
    $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
    $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

    return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
}

/**
 * Validate whether a string is a strict RFC 4122 UUIDv4.
 */
function qbl_is_uuid4(?string $value): bool
{
    if ($value === null || $value === '') {
        return false;
    }

    return preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i', $value) === 1;
}

/**
 * Normalize a UUIDv4 string to lowercase, or return null if invalid.
 */
function qbl_normalize_uuid4(?string $value): ?string
{
    if (!qbl_is_uuid4($value)) {
        return null;
    }

    return strtolower((string) $value);
}

/**
 * Compute dynamic base path ('' at domain root, '/subdir' in subfolder).
 */
function qbl_base_path(): string
{
    $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '/index.php');
    $dir = rtrim(dirname($scriptName), '/');

    if ($dir === '' || $dir === '.' || $dir === '/') {
        return '';
    }

    return $dir;
}

/**
 * Compute full origin + base path URL.
 */
function qbl_base_url(): string
{
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
        || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);

    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? ($_SERVER['SERVER_NAME'] ?? 'localhost');
    $host = preg_replace('/[^a-zA-Z0-9.\-:]/', '', (string) $host) ?: 'localhost';

    return $scheme . '://' . $host . qbl_base_path();
}

/**
 * Strip CR/LF/NUL characters from header values to prevent header injection.
 */
function qbl_sanitize_header_value(string $val, string $fallback = 'text/plain'): string
{
    $clean = trim(str_replace(["\r", "\n", "\0"], '', $val));
    return $clean !== '' ? $clean : $fallback;
}

/**
 * Send JSON HTTP response with security headers and exit.
 */
function qbl_json_response(array $payload, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
