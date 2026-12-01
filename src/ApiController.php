<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';
require_once __DIR__ . '/NoSqlStore.php';

final class ApiController
{
    public static function handle(string $method, array $segments): never
    {
        if (isset($_SERVER['HTTP_ORIGIN'])) {
            header('Access-Control-Allow-Origin: ' . qbl_sanitize_header_value($_SERVER['HTTP_ORIGIN'], '*'));
            header('Access-Control-Allow-Credentials: true');
        } else {
            header('Access-Control-Allow-Origin: *');
        }
        header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
        header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

        if ($method === 'OPTIONS') {
            http_response_code(204);
            exit;
        }

        $store = new NoSqlStore();

        // Route: /api/hooks[...]
        if (($segments[0] ?? '') !== 'hooks') {
            qbl_json_response(['error' => 'not_found', 'message' => 'Unknown API endpoint.'], 404);
        }

        // POST /api/hooks -> Create new UUIDv4 webhook endpoint
        if (count($segments) === 1 && $method === 'POST') {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
            if (!$store->checkCreationRateLimit($ip, 20)) {
                qbl_json_response([
                    'error' => 'rate_limit_exceeded',
                    'message' => 'Too many webhook endpoints created from this IP (max 20/hour). Please try again later.',
                ], 429);
            }

            $input = self::readJsonInput();
            $meta = $store->createHook($input);
            $baseUrl = qbl_base_url();

            qbl_json_response([
                'id' => $meta['id'],
                'inspect_url' => $baseUrl . '/inspect/' . $meta['id'],
                'hook_url' => $baseUrl . '/hook/' . $meta['id'],
                'meta' => $meta,
            ], 201);
        }

        // Routes requiring {uuid} at $segments[1]
        $hookId = qbl_normalize_uuid4($segments[1] ?? null);
        if ($hookId === null) {
            qbl_json_response(['error' => 'invalid_uuid', 'message' => 'Endpoint ID must be a valid UUIDv4.'], 400);
        }

        // GET /api/hooks/{uuid}
        if (count($segments) === 2 && $method === 'GET') {
            $hook = $store->getHook($hookId);
            if ($hook === null) {
                qbl_json_response(['error' => 'not_found', 'message' => 'Webhook endpoint not found.'], 404);
            }

            $afterMs = isset($_GET['after']) && is_numeric($_GET['after']) ? (int) $_GET['after'] : null;
            $limit = isset($_GET['limit']) && is_numeric($_GET['limit']) ? (int) $_GET['limit'] : 100;
            $requests = $store->listRequests($hookId, $limit, $afterMs);

            qbl_json_response([
                'hook' => $hook,
                'requests' => $requests,
                'server_time_ms' => (int) round(microtime(true) * 1000),
            ], 200);
        }

        // DELETE /api/hooks/{uuid}
        if (count($segments) === 2 && $method === 'DELETE') {
            if (!$store->deleteHook($hookId)) {
                qbl_json_response(['error' => 'not_found', 'message' => 'Webhook endpoint not found.'], 404);
            }
            qbl_json_response(['deleted' => true, 'id' => $hookId], 200);
        }

        // POST /api/hooks/{uuid}/clear
        if (count($segments) === 3 && $segments[2] === 'clear' && $method === 'POST') {
            if (!$store->clearRequests($hookId)) {
                qbl_json_response(['error' => 'not_found', 'message' => 'Webhook endpoint not found.'], 404);
            }
            $hook = $store->getHook($hookId);
            qbl_json_response(['cleared' => true, 'hook' => $hook], 200);
        }

        // POST /api/hooks/{uuid}/settings
        if (count($segments) === 3 && $segments[2] === 'settings' && $method === 'POST') {
            $input = self::readJsonInput();
            $updated = $store->updateHookSettings($hookId, $input);
            if ($updated === null) {
                qbl_json_response(['error' => 'not_found', 'message' => 'Webhook endpoint not found.'], 404);
            }
            qbl_json_response(['updated' => true, 'hook' => $updated], 200);
        }

        // /api/hooks/{uuid}/requests/{reqUuid}
        if (count($segments) === 4 && $segments[2] === 'requests') {
            $reqId = qbl_normalize_uuid4($segments[3] ?? null);
            if ($reqId === null) {
                qbl_json_response(['error' => 'invalid_uuid', 'message' => 'Request ID must be a valid UUIDv4.'], 400);
            }

            if ($method === 'GET') {
                $doc = $store->getRequest($hookId, $reqId);
                if ($doc === null) {
                    qbl_json_response(['error' => 'not_found', 'message' => 'Captured request not found.'], 404);
                }
                qbl_json_response(['request' => $doc], 200);
            }

            if ($method === 'DELETE') {
                if (!$store->deleteRequest($hookId, $reqId)) {
                    qbl_json_response(['error' => 'not_found', 'message' => 'Captured request not found.'], 404);
                }
                qbl_json_response(['deleted' => true, 'id' => $reqId], 200);
            }
        }

        qbl_json_response(['error' => 'method_not_allowed', 'message' => 'Unsupported API route or method.'], 405);
    }

    private static function readJsonInput(): array
    {
        $raw = (string) file_get_contents('php://input');
        if ($raw === '') {
            return is_array($_POST) ? $_POST : [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }
}
