<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/NoSqlStore.php';

final class HookReceiver
{
    public static function handle(string $rawHookId, string $subpath): never
    {
        // Universal CORS headers so browser fetch/XHR webhooks always succeed
        $origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
        header('Access-Control-Allow-Origin: ' . qbl_sanitize_header_value($origin, '*'));
        header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, HEAD, OPTIONS');
        $reqHeaders = $_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS'] ?? 'Content-Type, Authorization, X-Requested-With';
        header('Access-Control-Allow-Headers: ' . qbl_sanitize_header_value($reqHeaders, '*'));
        header('Access-Control-Expose-Headers: X-QBLHook-Request-Id, X-QBLHook-Remaining');
        header('Access-Control-Max-Age: 86400');
        header('X-Content-Type-Options: nosniff');

        $method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');

        // Browser CORS preflight: reply 204 immediately without burning daily quota
        if ($method === 'OPTIONS' && isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD'])) {
            http_response_code(204);
            exit;
        }

        $hookId = qbl_normalize_uuid4($rawHookId);
        if ($hookId === null) {
            qbl_json_response([
                'error' => 'invalid_endpoint',
                'message' => 'Invalid QBLHook UUIDv4 endpoint.',
            ], 404);
        }

        $store = new NoSqlStore();

        // Read up to MAX_BODY_BYTES + 1 to detect truncation without exhausting memory
        $stream = fopen('php://input', 'rb');
        $bodyRaw = '';
        $truncated = false;
        if ($stream !== false) {
            $bodyRaw = (string) stream_get_contents($stream, NoSqlStore::MAX_BODY_BYTES + 1);
            fclose($stream);
            if (strlen($bodyRaw) > NoSqlStore::MAX_BODY_BYTES) {
                $truncated = true;
                $bodyRaw = substr($bodyRaw, 0, NoSqlStore::MAX_BODY_BYTES);
            }
        }

        $contentLength = isset($_SERVER['CONTENT_LENGTH']) && is_numeric($_SERVER['CONTENT_LENGTH'])
            ? (int) $_SERVER['CONTENT_LENGTH']
            : strlen($bodyRaw);

        $headers = self::collectHeaders();
        $contentType = (string) ($_SERVER['CONTENT_TYPE'] ?? ($headers['Content-Type'] ?? $headers['content-type'] ?? ''));

        $result = $store->recordIncomingRequest($hookId, [
            'method' => $method,
            'subpath' => $subpath,
            'full_uri' => (string) ($_SERVER['REQUEST_URI'] ?? ('/hook/' . $hookId . $subpath)),
            'query' => is_array($_GET) ? $_GET : [],
            'headers' => $headers,
            'ip' => self::detectClientIp(),
            'content_type' => $contentType,
            'size_bytes' => max($contentLength, strlen($bodyRaw)),
            'body_raw' => $bodyRaw,
            'body_truncated' => $truncated || ($contentLength > NoSqlStore::MAX_BODY_BYTES),
            'parsed_form' => !empty($_POST) ? $_POST : null,
        ]);

        if ($result['status'] === 'not_found') {
            qbl_json_response([
                'error' => 'endpoint_not_found',
                'message' => 'QBLHook endpoint does not exist or has been deleted.',
            ], 404);
        }

        if ($result['status'] === 'rate_limited') {
            $meta = $result['meta'];
            header('X-QBLHook-Remaining: 0');
            qbl_json_response([
                'error' => 'daily_limit_reached',
                'message' => sprintf(
                    'Daily request limit (%d/day) reached for this QBLHook endpoint.',
                    (int) ($meta['max_daily'] ?? 100)
                ),
                'limit' => (int) ($meta['max_daily'] ?? 100),
                'used_today' => (int) ($meta['used_today'] ?? 0),
                'resets_at' => $meta['resets_at'] ?? null,
            ], 429);
        }

        $meta = $result['meta'];
        $doc = $result['request'];
        $resp = is_array($meta['response'] ?? null) ? $meta['response'] : [];
        $statusCode = (int) ($resp['status_code'] ?? 200);
        if ($statusCode < 100 || $statusCode > 599) {
            $statusCode = 200;
        }
        $respContentType = qbl_sanitize_header_value(
            (string) ($resp['content_type'] ?? 'application/json'),
            'application/json'
        );
        $respBody = (string) ($resp['body'] ?? '');

        http_response_code($statusCode);
        header('Content-Type: ' . $respContentType);
        header('X-QBLHook-Request-Id: ' . $doc['id']);
        header('X-QBLHook-Remaining: ' . (string) ($meta['remaining_today'] ?? 0));

        if ($method !== 'HEAD' && $statusCode !== 204 && $statusCode !== 304) {
            echo $respBody;
        }
        exit;
    }

    private static function collectHeaders(): array
    {
        $headers = [];
        if (function_exists('getallheaders')) {
            $raw = getallheaders();
            if (is_array($raw)) {
                foreach ($raw as $k => $v) {
                    $headers[(string) $k] = (string) $v;
                }
            }
        }

        if ($headers === []) {
            foreach ($_SERVER as $key => $val) {
                if (!is_string($val)) {
                    continue;
                }
                if (str_starts_with($key, 'HTTP_')) {
                    $name = str_replace(' ', '-', ucwords(strtolower(str_replace('_', ' ', substr($key, 5)))));
                    $headers[$name] = $val;
                } elseif ($key === 'CONTENT_TYPE') {
                    $headers['Content-Type'] = $val;
                } elseif ($key === 'CONTENT_LENGTH') {
                    $headers['Content-Length'] = $val;
                }
            }
        }

        ksort($headers, SORT_NATURAL | SORT_FLAG_CASE);
        return $headers;
    }

    private static function detectClientIp(): string
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', (string) $_SERVER['HTTP_X_FORWARDED_FOR']);
            $candidate = trim($parts[0]);
            if (filter_var($candidate, FILTER_VALIDATE_IP)) {
                return $candidate;
            }
        }
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
        return filter_var($remote, FILTER_VALIDATE_IP) ? $remote : '127.0.0.1';
    }
}
