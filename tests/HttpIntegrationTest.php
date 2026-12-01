<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$rootDir = dirname(__DIR__);
$routerFile = $rootDir . '/router.php';
assert(is_file($routerFile), 'router.php must exist');

$tmpDataDir = sys_get_temp_dir() . '/qblhook_http_test_' . bin2hex(random_bytes(6));
mkdir($tmpDataDir, 0775, true);

function rmTree(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $p = $dir . '/' . $item;
        is_dir($p) ? rmTree($p) : @unlink($p);
    }
    @rmdir($dir);
}

/**
 * Simple cURL helper returning ['status' => int, 'headers' => array<string,string>, 'body' => string].
 */
function httpReq(string $method, string $url, ?string $body = null, array $headers = []): array
{
    $ch = curl_init($url);
    $respHeaders = [];
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => $method,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_TIMEOUT => 5,
        CURLOPT_HEADERFUNCTION => static function ($ch, string $line) use (&$respHeaders): int {
            $parts = explode(':', $line, 2);
            if (count($parts) === 2) {
                $respHeaders[strtolower(trim($parts[0]))] = trim($parts[1]);
            }
            return strlen($line);
        },
    ]);
    if ($body !== null) {
        curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
    }
    if ($headers !== []) {
        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    }
    $out = (string) curl_exec($ch);
    $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    unset($ch);

    return ['status' => $code, 'headers' => $respHeaders, 'body' => $out];
}

// Pick random free localhost port
$sock = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
assert($sock !== false, "Could not bind ephemeral port: $errstr");
$addr = stream_socket_get_name($sock, false);
fclose($sock);
$port = (int) substr((string) $addr, strrpos((string) $addr, ':') + 1);
$baseUrl = "http://127.0.0.1:$port";

$cmd = sprintf(
    'QBLHOOK_DATA_DIR=%s php -S 127.0.0.1:%d %s >/dev/null 2>&1 & echo $!',
    escapeshellarg($tmpDataDir),
    $port,
    escapeshellarg($routerFile)
);
$pid = (int) trim((string) shell_exec($cmd));
assert($pid > 0, 'Failed to launch php -S test server');

try {
    // Wait until server accepts connections
    $ready = false;
    for ($i = 0; $i < 30; $i++) {
        $probe = @fsockopen('127.0.0.1', $port, $e1, $e2, 0.1);
        if ($probe !== false) {
            fclose($probe);
            $ready = true;
            break;
        }
        usleep(50000);
    }
    assert($ready === true, 'PHP built-in server did not become ready');

    // 1. Create hook via POST /api/hooks
    $createRes = httpReq('POST', "$baseUrl/api/hooks", json_encode([
        'label' => 'Order Hook',
        'max_daily' => 2,
    ]), ['Content-Type: application/json']);
    assert($createRes['status'] === 201, 'POST /api/hooks must return 201, got ' . $createRes['status']);
    $created = json_decode($createRes['body'], true);
    assert(is_array($created) && qbl_is_uuid4($created['id'] ?? null), 'Created id must be UUIDv4');
    $hookId = $created['id'];
    assert(str_ends_with($created['inspect_url'], "/inspect/$hookId"), 'Clean inspect_url expected');
    assert(str_ends_with($created['hook_url'], "/hook/$hookId"), 'Clean hook_url expected');

    // 2. Public .json and /data lockdown + malformed triple-slash / encoded-slash / traversal probes
    $metaProbe = httpReq('GET', "$baseUrl/data/hooks/$hookId/meta.json");
    assert($metaProbe['status'] === 403, 'Direct .json inside /data must return 403, got ' . $metaProbe['status']);
    $tripleSlashProbe = httpReq('GET', "$baseUrl///data/hooks/$hookId/meta.json");
    assert($tripleSlashProbe['status'] === 403, 'Triple-slash ///data/.../meta.json must return 403, got ' . $tripleSlashProbe['status']);
    $encodedSlashProbe = httpReq('GET', "$baseUrl/%2fdata/index.php");
    assert($encodedSlashProbe['status'] === 403, 'Encoded slash /%2fdata must return 403, got ' . $encodedSlashProbe['status']);
    $traversalProbe = httpReq('GET', "$baseUrl/api/hooks/..%5c..%5cetc/passwd");
    assert($traversalProbe['status'] === 403 || $traversalProbe['status'] === 400, 'Traversal probe must return 403/400, got ' . $traversalProbe['status']);
    $invalidUuidProbe = httpReq('GET', "$baseUrl/api/hooks/not-a-uuid4");
    assert($invalidUuidProbe['status'] === 400, 'Non-UUIDv4 API lookup must return 400');
    $anyJsonProbe = httpReq('GET', "$baseUrl/anything.json");
    assert($anyJsonProbe['status'] === 403, 'Any .json URL must return 403, got ' . $anyJsonProbe['status']);
    $srcProbe = httpReq('GET', "$baseUrl/src/bootstrap.php");
    assert($srcProbe['status'] === 403, '/src must return 403, got ' . $srcProbe['status']);

    // Open-redirect protection on encoded protocol-relative .php URLs
    $openRedirProbe = httpReq('GET', "$baseUrl/%2fevil.com/foo.php");
    $loc = $openRedirProbe['headers']['location'] ?? '';
    assert(!str_starts_with($loc, '//'), "Protocol-relative open redirect must never occur, got Location: $loc");

    // Management API must NOT reflect arbitrary Origin with Access-Control-Allow-Credentials: true
    $corsApiProbe = httpReq('GET', "$baseUrl/api/hooks/$hookId", null, ['Origin: https://evil.example']);
    assert(!isset($corsApiProbe['headers']['access-control-allow-credentials']), 'API must not allow cross-origin credentials');
    assert(($corsApiProbe['headers']['access-control-allow-origin'] ?? '') !== 'https://evil.example', 'API must not reflect untrusted Origin');

    // 3. Direct /index.php strips extension via 301 redirect
    $redir = httpReq('GET', "$baseUrl/index.php");
    assert($redir['status'] === 301, 'GET /index.php must 301 redirect, got ' . $redir['status']);

    // 4. Browser CORS preflight OPTIONS does not consume daily quota (Review Focus #3)
    $preflight = httpReq('OPTIONS', "$baseUrl/hook/$hookId", null, [
        'Origin: https://example.com',
        'Access-Control-Request-Method: POST',
        'Access-Control-Request-Headers: Content-Type',
    ]);
    assert($preflight['status'] === 204, 'CORS preflight must return 204, got ' . $preflight['status']);
    assert(isset($preflight['headers']['access-control-allow-origin']), 'CORS header missing on preflight');

    // 5. Send 2 webhooks within quota (max_daily = 2), 3rd hits 429
    $w1 = httpReq('POST', "$baseUrl/hook/$hookId/payment?order=99", '{"amount":4500}', [
        'Content-Type: application/json',
        'X-Custom-Sig: abc123',
    ]);
    assert($w1['status'] === 200, 'Webhook #1 must return 200');
    $req1Id = $w1['headers']['x-qblhook-request-id'] ?? '';
    assert(qbl_is_uuid4($req1Id), 'X-QBLHook-Request-Id header must be UUIDv4');

    $w2 = httpReq('PUT', "$baseUrl/hook/$hookId", 'plain-body', ['Content-Type: text/plain']);
    assert($w2['status'] === 200, 'Webhook #2 must return 200');

    $w3 = httpReq('POST', "$baseUrl/hook/$hookId", '{}', ['Content-Type: application/json']);
    assert($w3['status'] === 429, 'Webhook #3 over max_daily=2 must return 429, got ' . $w3['status']);
    $w3Json = json_decode($w3['body'], true);
    assert(($w3Json['error'] ?? '') === 'daily_limit_reached');

    // 6. Inspect API returns metadata + captured requests
    $inspectApi = httpReq('GET', "$baseUrl/api/hooks/$hookId");
    assert($inspectApi['status'] === 200);
    $inspectData = json_decode($inspectApi['body'], true);
    assert($inspectData['hook']['used_today'] === 2);
    assert($inspectData['hook']['max_daily'] === 2);
    assert(count($inspectData['requests']) === 2);
    assert($inspectData['requests'][1]['subpath'] === '/payment');
    assert(($inspectData['requests'][1]['query']['order'] ?? '') === '99');

    // Clear history over HTTP preserves daily quota (Review Focus #2)
    $clearRes = httpReq('POST', "$baseUrl/api/hooks/$hookId/clear");
    assert($clearRes['status'] === 200);
    $wAfterClear = httpReq('POST', "$baseUrl/hook/$hookId", '{}', ['Content-Type: application/json']);
    assert($wAfterClear['status'] === 429, 'POST /clear must NOT reset daily quota over HTTP');

    // 7. Update settings with header-injection attempt & higher daily limit (Review Focus #5)
    $upd = httpReq('POST', "$baseUrl/api/hooks/$hookId/settings", json_encode([
        'label' => 'Order Hook v2',
        'max_daily' => 5,
        'status_code' => 201,
        'content_type' => "text/plain\r\nX-Injected: yes",
        'body' => 'Created OK',
    ]), ['Content-Type: application/json']);
    assert($upd['status'] === 200);

    // Non-scalar JSON input over HTTP must not break JSON response with PHP warnings
    $badScalarRes = httpReq('POST', "$baseUrl/api/hooks", '{"label":["arr"],"body":{"nested":1},"max_daily":5}', ['Content-Type: application/json']);
    assert($badScalarRes['status'] === 201);
    assert(is_array(json_decode($badScalarRes['body'], true)), 'API output must remain valid JSON on array inputs');

    // Direct non-preflight OPTIONS & binary non-UTF8 payload over HTTP
    $directOpts = httpReq('OPTIONS', "$baseUrl/hook/$hookId/direct-opt");
    assert($directOpts['status'] === 201, 'Direct non-preflight OPTIONS must be captured');

    $w4 = httpReq('POST', "$baseUrl/hook/$hookId", "\xFF\xFEbinary-payload");
    assert($w4['status'] === 201, 'Updated status_code 201 expected, got ' . $w4['status']);
    assert($w4['body'] === 'Created OK');
    assert(!isset($w4['headers']['x-injected']), 'CRLF header injection must be stripped');

    // Raw Summary tab present in Inspector HTML
    $inspectCheck = httpReq('GET', "$baseUrl/inspect/$hookId");
    assert(str_contains($inspectCheck['body'], 'data-detail-tab="raw"'), 'Inspector must include Raw Summary detail tab');

    // Clean HTML routes return 200 and include CordDrop design tokens + QBL favicon + UUIDv4 config + Open-Source branding
    $readmeProbe = httpReq('GET', "$baseUrl/README.md");
    assert($readmeProbe['status'] === 403, 'Direct /README.md HTTP request must return 403');
    assert(is_file($rootDir . '/README.md') && is_file($rootDir . '/LICENSE'), 'Open-source README.md and LICENSE must exist');

    $landingHtml = httpReq('GET', "$baseUrl/");
    assert($landingHtml['status'] === 200);
    assert(str_contains($landingHtml['body'], 'code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png'), 'Landing must reference QBL favicon');
    assert(str_contains($landingHtml['body'], 'corddrop-canvas'), 'Landing must use CordDrop canvas class');
    assert(str_contains($landingHtml['body'], 'max="100"'), 'Landing must enforce max="100" daily request input');
    assert(stripos($landingHtml['body'], 'github.com/IqbalMind/qblhook') !== false, 'Landing must link to GitHub open-source repo');

    $inspectHtml = httpReq('GET', "$baseUrl/inspect/$hookId");
    assert($inspectHtml['status'] === 200);
    assert(str_contains($inspectHtml['body'], 'glass-sidebar'), 'Inspector must render CordDrop glass-sidebar');
    assert(str_contains($inspectHtml['body'], $hookId), 'Inspector must bootstrap UUIDv4 hookId');
    assert(str_contains($inspectHtml['body'], 'QBLHOOK_CONFIG'), 'Inspector must expose QBLHOOK_CONFIG');
    assert(str_contains($inspectHtml['body'], 'data-nav-tab="about"'), 'Inspector must include CordDrop About tab');

    echo "HttpIntegrationTest OK\n";
} finally {
    if ($pid > 0) {
        posix_kill($pid, SIGTERM);
    }
    rmTree($tmpDataDir);
}
