<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/SerialEngine.php';

use AmCto\Warranty\SerialEngine;

$tmpStore = sys_get_temp_dir() . '/warranty_test_' . bin2hex(random_bytes(4)) . '.json';
$engine = new SerialEngine('unit-test-hmac-secret-key-2027', $tmpStore);

$batch = $engine->mintBatch('PMB-PRO', '27Q1', 3);
assert(count($batch) === 3, 'Expected 3 minted serials');
$serial = $batch[0]['serial'];

$first = $engine->verifyAndActivate($serial, 'CORP-ACME-01');
assert($first['authentic'] === true && $first['code'] === 'ACTIVATED_OK', 'Expected valid first activation');

$dup = $engine->verifyAndActivate($serial, 'UNKNOWN-SCAN');
assert($dup['authentic'] === false && $dup['code'] === 'DUPLICATE_ACTIVATION', 'Expected duplicate activation alert');

$tampered = $engine->verifyAndActivate('PMBPRO-27Q1-0001-DEADBEEF', 'FORGERY');
assert($tampered['authentic'] === false && $tampered['code'] === 'SIGNATURE_MISMATCH', 'Expected HMAC signature rejection');

$telemetry = $engine->getTelemetry();
assert($telemetry['total_minted'] === 3, 'Expected total_minted=3');
assert($telemetry['total_activated'] === 1, 'Expected total_activated=1');
assert($telemetry['anomaly_events'] === 2, 'Expected 2 anomaly events');

@unlink($tmpStore);
echo "[PASS] SerialEngineTest passed (mint, HMAC verify, duplicate counterfeit detection, telemetry).\n";
