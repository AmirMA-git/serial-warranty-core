# serial-warranty-core

<p align="left">
  <a href="https://github.com/AmirMA-git/serial-warranty-core/actions"><img src="https://img.shields.io/github/actions/workflow/status/AmirMA-git/serial-warranty-core/ci.yml?style=flat-square&label=CI" alt="CI Status" /></a>
  <img src="https://img.shields.io/badge/PHP-8.3_Strict-161314?style=flat-square&logo=php&logoColor=E0A3AB" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/Crypto-HMAC--SHA256-B66D77?style=flat-square" alt="HMAC-SHA256" />
  <img src="https://img.shields.io/badge/Dependencies-Zero-2FA37C?style=flat-square" alt="Zero Dependencies" />
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-B66D77?style=flat-square" alt="MIT License" /></a>
</p>

Strict PHP 8.3 cryptographic serial minting (`HMAC-SHA256`), constant-time warranty verification, duplicate-scan fraud logging, and an operations dashboard with zero framework dependencies.

---

## Background

Distributors and B2B commerce teams deal regularly with cloned product labels, gray-market imports, and paper warranty disputes. `serial-warranty-core` generates verifiable `SKU-BATCH-SEQ-HMAC8` serial batches at mint time, validates signatures with `hash_equals()`, and flags forged codes (`SIGNATURE_MISMATCH`), unknown serials (`UNREGISTERED_SERIAL`), or repeat activations (`DUPLICATE_ACTIVATION`) in an atomic locked ledger.

<p align="center">
  <img src="docs/cto-engine.svg" alt="Serial Warranty Core Architecture" width="100%" />
</p>

---

## Operations Dashboard

<p align="center">
  <img src="docs/ops-preview.png" alt="Serial Warranty Core Operations Console" width="100%" />
</p>

---

## Quick Start

Run the PHP 8.3 lint and assertion suite:

```bash
git clone https://github.com/AmirMA-git/serial-warranty-core.git
cd serial-warranty-core

php -l src/SerialEngine.php public/api.php tests/SerialEngineTest.php
php -d zend.assertions=1 tests/SerialEngineTest.php
```

Start the local API and operations console:

```bash
WARRANTY_HMAC_SECRET="replace-with-32-byte-production-secret" \
  php -S 127.0.0.1:8080 -t public
```

Or run via Docker (`php:8.3-cli-alpine`):

```bash
docker build -t serial-warranty-core .
docker run -p 8080:8080 -e WARRANTY_HMAC_SECRET="replace-with-32-byte-production-secret" serial-warranty-core
```

### REST API Endpoints

| Method & Path | Payload | Behavior |
| :--- | :--- | :--- |
| `POST /api.php?action=mint` | `{"sku":"PMB-PRO","batch_id":"27Q1","count":10}` | Mints a signed batch of serials into the ledger. |
| `POST /api.php?action=activate` | `{"serial":"PMBPRO-27Q1-0001-...","customer_ref":"CORP-01"}` | Verifies HMAC signature and activates warranty, or logs a counterfeit anomaly. |
| `GET /api.php?action=telemetry` | *(none)* | Returns minted/activated counts, recent serials, and anomaly events. |

---

## Repository Layout

```text
serial-warranty-core/
├── src/SerialEngine.php        # Strict PHP 8.3 HMAC minting & verification core
├── public/api.php              # REST JSON controller
├── public/index.html           # Operations dashboard markup
├── public/ops.css              # Dashboard styles
├── public/ops.js               # API client with offline preview fallback
├── tests/SerialEngineTest.php  # Minting, HMAC, forgery & replay assertions
├── Dockerfile                  # PHP 8.3 Alpine runtime image
├── docs/                       # Architecture SVG and dashboard screenshot
└── .github/workflows/ci.yml    # PHP 8.3 CI pipeline
```

---

## License

MIT License. See [LICENSE](LICENSE) and [SECURITY.md](SECURITY.md). Maintained by [Amir M. Alimadadi](https://am-alimadadi.com).
