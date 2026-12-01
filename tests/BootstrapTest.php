<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/bootstrap.php';

$u1 = qbl_uuid4();
$u2 = qbl_uuid4();

assert($u1 !== $u2, 'UUIDs must be unique');
assert(qbl_is_uuid4($u1) === true, "Valid UUIDv4 rejected: $u1");
assert(qbl_is_uuid4(strtoupper($u1)) === true, 'Uppercase UUIDv4 should validate');
assert(qbl_normalize_uuid4(strtoupper($u1)) === $u1, 'Normalize must lowercase');
assert(qbl_normalize_uuid4('not-a-uuid') === null, 'Invalid UUID normalize must return null');
assert(qbl_is_uuid4('550e8400-e29b-11d4-a716-446655440000') === false, 'UUIDv1 must fail UUIDv4 check');
assert(qbl_is_uuid4('../../etc/passwd') === false, 'Path traversal must fail');
assert(qbl_is_uuid4('wh_1234567890') === false, 'Non-UUID must fail');
assert(qbl_sanitize_header_value("application/json\r\nX-Evil: 1", 'text/plain') === 'application/jsonX-Evil: 1');
assert(qbl_sanitize_header_value("\r\n", 'text/plain') === 'text/plain');

echo "BootstrapTest OK\n";
