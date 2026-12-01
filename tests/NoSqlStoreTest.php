<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';
if (file_exists(__DIR__ . '/../src/NoSqlStore.php')) {
    require_once __DIR__ . '/../src/NoSqlStore.php';
}

$tmpDir = sys_get_temp_dir() . '/qblhook_store_test_' . bin2hex(random_bytes(6));
mkdir($tmpDir, 0775, true);

function cleanupDir(string $dir): void
{
    if (!is_dir($dir)) {
        return;
    }
    foreach (scandir($dir) ?: [] as $item) {
        if ($item === '.' || $item === '..') {
            continue;
        }
        $p = $dir . '/' . $item;
        is_dir($p) ? cleanupDir($p) : @unlink($p);
    }
    @rmdir($dir);
}

try {
    $store = new NoSqlStore($tmpDir);

    // 1. Creation & max_daily clamping (1..100) + UUIDv4 validation
    $hMin = $store->createHook(['label' => 'Min Hook', 'max_daily' => 0]);
    assert(qbl_is_uuid4($hMin['id']) === true, 'Hook ID must be UUIDv4');
    assert($hMin['max_daily'] === 1, 'max_daily 0 must clamp to 1');

    $hMax = $store->createHook(['label' => 'Max Hook', 'max_daily' => 500]);
    assert($hMax['max_daily'] === 100, 'max_daily 500 must clamp to 100');

    // 2. Quota enforcement (max_daily = 3) + binary & oversized payload handling
    $hook = $store->createHook(['label' => 'Quota Test', 'max_daily' => 3]);
    $hid = $hook['id'];

    // Hit 1: binary non-UTF8 payload
    $r1 = $store->recordIncomingRequest($hid, [
        'method' => 'POST',
        'subpath' => '/binary',
        'full_uri' => "/hook/$hid/binary",
        'query' => ['a' => '1'],
        'headers' => ['Content-Type' => 'application/octet-stream'],
        'ip' => '127.0.0.1',
        'content_type' => 'application/octet-stream',
        'body_raw' => "\xFF\xFE\x00payload",
    ]);
    assert($r1['status'] === 'recorded');
    assert(qbl_is_uuid4($r1['request']['id']) === true, 'Request ID must be UUIDv4');
    assert($r1['meta']['used_today'] === 1);

    // Hit 2: oversized payload (> 262144 bytes)
    $bigBody = str_repeat('A', 270000);
    $r2 = $store->recordIncomingRequest($hid, [
        'method' => 'POST',
        'subpath' => '',
        'full_uri' => "/hook/$hid",
        'body_raw' => $bigBody,
        'size_bytes' => strlen($bigBody),
    ]);
    assert($r2['status'] === 'recorded');
    assert($r2['request']['body_truncated'] === true, 'Body > 256KB must mark body_truncated true');
    assert(strlen($r2['request']['body_raw']) === 262144, 'Stored body must cap at 262144 bytes');

    // Hit 3: reaches 3/3
    $r3 = $store->recordIncomingRequest($hid, [
        'method' => 'GET',
        'subpath' => '/ping',
        'full_uri' => "/hook/$hid/ping",
        'body_raw' => '',
    ]);
    assert($r3['status'] === 'recorded');
    assert($r3['meta']['used_today'] === 3);

    // Hit 4: rate limited!
    $r4 = $store->recordIncomingRequest($hid, [
        'method' => 'POST',
        'subpath' => '/over',
        'full_uri' => "/hook/$hid/over",
        'body_raw' => '{}',
    ]);
    assert($r4['status'] === 'rate_limited', '4th request must be rate_limited');

    $list = $store->listRequests($hid);
    assert(count($list) === 3, 'Must have exactly 3 stored requests');
    assert($list[0]['id'] === $r3['request']['id'], 'List must be newest-first');

    // Single get & delete
    $single = $store->getRequest($hid, $r1['request']['id']);
    assert($single !== null && $single['subpath'] === '/binary');
    assert($store->deleteRequest($hid, $r1['request']['id']) === true);
    assert(count($store->listRequests($hid)) === 2);

    // 4. Clear history MUST NOT reset daily quota counter (Review Focus #2)
    assert($store->clearRequests($hid) === true);
    assert(count($store->listRequests($hid)) === 0, 'Requests must be empty after clear');
    $rAfterClear = $store->recordIncomingRequest($hid, [
        'method' => 'POST',
        'full_uri' => "/hook/$hid",
        'body_raw' => '{}',
    ]);
    assert($rAfterClear['status'] === 'rate_limited', 'Clear must NOT reset daily quota count');

    // Settings update (increase max_daily to 5)
    $updated = $store->updateHookSettings($hid, [
        'label' => 'Updated Label',
        'max_daily' => 5,
        'status_code' => 202,
        'content_type' => "text/plain\r\nX-Inject: 1",
        'body' => 'Accepted',
    ]);
    assert($updated !== null && $updated['max_daily'] === 5);
    assert($updated['response']['status_code'] === 202);
    assert(str_contains($updated['response']['content_type'], "\r") === false);

    $r5 = $store->recordIncomingRequest($hid, ['method' => 'POST', 'full_uri' => "/hook/$hid", 'body_raw' => 'ok']);
    assert($r5['status'] === 'recorded');

    // 5. Path traversal / non-UUIDv4 safety
    assert($store->getHook('../evil') === null);
    assert($store->deleteHook('../../etc') === false);
    assert($store->getRequest($hid, '../meta') === null);

    // 6. Non-scalar JSON inputs (arrays/objects) must not emit PHP warnings
    $prevHandler = set_error_handler(static function (int $errno, string $errstr): bool {
        throw new \RuntimeException("PHP warning emitted: $errstr");
    });
    try {
        $scalarSafeHook = $store->createHook([
            'label' => ['array', 'label'],
            'max_daily' => ['not-num'],
            'content_type' => ['bad'],
            'body' => ['nested' => 'json_object'],
        ]);
        assert(qbl_is_uuid4($scalarSafeHook['id']) === true);
        assert($scalarSafeHook['label'] === '', 'Array label should coerce safely to empty string');
        assert(str_contains($scalarSafeHook['response']['body'], '"nested"'), 'Array body should JSON-encode cleanly');
    } finally {
        restore_error_handler();
    }

    // 7. Same-millisecond burst requests must not be dropped by incremental afterMs polling
    $burstHook = $store->createHook(['label' => 'Burst', 'max_daily' => 10]);
    $bhid = $burstHook['id'];
    $b1 = $store->recordIncomingRequest($bhid, ['method' => 'POST', 'full_uri' => "/hook/$bhid/1", 'body_raw' => '1']);
    $b2 = $store->recordIncomingRequest($bhid, ['method' => 'POST', 'full_uri' => "/hook/$bhid/2", 'body_raw' => '2']);
    $afterCursor = (int) $b1['request']['timestamp_ms'];
    $polled = $store->listRequests($bhid, 100, $afterCursor);
    $polledIds = array_column($polled, 'id');
    assert(in_array($b2['request']['id'], $polledIds, true), 'Second burst request in same ms must be returned by ?after= cursor');

    // Creation IP rate limit
    for ($i = 0; $i < 3; $i++) {
        assert($store->checkCreationRateLimit('198.51.100.7', 3) === true);
    }
    assert($store->checkCreationRateLimit('198.51.100.7', 3) === false);

    // Delete hook
    assert($store->deleteHook($hid) === true);
    assert($store->getHook($hid) === null);

    echo "NoSqlStoreTest OK\n";
} finally {
    cleanupDir($tmpDir);
}
