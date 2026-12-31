# serial-warranty-core

<p align="left">
  <a href="https://github.com/AmirMA-git/serial-warranty-core/actions"><img src="https://img.shields.io/github/actions/workflow/status/AmirMA-git/serial-warranty-core/ci.yml?style=flat-square&label=CI" alt="CI Status" /></a>
  <img src="https://img.shields.io/badge/PHP-8.3_Strict-161314?style=flat-square&logo=php&logoColor=E0A3AB" alt="PHP 8.3" />
  <img src="https://img.shields.io/badge/Crypto-HMAC--SHA256-B66D77?style=flat-square" alt="HMAC-SHA256" />
  <img src="https://img.shields.io/badge/Dependencies-Zero-2FA37C?style=flat-square" alt="Zero Dependencies" />
  <a href="LICENSE"><img src="https://img.shields.io/badge/License-MIT-B66D77?style=flat-square" alt="MIT License" /></a>
</p>

**Strict-typed PHP 8.3 cryptographic anti-counterfeit serial minting, constant-time HMAC-SHA256 warranty activation, duplicate-scan fraud detection, and an executive operations dashboard.**

---

## Overview & Business Problem

Physical product distributors and B2B commerce teams frequently face counterfeit labeling, unauthorized parallel imports, and manual paper-warranty errors.

`serial-warranty-core` implements a clean, framework-free cryptographic serial engine (`SKU-BATCH-SEQ-HMAC8`) paired with a REST API and operations dashboard—allowing warehouse teams to mint verifiable label batches and immediately detect forged or cloned serial scans in production.

<p align="center">
  <img src="docs/cto-engine.svg" alt="Serial Warranty Core Architecture" width="100%" />
</p>

---

## Executive Operations Console Preview

<p align="center">
  <img src="docs/ops-preview.png" alt="Serial Warranty Core Operations Console" width="100%" />
</p>

---

## Key Capabilities

- **Cryptographic Serial Issuance (`src/SerialEngine.php`)**: Signs every serial payload (`SKU-BATCH-SEQ`) with server-side `HMAC-SHA256` and persists atomic locked ledger updates.
- **Timing-Safe Authenticity Verification**: Uses constant-time `hash_equals()` signature checks to reject forged labels (`SIGNATURE_MISMATCH`) and unregistered numbers (`UNREGISTERED_SERIAL`).
- **Duplicate-Scan Counterfeit Alerting**: Flags any second activation attempt on an already-claimed serial (`DUPLICATE_ACTIVATION`) and logs a timestamped anomaly record for operations review.
- **Clean REST JSON API (`public/api.php`)**: Exposes `mint`, `activate`, and `telemetry` endpoints with zero external package dependencies.

---

## Quick Start

### 1. Run PHP 8.3 Unit Assertions

```bash
git clone https://github.com/AmirMA-git/serial-warranty-core.git
cd serial-warranty-core

php -l src/SerialEngine.php public/api.php tests/SerialEngineTest.php
php -d zend.assertions=1 tests/SerialEngineTest.php
```

### 2. Start the Local Operations Console & API

```bash
WARRANTY_HMAC_SECRET="replace-with-32-byte-production-secret" \
  php -S 127.0.0.1:8080 -t public
```

Open `http://127.0.0.1:8080/` to mint batches, verify serials, and observe live counterfeit anomaly logging.

### REST API Endpoints

| Method & Endpoint | Request Payload | Purpose |
| :--- | :--- | :--- |
| `POST /api.php?action=mint` | `{"sku":"PMB-PRO","batch_id":"27Q1","count":10}` | Mint a cryptographically signed batch of serials. |
| `POST /api.php?action=activate` | `{"serial":"PMBPRO-27Q1-0001-...","customer_ref":"CORP-01"}` | Validate HMAC signature and activate warranty (or log counterfeit alert). |
| `GET /api.php?action=telemetry` | *(none)* | Return minted/activated counts, recent serials, and anomaly ledger. |

---

## Repository Structure

```text
serial-warranty-core/
├── src/SerialEngine.php        # Strict PHP 8.3 HMAC serial minting & fraud engine
├── public/api.php              # REST JSON API controller
├── public/index.html           # Executive operations console markup
├── public/ops.css              # Operations console stylesheet
├── public/ops.js               # Live API client with preview fallback
├── tests/SerialEngineTest.php  # Minting, HMAC, forgery & duplicate-scan tests
├── docs/                       # Architecture SVG and console screenshot
└── .github/workflows/ci.yml    # Automated PHP 8.3 lint & assertion CI
```

---

## License

Released under the [MIT License](LICENSE). Maintained by [Amir M. Alimadadi](https://am-alimadadi.com).
