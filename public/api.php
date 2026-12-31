<?php
declare(strict_types=1);

require_once __DIR__ . '/../src/SerialEngine.php';

use AmCto\Warranty\SerialEngine;

header('Content-Type: application/json; charset=utf-8');

$secret = getenv('WARRANTY_HMAC_SECRET') ?: 'dev-only-change-in-production-hmac-key-2027';
$storePath = __DIR__ . '/../data/ledger.json';
$engine = new SerialEngine($secret, $storePath);

$action = $_GET['action'] ?? 'telemetry';
$input = json_decode(file_get_contents('php://input') ?: '{}', true) ?: [];

try {
    if ($action === 'mint' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $sku = (string)($input['sku'] ?? 'PMB200');
        $batch = (string)($input['batch_id'] ?? 'B2027A');
        $count = (int)($input['count'] ?? 5);
        echo json_encode(['ok' => true, 'minted' => $engine->mintBatch($sku, $batch, $count)]);
        exit;
    }

    if ($action === 'activate' && $_SERVER['REQUEST_METHOD'] === 'POST') {
        $serial = (string)($input['serial'] ?? '');
        $customer = (string)($input['customer_ref'] ?? 'CORP-CLIENT');
        echo json_encode($engine->verifyAndActivate($serial, $customer));
        exit;
    }

    echo json_encode(['ok' => true, 'telemetry' => $engine->getTelemetry()]);
} catch (\Throwable $e) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => $e->getMessage()]);
}
