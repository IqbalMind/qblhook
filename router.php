<?php
declare(strict_types=1);

/**
 * Local PHP built-in server router (`php -S 127.0.0.1:8090 router.php`).
 * Mirrors `.htaccess` lockdown rules and clean URL routing identically.
 */
$uriPath = rawurldecode((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/'));

// Block direct access to .json, .lock, .md, dotfiles, and protected directories
if (
    preg_match('/\.(json|lock|md)$/i', $uriPath) === 1
    || preg_match('#(^|/)\.(?!well-known/)#', $uriPath) === 1
    || preg_match('#^/(data|src|views|tests|docs)(/|$)#i', $uriPath) === 1
    || str_contains($uriPath, '..')
) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'forbidden', 'message' => 'Direct file access is forbidden.']);
    return true;
}

// Allow static files under /assets/* to be served natively by php -S
if (str_starts_with($uriPath, '/assets/')) {
    $candidate = __DIR__ . $uriPath;
    if (is_file($candidate)) {
        return false;
    }
}

// Ensure SCRIPT_NAME behaves like Apache front-controller at root
$_SERVER['SCRIPT_NAME'] = '/index.php';
require __DIR__ . '/index.php';
return true;
