<?php
declare(strict_types=1);

/**
 * Local PHP built-in server router (`php -S 127.0.0.1:8090 router.php`).
 * Mirrors `.htaccess` lockdown rules and clean URL routing identically.
 */
$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$qPos = strpos($requestUri, '?');
$rawPathOnly = $qPos === false ? $requestUri : substr($requestUri, 0, $qPos);
$decoded = rawurldecode($rawPathOnly);
$normalizedPath = '/' . ltrim((string) (preg_replace('#/+#', '/', $decoded) ?? '/'), '/');

// Block direct access to .json, .lock, .md, dotfiles, path traversal, and protected directories
if (
    preg_match('/\.(json|lock|md)$/i', $normalizedPath) === 1
    || preg_match('#(^|/)\.(?!well-known/)#', $normalizedPath) === 1
    || preg_match('#^/(data|src|views|tests|docs)(/|$)#i', $normalizedPath) === 1
    || str_contains($decoded, '..')
    || str_contains($decoded, "\0")
) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'forbidden', 'message' => 'Direct file access is forbidden.']);
    return true;
}

// Allow static files under /assets/* to be served natively by php -S
if (str_starts_with($normalizedPath, '/assets/')) {
    $candidate = __DIR__ . $normalizedPath;
    if (is_file($candidate)) {
        return false;
    }
}

$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
return true;
