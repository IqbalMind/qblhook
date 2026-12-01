# QBLHook — Design Specification

**Date:** 2026-12-01
**Project Directory:** `/Users/mekari/Work/qblhook`
**Brand & Favicons Reference:** `/Users/mekari/Work/qbldev` (`https://code.iqbalmind.id/uploads/favicon-qbl/...`)
**UI & Theme Design Reference:** CordDrop (`/Users/mekari/Personal/Personal Project/github/corddrop` / `corddrop.unicodecreative.com`)

---

## 1. Intent & Why

Developers integrating third-party services (payment gateways, CI/CD, SaaS callbacks, IoT, custom APIs) need a clean, instant webhook receiver URL to inspect incoming HTTP requests in real time without setting up external tunnels or database servers.

**QBLHook** provides a self-contained, native PHP webhook receiver and real-time inspector with:
- Clean, extensionless URLs via `.htaccess` (and PHP built-in router compatibility for local dev).
- File-based NoSQL document storage right inside the project directory, strictly locked down from any public web access.
- A configurable per-endpoint daily request quota (1–100 requests/day, hard-capped at 100/day) to prevent abuse and unbounded disk usage.
- A polished macOS Tahoe / CordDrop-inspired Light & Dark UI paired with QBL branding.

---

## 2. Goals, Non-Goals, and Anti-Goals

### Goals
- **Streamlined 4-Step User Flow:**
  1. **Landing (`/`)**: Configure a new webhook endpoint (optional label, max daily request limit 1–100/day, default custom HTTP response code/content-type) and generate a unique endpoint. Also display recently created endpoints saved in browser `localStorage` for quick return.
  2. **Open Inspector (`/inspect/{id}`)**: Launch the CordDrop-inspired workspace showing the endpoint's live incoming request feed, daily quota usage (`X / max_daily today`), request details (headers, query params, body with syntax highlighting, raw HTTP summary, cURL replay snippet), custom response editor, and built-in "Send Test Webhook" trigger.
  3. **Copy Receiver Link (`/hook/{id}`)**: One-click copy of the clean receiver URL (supports optional subpaths `/hook/{id}/any/sub/path` and any HTTP method: `GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS`).
  4. **Receive & Inspect**: Incoming requests are validated against the endpoint's daily limit, stored as NoSQL JSON documents on disk, and surfaced live in the Inspector via lightweight polling.
- **Zero Public `.json` or Storage Exposure**: Multi-layered defense so `.json` files and `data/` are completely inaccessible over HTTP regardless of how a client crafts the URL.
- **CordDrop Aesthetic with Light, Dark, and System Modes**: Radial gradient canvas, frosted `glass-sidebar`, `glass-card`, `glass-subtle` surfaces, `glow-btn` primary actions, SF Pro typography, crisp syntax-highlighted code blocks, and smooth theme switching.
- **Zero External Dependencies on Backend**: Pure native PHP 8+ (standard `json`, `flock`, `random_bytes` only — no Composer packages or external DB daemon needed).

### Non-Goals
- User registration / email-password accounts (endpoints are Capability URLs; creator's browser stores recent links in `localStorage` for convenience).
- Webhook forwarding/proxying to localhost tunnels (out of scope for v1).
- Storing binary file uploads larger than 1 MB (large payloads are safely truncated/capped to protect disk space).

### Anti-Goals (Failure Conditions Even If It Works)
- **Any `.json` file or file inside `data/` being readable via direct HTTP request** (e.g., `GET /data/hooks/.../meta.json` or `GET /anything.json` returning 200). Must always return `403 Forbidden` or `404 Not Found`.
- `.php` or `.html` extensions appearing in user-facing URLs.
- Race conditions allowing an endpoint to exceed its configured daily max (≤ 100/day) or corrupting JSON files under concurrent webhook bursts.
- Generic unstyled UI that ignores the CordDrop glassmorphism + light/dark visual language.

---

## 3. Constraints

- **Backend**: Native PHP (PHP 8.x compatible), no frameworks, no external DB server.
- **Routing**: Apache `.htaccess` (`RewriteEngine On`) strips `.html` and `.php` extensions, routes `/inspect/{id}`, `/hook/{id}[/*]`, and `/api/*` cleanly through front-controller / clean scripts, plus an optional `router.php` helper so `php -S localhost:8000 router.php` mirrors `.htaccess` behavior identically during local testing.
- **Public Access Lockdown for `.json` & `data/`**:
  1. Root `.htaccess` explicitly blocks all `*.json` requests (`RewriteRule \.json$ - [F,L,NC]` and `<FilesMatch "\.(json|lock)$"> Require all denied </FilesMatch>`) and blocks `^data(/|$)`.
  2. `data/.htaccess` adds `Require all denied` / `Deny from all` + `Options -Indexes`.
  3. `data/index.php` returns `http_response_code(403); exit;` as fallback if `.htaccess` overrides are disabled.
  4. Front-controller (`index.php` / `router.php`) rejects any URI ending in `.json` or starting with `/data` with `403 Forbidden` before touching filesystem paths.
  5. Endpoint IDs and Request IDs are strictly generated and validated as **UUIDv4** (`^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$`, case-insensitive normalized to lowercase) before building any filesystem path to prevent path traversal.
- **Assets & Branding**:
  - Favicons & brand icon sourced from QBLDev (`https://code.iqbalmind.id/uploads/favicon-qbl/favicon.ico`, `favicon.svg`, `favicon-96x96.png`, `apple-touch-icon.png`, `web-app-manifest-192x192.png`).
  - Styling uses Tailwind CSS CDN (configured with `darkMode: 'class'` and CordDrop CSS variables), Lucide / FontAwesome icons, and Highlight.js for payload syntax highlighting.

---

## 4. Approaches Considered

### Approach 1 — Clean Front-Controller + Sharded Per-Endpoint NoSQL Document Store *(Selected)*
- **Structure**: `.htaccess` routes clean URLs to a lightweight native PHP router (`index.php`) backed by modular native PHP classes/helpers in `src/` (also blocked from direct web access) and per-endpoint folders in `data/hooks/{id}/`.
- **Storage**:
  - `data/hooks/{id}/meta.json` + `data/hooks/{id}/quota.lock`: Endpoint configuration + atomic daily quota state (`date` in UTC/server timezone, `count`, `max_daily` 1..100).
  - `data/hooks/{id}/requests/{microtime_sortable}_{reqId}.json`: Individual NoSQL request document per webhook hit.
- **Trade-offs**: Fast O(1) writes per incoming webhook, zero cross-endpoint lock contention, effortless per-endpoint deletion/clearing, and clean `.htaccess` + `data/.htaccess` lockdown.

### Approach 2 — Monolithic Single-File JSON Collections (`data/endpoints.json` + `data/requests.json`)
- **Structure**: Flat JSON arrays storing every endpoint and every request across the whole server.
- **Trade-offs**: Fewer directories, **but** every webhook hit parses and rewrites the entire file under one global lock, creating contention and O(N) slowdowns. Rejected.

---

## 5. Architecture & Detailed Behavior

### 5.1 Directory Layout (`/Users/mekari/Work/qblhook`)
```text
/Users/mekari/Work/qblhook/
├── .htaccess                  # Clean URLs, strip .php/.html, forbid *.json, data/, src/
├── router.php                 # Dev server wrapper for `php -S` mirroring .htaccess rules
├── index.php                  # Front controller dispatching /, /inspect/{id}, /hook/{id}, /api/*
├── assets/
│   ├── styles.css             # CordDrop light/dark tokens, corddrop-canvas, glass-card, glow-btn
│   └── app.js                 # Landing & Inspector client logic, theme toggle, live polling
├── src/
│   ├── .htaccess              # Require all denied
│   ├── bootstrap.php          # Security headers, JSON helpers, ID validation, timezone
│   ├── NoSqlStore.php         # Sharded file-based NoSQL document store with flock atomicity
│   ├── ApiController.php      # /api/hooks CRUD, request listing, test webhook, clear, settings
│   └── HookReceiver.php       # /hook/{id}[/*] ingestion, daily limit enforcement, custom response
├── views/
│   ├── .htaccess              # Require all denied
│   ├── landing.php            # CordDrop glass landing: create unique URL + max daily slider/input
│   └── inspect.php            # CordDrop desktop-app style Inspector (sidebar + feed + detail tabs)
└── data/
    ├── .htaccess              # Require all denied + Options -Indexes
    ├── index.php              # 403 fallback
    └── hooks/
        └── {hookId}/
            ├── quota.lock     # Exclusive flock file for atomic daily counter & metadata updates
            ├── meta.json      # Endpoint document (never publicly accessible)
            └── requests/
                └── {ts}_{reqId}.json
```

### 5.2 Clean URL Routing Table
| Clean URL | Method(s) | Purpose |
|---|---|---|
| `/` | `GET` | Landing page: create new webhook URL, set max daily requests (1–100, default 100), view recent hooks from browser `localStorage` |
| `/inspect/{id}` | `GET` | Inspector workspace for endpoint `{id}` (renders 404 glass state if `{id}` does not exist) |
| `/hook/{id}` & `/hook/{id}/{subpath...}` | `ANY` (`GET`, `POST`, `PUT`, `PATCH`, `DELETE`, `HEAD`, `OPTIONS`) | Receives external webhooks, checks daily quota, saves NoSQL request doc, returns configured HTTP status/headers/body |
| `/api/hooks` | `POST` | Creates a new unique webhook endpoint (`label`, `max_daily` clamped `1..100`, optional default status/content-type/body); returns `id`, `inspect_url`, `hook_url`, `meta` |
| `/api/hooks/{id}` | `GET` | Returns endpoint metadata, current day's usage (`used_today`, `max_daily`, `reset_at`), and list of captured request summaries (supports `?after={cursor}` for incremental live polling) |
| `/api/hooks/{id}/requests/{reqId}` | `GET` | Returns full NoSQL document for a specific captured request (or included directly when payload is small; full fetch ensures snappy sidebar list) |
| `/api/hooks/{id}/requests/{reqId}` | `DELETE` | Deletes a single captured request |
| `/api/hooks/{id}/clear` | `POST` | Clears all captured requests for `{id}` (note: **does not** reset `used_today` daily quota counter so the 100/day rate cap cannot be bypassed by clearing) |
| `/api/hooks/{id}/settings` | `POST` | Updates endpoint label, `max_daily` (`1..100`), or custom response (`status_code`, `content_type`, `response_body`) |
| `/api/hooks/{id}` | `DELETE` | Deletes the entire endpoint and its NoSQL documents |

*(Legacy `.php` / `.html` handling)*: Any direct `GET /index.php` or `GET /landing.html` 301-redirects to clean `/`; non-existent `.json` or existing `.json` paths always return `403 Forbidden`.

### 5.3 NoSQL Document Schemas

#### Endpoint Document (`data/hooks/{id}/meta.json`)
```json
{
  "id": "550e8400-e29b-41d4-a716-446655440000",
  "label": "Stripe Checkout Webhook",
  "created_at": "2026-12-01T08:55:00Z",
  "max_daily": 100,
  "quota": {
    "date": "2026-12-01",
    "count": 14
  },
  "response": {
    "status_code": 200,
    "content_type": "application/json",
    "body": "{\"ok\":true,\"received_by\":\"QBLHook\"}"
  },
  "total_received": 42
}
```

#### Captured Request Document (`data/hooks/{id}/requests/{sortableTs}_{reqId}.json`)
```json
{
  "id": "f47ac10b-58cc-4372-a567-0e02b2c3d479",
  "hook_id": "550e8400-e29b-41d4-a716-446655440000",
  "received_at": "2026-12-01T09:01:23.418Z",
  "timestamp_ms": 1796115683418,
  "method": "POST",
  "subpath": "/stripe/events",
  "full_uri": "/hook/550e8400-e29b-41d4-a716-446655440000/stripe/events?env=test",
  "query": { "env": "test" },
  "headers": {
    "Content-Type": "application/json",
    "User-Agent": "Stripe/1.0"
  },
  "ip": "203.0.113.10",
  "content_type": "application/json",
  "size_bytes": 248,
  "body_raw": "{\"type\":\"checkout.session.completed\"}",
  "body_truncated": false,
  "parsed_form": null
}
```

### 5.4 Daily Request Limit & Storage Hygiene (Builder Calls)
- **Hard Cap**: `max_daily` is configurable on Landing (and adjustable in Settings) between `1` and `100` requests/day (default `100`). Any value > 100 is clamped to `100`; < 1 is clamped to `1`.
- **Atomic Daily Counter**: On every hit to `/hook/{id}`, `HookReceiver` acquires an `LOCK_EX` `flock` on `data/hooks/{id}/quota.lock`, reads `meta.json`, resets `quota.count = 0` if `quota.date !== gmdate('Y-m-d')`, and checks `quota.count >= max_daily`:
  - If over quota: unlocks and responds `429 Too Many Requests` with JSON `{"error":"daily_limit_reached","message":"Daily request limit (100/day) reached for this QBLHook endpoint.","limit":100,"resets_at":"2026-12-02T00:00:00Z"}` without storing a new request file.
  - If within quota: increments `quota.count` and `total_received`, writes `meta.json` atomically (temp file + `rename`), unlocks, writes the request document, and emits the endpoint's configured HTTP response + CORS headers (`Access-Control-Allow-Origin: *` so browser webhooks work seamlessly).
- **Payload & Retention Guardrails**:
  - Raw request bodies are read up to `256 KB` (if larger, stored up to 256 KB with `"body_truncated": true`).
  - Per endpoint, keep the latest `200` stored request documents on disk (older request files beyond 200 are pruned automatically when new ones arrive so disk stays bounded).
- **Access Model (Builder Call)**: Pure capability-URL model (like Webhook.site): anyone with `/inspect/{id}` can view and manage that hook (no separate `owner_token` required), and Landing remembers hooks created in this browser via `localStorage` (`qblhook_recent`) so users don't lose their links if they close a tab.
- **Subdirectory & Root Hosting Compatibility (Builder Call)**: Both `.htaccess` (no hardcoded `RewriteBase /`) and PHP (`dirname($_SERVER['SCRIPT_NAME'])`) dynamically resolve `BASE_PATH` and pass `window.QBLHOOK_BASE` to frontend JS, so QBLHook works identically whether deployed at `https://hook.domain.com/` or inside a subfolder like `http://localhost/qblhook/`.
- **Endpoint Creation Rate Limit (Builder Call)**: Mirroring `qbldev/api/fetch.php`, `POST /api/hooks` applies an IP-based rate limit (max 20 new endpoints per hour per IP stored inside `data/.ratelimits/`, also blocked from public HTTP access) to prevent automated endpoint flooding.

### 5.5 UI / UX Design (CordDrop Reference + Light/Dark Mode)
- **Theme System**: Light, Dark, and System toggle persisted in `localStorage` (`qblhook_theme`), using CordDrop's exact CSS variables:
  - Light: `--color-bg: #EFF4FB`, `--color-surface: #FFFFFF`, `--color-text: #182334`, `--color-text-secondary: #64748B`, radial blue/sky canvas glow.
  - Dark: `--color-bg: #070D1D`, `--color-surface: #111C33`, `--color-text: #F8FAFC`, `--color-text-secondary: #94A3B8`, deep navy/indigo radial glow (`#0A142B` → `#070D1D` → `#050914`).
  - Components: `glass-sidebar`, `glass-card`, `glass-subtle`, `glow-btn` (`#3B82F6` → `#2563EB` with subtle top inner highlight).
- **Landing View (`/`)**:
  - Top bar with QBL logo (`favicon-96x96.png`) + **QBLHook** wordmark + Light/Dark/System pill switcher.
  - Centered CordDrop `glass-card` hero ("Instant Webhook Receiver & Inspector"):
    - Optional Endpoint Name input (e.g. `Payment Callback`).
    - **Max Daily Requests** slider + numeric input (`1` to `100` / day, default `100`, presets `25`, `50`, `100`).
    - Default HTTP status (`200 OK`, `201 Created`, `204 No Content`, etc.).
    - Primary `glow-btn`: **Create Unique URL & Open Inspector →**.
  - Below hero: "Recent Endpoints on This Device" list (if any in `localStorage`) with one-click **Inspect** and **Copy Receiver URL**.
- **Inspector View (`/inspect/{id}`)**:
  - **Left `glass-sidebar` (CordDrop layout)**:
    - Brand header: QBL logo + `QBLHook` + subtitle (`Webhook Inspector`).
    - Navigation pills (`glow-btn` when active): **Requests** (with live badge count), **Endpoint Setup** (copy URL, cURL/JS/PHP snippets, custom HTTP response), **Settings** (adjust daily limit 1–100, rename, clear history, delete hook), plus **New Hook** shortcut.
    - Live incoming request stream list inside Requests view (method color badge `POST`/`GET`/`PUT`/`DELETE`, subpath, timestamp, size) with search/method filter.
    - Bottom CordDrop-style status card (`glass-subtle`): pulsing green dot `"Listening live"`, **Daily Quota bar (`14 / 100 today`)**, and quick theme toggle.
  - **Main Content Canvas**:
    - Top header bar: Endpoint title + prominent **Receiver URL bar** (`/hook/{id}`) with one-click **Copy URL** (`glow-btn`), **Send Test** button (fires a sample JSON POST right to `/hook/{id}` so users immediately see it work), and live pause/resume toggle.
    - Empty state (`Waiting for first webhook...` styled directly after CordDrop's `"Waiting for USB-C"` glass checklist card: numbered 1-2-3 quickstart steps + one-click Copy URL + ready-to-paste `curl` command).
    - Selected Request Inspector (`glass-card`):
      - Summary strip: Method badge, full URI, client IP, received timestamp, payload size, **Copy as cURL**, Delete request.
      - Tabs: **Payload / Body** (pretty-printed JSON / XML / Form / Raw with Highlight.js + copy button), **Headers** (clean key-value table), **Query Params**, **Raw Request**.

---

## 6. What's Left to the Builder
- Exact polling interval (`2s` when tab visible, paused when tab hidden via `document.visibilityState`) and toast notifications on copy/test actions.
- Clean responsive drawer behavior for mobile viewports (`< 768px`).
- PHP unit/integration smoke tests verifying routing, `.json` 403 lockdown, webhook capture, and 100/day rate limiting.
