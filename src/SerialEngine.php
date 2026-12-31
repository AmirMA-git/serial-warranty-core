<?php
declare(strict_types=1);

namespace AmCto\Warranty;

/**
 * Cryptographic Anti-Counterfeit Serial Generation & Activation Engine.
 * Zero external dependencies — PHP 8.1+ strict types.
 */
final class SerialEngine
{
    private string $hmacSecret;
    private string $storePath;

    public function __construct(string $hmacSecret, string $storePath)
    {
        if (strlen($hmacSecret) < 16) {
            throw new \InvalidArgumentException('HMAC secret must be at least 16 bytes.');
        }
        $this->hmacSecret = $hmacSecret;
        $this->storePath = $storePath;
    }

    /**
     * Mint a batch of cryptographically signed product serials.
     *
     * @return array<int, array<string, mixed>>
     */
    public function mintBatch(string $sku, string $batchId, int $count): array
    {
        $skuClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $sku) ?? 'SKU');
        $batchClean = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $batchId) ?? 'B01');
        if ($count < 1 || $count > 5000) {
            throw new \InvalidArgumentException('Batch size must be between 1 and 5000.');
        }

        $db = $this->loadStore();
        $minted = [];
        $now = gmdate('Y-m-d\TH:i:s\Z');

        for ($i = 1; $i <= $count; $i++) {
            $seq = str_pad((string)$i, 4, '0', STR_PAD_LEFT);
            $core = sprintf('%s-%s-%s', $skuClean, $batchClean, $seq);
            $sig = $this->signCore($core);
            $serial = $core . '-' . $sig;

            $record = [
                'serial' => $serial,
                'sku' => $skuClean,
                'batch_id' => $batchClean,
                'status' => 'MINTED',
                'minted_at' => $now,
                'activated_at' => null,
                'customer_ref' => null,
                'scan_count' => 0,
                'counterfeit_flag' => false,
            ];
            $db['serials'][$serial] = $record;
            $minted[] = $record;
        }

        $this->saveStore($db);
        return $minted;
    }

    /**
     * Verify HMAC signature and record activation / duplicate-scan telemetry.
     *
     * @return array<string, mixed>
     */
    public function verifyAndActivate(string $serial, string $customerRef): array
    {
        $normalized = strtoupper(trim($serial));
        $parts = explode('-', $normalized);
        if (count($parts) !== 4) {
            return $this->logAnomaly($normalized, 'INVALID_FORMAT', 'Malformed serial structure.');
        }

        $core = implode('-', array_slice($parts, 0, 3));
        $providedSig = $parts[3];
        $expectedSig = $this->signCore($core);

        if (!hash_equals($expectedSig, $providedSig)) {
            return $this->logAnomaly($normalized, 'SIGNATURE_MISMATCH', 'Cryptographic HMAC check failed — suspected counterfeit.');
        }

        $db = $this->loadStore();
        if (!isset($db['serials'][$normalized])) {
            return $this->logAnomaly($normalized, 'UNREGISTERED_SERIAL', 'Valid checksum format but absent from authoritative mint ledger.');
        }

        $rec = $db['serials'][$normalized];
        $rec['scan_count'] = ((int)$rec['scan_count']) + 1;

        if ($rec['status'] === 'ACTIVATED') {
            $rec['counterfeit_flag'] = true;
            $db['serials'][$normalized] = $rec;
            $db['anomalies'][] = [
                'ts' => gmdate('Y-m-d\TH:i:s\Z'),
                'serial' => $normalized,
                'code' => 'DUPLICATE_ACTIVATION',
                'detail' => 'Serial already activated by ' . (string)$rec['customer_ref'],
            ];
            $this->saveStore($db);

            return [
                'authentic' => false,
                'code' => 'DUPLICATE_ACTIVATION',
                'message' => 'Warning: serial was already activated previously. Counterfeit alert logged.',
                'record' => $rec,
            ];
        }

        $rec['status'] = 'ACTIVATED';
        $rec['activated_at'] = gmdate('Y-m-d\TH:i:s\Z');
        $rec['customer_ref'] = trim($customerRef) !== '' ? trim($customerRef) : 'ANONYMOUS';
        $db['serials'][$normalized] = $rec;
        $this->saveStore($db);

        return [
            'authentic' => true,
            'code' => 'ACTIVATED_OK',
            'message' => 'Product authenticity verified and warranty activated.',
            'record' => $rec,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function getTelemetry(): array
    {
        $db = $this->loadStore();
        $serials = array_values($db['serials']);
        $activated = 0;
        $flagged = 0;

        foreach ($serials as $item) {
            if (($item['status'] ?? '') === 'ACTIVATED') {
                $activated++;
            }
            if (!empty($item['counterfeit_flag'])) {
                $flagged++;
            }
        }

        return [
            'total_minted' => count($serials),
            'total_activated' => $activated,
            'flagged_serials' => $flagged,
            'anomaly_events' => count($db['anomalies']),
            'recent_serials' => array_slice(array_reverse($serials), 0, 20),
            'anomalies' => array_slice(array_reverse($db['anomalies']), 0, 15),
        ];
    }

    private function signCore(string $core): string
    {
        $raw = hash_hmac('sha256', $core, $this->hmacSecret, true);
        return strtoupper(substr(bin2hex($raw), 0, 8));
    }

    /**
     * @return array<string, mixed>
     */
    private function logAnomaly(string $serial, string $code, string $detail): array
    {
        $db = $this->loadStore();
        $db['anomalies'][] = [
            'ts' => gmdate('Y-m-d\TH:i:s\Z'),
            'serial' => $serial,
            'code' => $code,
            'detail' => $detail,
        ];
        $this->saveStore($db);

        return [
            'authentic' => false,
            'code' => $code,
            'message' => $detail,
            'record' => null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadStore(): array
    {
        if (!file_exists($this->storePath)) {
            return ['serials' => [], 'anomalies' => []];
        }
        $raw = file_get_contents($this->storePath);
        if ($raw === false) {
            return ['serials' => [], 'anomalies' => []];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : ['serials' => [], 'anomalies' => []];
    }

    /**
     * @param array<string, mixed> $db
     */
    private function saveStore(array $db): void
    {
        $dir = dirname($this->storePath);
        if (!is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        file_put_contents($this->storePath, json_encode($db, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), LOCK_EX);
    }
}
