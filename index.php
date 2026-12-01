<?php
declare(strict_types=1);

require_once __DIR__ . '/src/bootstrap.php';
require_once __DIR__ . '/src/NoSqlStore.php';
require_once __DIR__ . '/src/ApiController.php';
require_once __DIR__ . '/src/HookReceiver.php';

$requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
$qPos = strpos($requestUri, '?');
$rawPathOnly = $qPos === false ? $requestUri : substr($requestUri, 0, $qPos);
$queryString = $qPos === false ? '' : substr($requestUri, $qPos + 1);
$decodedPath = rawurldecode($rawPathOnly);

// Reject path traversal or null bytes immediately before normalization
if (str_contains($decodedPath, '..') || str_contains($decodedPath, "\0")) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(['error' => 'forbidden', 'message' => 'Direct file access is forbidden.']);
    exit;
}

// Collapse any repeated slashes (e.g. ///data/..., //evil.com/foo.php) into a single canonical leading slash
$canonicalPath = '/' . ltrim((string) (preg_replace('#/+#', '/', $decodedPath) ?? '/'), '/');

$basePath = qbl_base_path();
if ($basePath !== '' && ($canonicalPath === $basePath || str_starts_with($canonicalPath, $basePath . '/'))) {
    $routePath = substr($canonicalPath, strlen($basePath));
    if ($routePath === '') {
        $routePath = '/';
    }
} else {
    $routePath = $canonicalPath;
}

// 1. Defense-in-depth: strictly forbid any .json, .lock, .md, dotfiles, or protected internal folders
if (
    preg_match('/\.(json|lock|md)$/i', $routePath) === 1
    || preg_match('#(^|/)\.(?!well-known/)#', $routePath) === 1
    || preg_match('#^/(data|src|views|tests|docs)(/|$)#i', $routePath) === 1
) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    header('X-Content-Type-Options: nosniff');
    echo json_encode(['error' => 'forbidden', 'message' => 'Direct file access is forbidden.']);
    exit;
}

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$qsSuffix = $queryString !== '' ? ('?' . $queryString) : '';

// 2. Clean URL enforcement: strip /index.php, /index.html, or .php/.html on GET requests (safe single-slash path only)
if ($method === 'GET' && preg_match('#^(.*)/index\.(php|html)$#i', $routePath, $m) === 1) {
    $cleanTarget = '/' . ltrim($basePath . ($m[1] !== '' ? $m[1] : '/'), '/');
    header('Location: ' . $cleanTarget . $qsSuffix, true, 301);
    exit;
}
if ($method === 'GET' && preg_match('#^(/[^\s?]+?)\.(php|html)$#i', $routePath, $m) === 1) {
    $cleanTarget = '/' . ltrim($basePath . $m[1], '/');
    header('Location: ' . $cleanTarget . $qsSuffix, true, 301);
    exit;
}

$trimmed = trim($routePath, '/');
$segments = $trimmed === '' ? [] : explode('/', $trimmed);

// Route: / -> Landing view
if ($segments === []) {
    require QBL_ROOT_DIR . '/views/landing.php';
    exit;
}

// Route: /api/* -> JSON API controller
if ($segments[0] === 'api') {
    ApiController::handle($method, array_slice($segments, 1));
}

// Route: /hook/{uuid}[/{subpath...}] -> Webhook receiver
if ($segments[0] === 'hook' && isset($segments[1])) {
    $hookId = $segments[1];
    $rest = array_slice($segments, 2);
    $subpath = $rest === [] ? '' : ('/' . implode('/', $rest));
    HookReceiver::handle($hookId, $subpath);
}

// Route: /inspect/{uuid} -> CordDrop Inspector UI
if ($segments[0] === 'inspect' && count($segments) === 2) {
    $hookId = qbl_normalize_uuid4($segments[1]);
    $store = new NoSqlStore();
    $initialHook = $hookId !== null ? $store->getHook($hookId) : null;
    if ($initialHook === null) {
        http_response_code(404);
    }
    require QBL_ROOT_DIR . '/views/inspect.php';
    exit;
}

// Fallback 404
http_response_code(404);
$hookId = null;
$initialHook = null;
$isNotFoundPage = true;
require QBL_ROOT_DIR . '/views/landing.php';
