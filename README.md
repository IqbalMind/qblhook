<div align="center">
  <img src="https://code.iqbalmind.id/uploads/favicon-qbl/favicon-96x96.png" alt="QBLHook Logo" width="72" height="72" />

  # QBLHook

  **Open-Source, Self-Hosted Webhook Testing & Live Inspection Platform**

  [![License: MIT](https://img.shields.io/badge/License-MIT-2563EB.svg)](LICENSE)
  [![PHP 8.0+](https://img.shields.io/badge/PHP-8.0%2B-3B82F6.svg)](https://www.php.net/)
  [![Dependencies: Zero](https://img.shields.io/badge/Dependencies-Zero-16A34A.svg)](#why-qblhook)
  [![IDs: UUIDv4](https://img.shields.io/badge/Endpoints-UUIDv4-0EA5E9.svg)](#security--architecture)

  *Your webhooks. One clean connection — on infrastructure you actually control.*
</div>

---

## Why QBLHook?

Public webhook bins (`webhook.site`, `requestbin`, shared tunnels) routinely run into two walls in real-world engineering:

1. **Blocked by Enterprise Egress Firewalls & Allowlists**: Corporate APIs, payment gateways, and internal SaaS platforms often block outbound webhooks to public sandbox domains or shared CDN ranges.
2. **Sensitive Payload Privacy**: Production-like staging callbacks carry customer PII, HMAC signatures, and internal tokens that shouldn't sit on third-party servers.

**QBLHook** solves both in 30 seconds. It is a **zero-dependency native PHP webhook testing platform** with an embedded file-based NoSQL document store. Drop the folder onto your own allowed staging server, internal Kubernetes/Docker pod, VPS, or localhost — no Composer, no Redis/Mongo/Postgres setup, and no build step required.

---

## Key Features

- **4-Step Instant Workflow**:
  1. **Configure** label, custom default HTTP response, and **Max Daily Requests (`1–100/day`)** on the Landing page.
  2. **Generate** a cryptographically secure **UUIDv4** endpoint.
  3. **Open** the live Inspector workspace (`/inspect/{uuid4}`).
  4. **Copy** your clean receiver URL (`/hook/{uuid4}`) — supports any HTTP method (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS`) and arbitrary subpaths (`/hook/{uuid4}/stripe/events`).
- **Embedded File-Based NoSQL Store**: Sharded per-endpoint JSON document collections (`data/hooks/{uuid4}/`) using `flock` exclusive locks and atomic temp-file renames for race-free concurrency.
- **Built-In Daily Quota Guardrails**: Configurable `1–100` requests/day cap per endpoint (returns `429 Too Many Requests` once reached; clearing request history does not reset today's quota), `256 KB` payload cap, `200`-request rolling retention, and per-IP endpoint creation rate limiting.
- **Multi-Layered `.json` & Storage Lockdown**: Direct HTTP requests to `*.json`, `*.lock`, `*.md`, or `/data` are strictly denied (`403 Forbidden`) via `.htaccess` + canonical PHP front-controller checks.
- **Tahoe Glass Light & Dark UI**: Desktop-grade inspector with Light, Dark, and System modes, live incremental polling, one-click **Send Test**, **Copy as cURL**, syntax-highlighted JSON/XML payloads with line numbers, parsed form fields, headers, query params, and raw HTTP summaries.

---

## Quickstart (30 Seconds)

### Option 1: Local PHP Built-In Server

```bash
git clone https://github.com/IqbalMind/qblhook.git
cd qblhook
php -S 127.0.0.1:8090 router.php
```

Visit **`http://127.0.0.1:8090`**.

### Option 2: Apache / LiteSpeed (Root or Subfolder)

Upload or clone `qblhook` into your web root (e.g. `/var/www/html/` or `/public_html/qblhook/`):

1. Ensure `mod_rewrite` is enabled and `AllowOverride All` is active for `.htaccess`.
2. Ensure PHP has write permission on the `data/` folder:
   ```bash
   chmod 775 data
   ```
3. QBLHook automatically detects whether it lives at a domain root (`https://hook.yourdomain.com/`) or a subfolder (`https://yourdomain.com/qblhook/`).

### Option 3: Docker One-Liner

```bash
docker run --rm -p 8090:8090 -v "$PWD":/app -w /app php:8.3-cli php -S 0.0.0.0:8090 router.php
```

### Option 4: Nginx + PHP-FPM

If deploying behind Nginx (where `.htaccess` is not read), block internal paths and route clean URLs to `index.php`:

```nginx
location ~* \.(json|lock|md)$ {
    return 403;
}

location ~ ^/(data|src|views|tests|docs)(/|$) {
    return 403;
}

location / {
    try_files $uri /index.php?$query_string;
}
```

> **Tip for Webhook Delivery behind CDNs/WAFs**: If your domain sits behind an aggressive CDN/bot-filter proxy that challenges or tarpits non-browser webhook senders, point a dedicated DNS-only subdomain (e.g. `hook.yourdomain.com`) straight to your origin server so machine-to-machine POST callbacks never time out at the edge.

---

## Clean URL & API Reference

| Route | Method | Description |
| :--- | :--- | :--- |
| `/` | `GET` | Landing page — create UUIDv4 endpoint & view recent browser endpoints |
| `/inspect/{uuid4}` | `GET` | Live Webhook Inspector UI |
| `/hook/{uuid4}[/{subpath}]` | `ANY` | Webhook Receiver — records request & returns custom HTTP status/body |
| `/api/hooks` | `POST` | Create endpoint (`label`, `max_daily` `1..100`, `status_code`, `content_type`, `body`) |
| `/api/hooks/{uuid4}` | `GET` | Fetch endpoint quota metadata & captured requests (`?after={timestamp_ms}`) |
| `/api/hooks/{uuid4}/settings` | `POST` | Update label, `max_daily` (`1..100`), or custom HTTP response |
| `/api/hooks/{uuid4}/clear` | `POST` | Clear stored request documents (preserves today's UTC quota count) |
| `/api/hooks/{uuid4}/requests/{reqUuid4}` | `GET` / `DELETE` | Fetch or delete a single captured request |
| `/api/hooks/{uuid4}` | `DELETE` | Permanently delete endpoint and all stored documents |

---

## Project Structure

```text
qblhook/
├── .htaccess              # Clean URL rewrites + 403 lockdown for *.json, data/, src/
├── index.php              # Canonical front-controller & security gate
├── router.php             # Dev router for `php -S` mirroring .htaccess rules
├── assets/
│   ├── styles.css         # Light & Dark glass design tokens
│   └── app.js             # Landing & live Inspector client logic
├── src/
│   ├── bootstrap.php      # RFC 4122 UUIDv4 generator/validator & header sanitizers
│   ├── NoSqlStore.php     # Sharded JSON document store with flock daily quotas
│   ├── ApiController.php  # Same-origin JSON management API
│   └── HookReceiver.php   # Multi-method webhook capture & CORS preflight handler
├── views/
│   ├── landing.php        # Endpoint creator & recent hooks view
│   └── inspect.php        # Live Inspector workspace
├── data/                  # Protected NoSQL storage (never web-accessible)
└── tests/                 # Automated unit & HTTP integration tests
```

---

## Security & Architecture

- **Strict UUIDv4 Path Construction**: Both `hook_id` and `req_id` are validated against RFC 4122 UUIDv4 (`^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$`) before constructing any filesystem path, eliminating directory traversal.
- **Defense-in-Depth `.json` Blocking**: Blocked at Apache `FilesMatch`, `mod_rewrite`, `data/.htaccess`, `data/index.php`, and PHP canonical URI inspection (including encoded-slash and triple-slash normalization).
- **CRLF Header Injection Protection**: Custom `Content-Type` headers are stripped of `\r`, `\n`, and `\0` bytes before emission.
- **Same-Origin Management API**: `/api/hooks/*` does not reflect untrusted `Origin` headers or cross-origin credentials, while `/hook/{uuid4}` emits `Access-Control-Allow-Origin: *` and `204` preflight responses so browser webhooks work out of the box.

---

## Running Tests

```bash
php -d zend.assertions=1 -d assert.exception=1 tests/BootstrapTest.php
php -d zend.assertions=1 -d assert.exception=1 tests/NoSqlStoreTest.php
php -d zend.assertions=1 -d assert.exception=1 tests/HttpIntegrationTest.php
```

---

## License

Released under the [MIT License](LICENSE) by [@iqbalmind](https://github.com/IqbalMind).
