<?php
declare(strict_types=1);

require_once __DIR__ . '/bootstrap.php';

final class NoSqlStore
{
    public const MAX_BODY_BYTES = 262144; // 256 KB
    public const MAX_STORED_REQUESTS = 200;

    private string $dataDir;
    private string $hooksDir;
    private string $rateDir;

    public function __construct(?string $dataDir = null)
    {
        $this->dataDir = rtrim($dataDir ?? QBL_DATA_DIR, '/\\');
        $this->hooksDir = $this->dataDir . '/hooks';
        $this->rateDir = $this->dataDir . '/.ratelimits';

        if (!is_dir($this->hooksDir)) {
            @mkdir($this->hooksDir, 0775, true);
        }
        if (!is_dir($this->rateDir)) {
            @mkdir($this->rateDir, 0775, true);
        }
    }

    /**
     * Enforce per-IP hourly creation rate limit using an exclusive file lock.
     */
    public function checkCreationRateLimit(string $ip, int $maxPerHour = 20): bool
    {
        $hash = md5($ip ?: '127.0.0.1');
        $lockPath = $this->rateDir . '/' . $hash . '.lock';
        $jsonPath = $this->rateDir . '/' . $hash . '.json';

        $lockFp = fopen($lockPath, 'c+');
        if ($lockFp === false) {
            return true;
        }

        try {
            if (!flock($lockFp, LOCK_EX)) {
                return true;
            }

            $now = time();
            $timestamps = [];
            if (is_file($jsonPath)) {
                $decoded = json_decode((string) file_get_contents($jsonPath), true);
                if (is_array($decoded)) {
                    $timestamps = array_values(array_filter(
                        $decoded,
                        static fn($ts): bool => is_int($ts) && ($now - $ts) < 3600
                    ));
                }
            }

            if (count($timestamps) >= $maxPerHour) {
                return false;
            }

            $timestamps[] = $now;
            $this->atomicWriteJson($jsonPath, $timestamps);
            return true;
        } finally {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
    }

    /**
     * Create a new UUIDv4 webhook endpoint document.
     */
    public function createHook(array $input): array
    {
        $id = qbl_uuid4();
        $hookDir = $this->hooksDir . '/' . $id;
        $reqDir = $hookDir . '/requests';

        mkdir($reqDir, 0775, true);

        $label = $this->sanitizeLabel($this->coerceString($input['label'] ?? ''));
        $maxDaily = $this->clampDailyLimit($input['max_daily'] ?? 100);
        $statusCode = $this->clampStatusCode($input['status_code'] ?? 200);
        $contentType = qbl_sanitize_header_value(
            substr($this->coerceString($input['content_type'] ?? 'application/json', 'application/json'), 0, 120),
            'application/json'
        );
        $body = array_key_exists('body', $input)
            ? substr($this->coerceBodyString($input['body']), 0, 32768)
            : '{"ok":true,"received_by":"QBLHook"}';

        $today = gmdate('Y-m-d');
        $meta = [
            'id' => $id,
            'label' => $label,
            'created_at' => gmdate('Y-m-d\TH:i:s\Z'),
            'max_daily' => $maxDaily,
            'quota' => [
                'date' => $today,
                'count' => 0,
            ],
            'response' => [
                'status_code' => $statusCode,
                'content_type' => $contentType,
                'body' => $body,
            ],
            'total_received' => 0,
        ];

        $this->atomicWriteJson($hookDir . '/meta.json', $meta);

        return $this->decorateMeta($meta);
    }

    /**
     * Retrieve endpoint metadata by UUIDv4, or null if invalid/missing.
     */
    public function getHook(string $hookId): ?array
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return null;
        }

        $metaPath = $this->hooksDir . '/' . $id . '/meta.json';
        if (!is_file($metaPath)) {
            return null;
        }

        $raw = @file_get_contents($metaPath);
        if ($raw === false) {
            return null;
        }

        $meta = json_decode($raw, true);
        if (!is_array($meta)) {
            return null;
        }

        return $this->decorateMeta($meta);
    }

    /**
     * Atomically update endpoint label, daily limit (1..100), and custom HTTP response.
     */
    public function updateHookSettings(string $hookId, array $input): ?array
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return null;
        }

        $hookDir = $this->hooksDir . '/' . $id;
        $metaPath = $hookDir . '/meta.json';
        if (!is_file($metaPath)) {
            return null;
        }

        $lockFp = fopen($hookDir . '/quota.lock', 'c+');
        if ($lockFp === false) {
            return null;
        }

        try {
            if (!flock($lockFp, LOCK_EX)) {
                return null;
            }

            $meta = json_decode((string) @file_get_contents($metaPath), true);
            if (!is_array($meta)) {
                return null;
            }

            if (array_key_exists('label', $input)) {
                $meta['label'] = $this->sanitizeLabel($this->coerceString($input['label']));
            }
            if (array_key_exists('max_daily', $input)) {
                $meta['max_daily'] = $this->clampDailyLimit($input['max_daily']);
            }

            $response = is_array($meta['response'] ?? null) ? $meta['response'] : [];
            if (array_key_exists('status_code', $input)) {
                $response['status_code'] = $this->clampStatusCode($input['status_code']);
            }
            if (array_key_exists('content_type', $input)) {
                $response['content_type'] = qbl_sanitize_header_value(
                    substr($this->coerceString($input['content_type'], 'application/json'), 0, 120),
                    'application/json'
                );
            }
            if (array_key_exists('body', $input)) {
                $response['body'] = substr($this->coerceBodyString($input['body']), 0, 32768);
            }
            $meta['response'] = $response;

            $this->atomicWriteJson($metaPath, $meta);
            return $this->decorateMeta($meta);
        } finally {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }
    }

    /**
     * Atomically check daily quota and record an incoming webhook request document.
     *
     * @return array{status: 'not_found'|'rate_limited'|'recorded', meta?: array, request?: array}
     */
    public function recordIncomingRequest(string $hookId, array $reqData): array
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return ['status' => 'not_found'];
        }

        $hookDir = $this->hooksDir . '/' . $id;
        $metaPath = $hookDir . '/meta.json';
        $reqDir = $hookDir . '/requests';

        if (!is_file($metaPath)) {
            return ['status' => 'not_found'];
        }

        $lockFp = fopen($hookDir . '/quota.lock', 'c+');
        if ($lockFp === false) {
            return ['status' => 'not_found'];
        }

        $decoratedMeta = null;
        try {
            if (!flock($lockFp, LOCK_EX)) {
                return ['status' => 'not_found'];
            }

            $meta = json_decode((string) @file_get_contents($metaPath), true);
            if (!is_array($meta)) {
                return ['status' => 'not_found'];
            }

            $today = gmdate('Y-m-d');
            $quota = is_array($meta['quota'] ?? null) ? $meta['quota'] : ['date' => $today, 'count' => 0];
            if (($quota['date'] ?? '') !== $today) {
                $quota['date'] = $today;
                $quota['count'] = 0;
            }

            $maxDaily = $this->clampDailyLimit($meta['max_daily'] ?? 100);
            $meta['max_daily'] = $maxDaily;

            if ((int) $quota['count'] >= $maxDaily) {
                $meta['quota'] = $quota;
                return [
                    'status' => 'rate_limited',
                    'meta' => $this->decorateMeta($meta),
                ];
            }

            $quota['count'] = (int) $quota['count'] + 1;
            $meta['quota'] = $quota;
            $meta['total_received'] = (int) ($meta['total_received'] ?? 0) + 1;

            $this->atomicWriteJson($metaPath, $meta);
            $decoratedMeta = $this->decorateMeta($meta);
        } finally {
            @flock($lockFp, LOCK_UN);
            @fclose($lockFp);
        }

        if (!is_dir($reqDir)) {
            @mkdir($reqDir, 0775, true);
        }

        $reqId = qbl_uuid4();
        $microFloat = microtime(true);
        $timestampMs = (int) round($microFloat * 1000);
        $microSortable = sprintf('%016d', (int) round($microFloat * 1000000));

        $rawBody = (string) ($reqData['body_raw'] ?? '');
        $reportedSize = isset($reqData['size_bytes']) ? (int) $reqData['size_bytes'] : strlen($rawBody);
        $truncated = !empty($reqData['body_truncated']) || strlen($rawBody) > self::MAX_BODY_BYTES || $reportedSize > self::MAX_BODY_BYTES;
        if (strlen($rawBody) > self::MAX_BODY_BYTES) {
            $rawBody = substr($rawBody, 0, self::MAX_BODY_BYTES);
        }

        $dt = \DateTimeImmutable::createFromFormat('U.u', sprintf('%.6F', $microFloat), new \DateTimeZone('UTC'));
        $receivedIso = $dt ? $dt->format('Y-m-d\TH:i:s.v\Z') : gmdate('Y-m-d\TH:i:s\Z');

        $doc = [
            'id' => $reqId,
            'hook_id' => $id,
            'received_at' => $receivedIso,
            'timestamp_ms' => $timestampMs,
            'method' => strtoupper((string) ($reqData['method'] ?? 'GET')),
            'subpath' => (string) ($reqData['subpath'] ?? ''),
            'full_uri' => (string) ($reqData['full_uri'] ?? ''),
            'query' => is_array($reqData['query'] ?? null) ? $reqData['query'] : [],
            'headers' => is_array($reqData['headers'] ?? null) ? $reqData['headers'] : [],
            'ip' => (string) ($reqData['ip'] ?? '127.0.0.1'),
            'content_type' => (string) ($reqData['content_type'] ?? ''),
            'size_bytes' => max(0, $reportedSize),
            'body_raw' => $rawBody,
            'body_truncated' => $truncated,
            'parsed_form' => is_array($reqData['parsed_form'] ?? null) && !empty($reqData['parsed_form'])
                ? $reqData['parsed_form']
                : null,
        ];

        $reqFile = $reqDir . '/' . $microSortable . '_' . $reqId . '.json';
        $this->atomicWriteJson($reqFile, $doc);
        $this->pruneOldRequests($reqDir);

        return [
            'status' => 'recorded',
            'meta' => $decoratedMeta,
            'request' => $doc,
        ];
    }

    /**
     * List captured requests newest-first, optionally filtered to timestamp_ms > $afterMs.
     */
    public function listRequests(string $hookId, int $limit = 100, ?int $afterMs = null): array
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return [];
        }

        $reqDir = $this->hooksDir . '/' . $id . '/requests';
        if (!is_dir($reqDir)) {
            return [];
        }

        $files = glob($reqDir . '/*.json') ?: [];
        if ($files === []) {
            return [];
        }

        rsort($files, SORT_STRING);
        $limit = max(1, min(self::MAX_STORED_REQUESTS, $limit));
        $results = [];

        foreach ($files as $file) {
            if (count($results) >= $limit) {
                break;
            }
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $doc = json_decode($raw, true);
            if (!is_array($doc)) {
                continue;
            }
            if ($afterMs !== null && (int) ($doc['timestamp_ms'] ?? 0) < $afterMs) {
                // Strictly older than cursor (< $afterMs); same-ms items are returned and deduplicated by UUID on client.
                break;
            }
            $results[] = $doc;
        }

        return $results;
    }

    /**
     * Fetch a single request document by UUIDv4.
     */
    public function getRequest(string $hookId, string $reqId): ?array
    {
        $file = $this->findRequestFile($hookId, $reqId);
        if ($file === null) {
            return null;
        }

        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }

        $doc = json_decode($raw, true);
        return is_array($doc) ? $doc : null;
    }

    /**
     * Delete a single request document by UUIDv4.
     */
    public function deleteRequest(string $hookId, string $reqId): bool
    {
        $file = $this->findRequestFile($hookId, $reqId);
        if ($file === null) {
            return false;
        }

        return @unlink($file);
    }

    /**
     * Clear all stored request documents without resetting today's quota count.
     */
    public function clearRequests(string $hookId): bool
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return false;
        }

        $hookDir = $this->hooksDir . '/' . $id;
        if (!is_file($hookDir . '/meta.json')) {
            return false;
        }

        $reqDir = $hookDir . '/requests';
        if (is_dir($reqDir)) {
            foreach (glob($reqDir . '/*.json') ?: [] as $file) {
                @unlink($file);
            }
        }

        return true;
    }

    /**
     * Delete an entire webhook endpoint and all of its stored documents.
     */
    public function deleteHook(string $hookId): bool
    {
        $id = qbl_normalize_uuid4($hookId);
        if ($id === null) {
            return false;
        }

        $hookDir = $this->hooksDir . '/' . $id;
        if (!is_dir($hookDir)) {
            return false;
        }

        $this->removeDirectory($hookDir);
        return !is_dir($hookDir);
    }

    private function findRequestFile(string $hookId, string $reqId): ?string
    {
        $hid = qbl_normalize_uuid4($hookId);
        $rid = qbl_normalize_uuid4($reqId);
        if ($hid === null || $rid === null) {
            return null;
        }

        $reqDir = $this->hooksDir . '/' . $hid . '/requests';
        if (!is_dir($reqDir)) {
            return null;
        }

        $matches = glob($reqDir . '/*_' . $rid . '.json') ?: [];
        return $matches[0] ?? null;
    }

    private function pruneOldRequests(string $reqDir): void
    {
        $files = glob($reqDir . '/*.json') ?: [];
        if (count($files) <= self::MAX_STORED_REQUESTS) {
            return;
        }

        rsort($files, SORT_STRING);
        $stale = array_slice($files, self::MAX_STORED_REQUESTS);
        foreach ($stale as $file) {
            @unlink($file);
        }
    }

    private function decorateMeta(array $meta): array
    {
        $today = gmdate('Y-m-d');
        $quota = is_array($meta['quota'] ?? null) ? $meta['quota'] : ['date' => $today, 'count' => 0];
        $usedToday = (($quota['date'] ?? '') === $today) ? (int) ($quota['count'] ?? 0) : 0;

        $tomorrow = (new \DateTimeImmutable('tomorrow 00:00:00', new \DateTimeZone('UTC')))->format('Y-m-d\TH:i:s\Z');

        $meta['used_today'] = $usedToday;
        $meta['remaining_today'] = max(0, (int) ($meta['max_daily'] ?? 100) - $usedToday);
        $meta['resets_at'] = $tomorrow;

        return $meta;
    }

    private function clampDailyLimit(mixed $val): int
    {
        $num = is_numeric($val) ? (int) $val : 100;
        return max(1, min(100, $num));
    }

    private function clampStatusCode(mixed $val): int
    {
        $code = is_numeric($val) ? (int) $val : 200;
        return ($code >= 100 && $code <= 599) ? $code : 200;
    }

    private function sanitizeLabel(string $label): string
    {
        $clean = trim(preg_replace('/[\x00-\x1F\x7F]/u', '', $label) ?? '');
        return mb_substr($clean, 0, 80);
    }

    private function coerceString(mixed $val, string $fallback = ''): string
    {
        if (is_string($val)) {
            return $val;
        }
        if (is_int($val) || is_float($val) || is_bool($val)) {
            return (string) $val;
        }
        return $fallback;
    }

    private function coerceBodyString(mixed $val): string
    {
        if (is_string($val)) {
            return $val;
        }
        if (is_int($val) || is_float($val) || is_bool($val)) {
            return (string) $val;
        }
        if (is_array($val)) {
            $enc = json_encode($val, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
            return $enc !== false ? $enc : '';
        }
        return '';
    }

    private function atomicWriteJson(string $targetPath, array $data): void
    {
        $encoded = json_encode(
            $data,
            JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_PRETTY_PRINT
        );
        if ($encoded === false) {
            $encoded = '{}';
        }

        $tmpPath = $targetPath . '.tmp.' . bin2hex(random_bytes(4));
        file_put_contents($tmpPath, $encoded, LOCK_EX);
        rename($tmpPath, $targetPath);
    }

    private function removeDirectory(string $dir): void
    {
        foreach (scandir($dir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }
            $path = $dir . '/' . $entry;
            if (is_dir($path) && !is_link($path)) {
                $this->removeDirectory($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
