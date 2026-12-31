# cto-commerce-warranty-engine

**Zero-bloat PHP 8.3 cryptographic anti-counterfeit serial minting, timing-safe HMAC-SHA256 warranty verification, duplicate-scan fraud alerting, and an industrial executive telemetry console.**

---

<p align="center">
  <img src="docs/cto-engine.svg" alt="CTO Commerce Warranty Engine Architecture" width="100%" />
</p>

## Operations Console Preview

<p align="center">
  <img src="docs/ops-preview.png" alt="Warranty & Anti-Counterfeit Operations Console" width="100%" />
</p>

## Engineering Highlights

- **Strict-Typed PHP 8.3 (`src/SerialEngine.php`)**: Generates verifiable `SKU-BATCH-SEQ-HMAC8` serial labels signed via `hash_hmac('sha256', ...)` and validated with constant-time `hash_equals()`.
- **Real-Time Counterfeit Detection**: Distinguishes first-time customer activations from forged HMAC signatures (`SIGNATURE_MISMATCH`), unregistered serials (`UNREGISTERED_SERIAL`), and replay/cloned label scans (`DUPLICATE_ACTIVATION`).
- **Executive Operations Console (`public/`)**: Clean REST API (`api.php`) paired with a dark-slate operations dashboard for warehouse batch issuance and live fraud telemetry.

## Quick Start

```bash
# 1. Run PHP 8.3 unit assertions
php -d zend.assertions=1 tests/SerialEngineTest.php

# 2. Launch local operations server
WARRANTY_HMAC_SECRET="replace-with-32-byte-production-secret" \
  php -S 127.0.0.1:8080 -t public
```

## License

[MIT License](LICENSE) · Authored by [Amir M. Alimadadi](https://am-alimadadi.com).
