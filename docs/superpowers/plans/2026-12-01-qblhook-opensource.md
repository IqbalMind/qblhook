# QBLHook Open-Source & Standalone Platform Branding Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Package and brand QBLHook as a polished standalone open-source self-hosted webhook testing platform (`github.com/iqbalmind/qblhook`, MIT License).

**Architecture:** Add standard open-source repository documentation (`LICENSE`, `README.md`, `CONTRIBUTING.md`) while keeping `.md` files blocked from direct web serving via `.htaccess`/`router.php`/`index.php`, and update `views/landing.php`, `views/inspect.php`, and `assets/app.js` with standalone QBLHook open-source platform branding and a CordDrop-style `About` panel.

**Tech Stack:** Markdown, Native PHP 8+, HTML/Tailwind/CSS, Vanilla JS.

**Spec:** `/Users/mekari/Work/qblhook/docs/superpowers/specs/2026-12-01-qblhook-opensource-design.md`

## Global Constraints
- Standalone **QBLHook** branding only (`https://github.com/iqbalmind/qblhook`, MIT License).
- Zero external PHP dependencies; `.md` and `.json` files must continue returning `403 Forbidden` over HTTP.

## Review Focus
1. Direct HTTP requests to `/README.md` or `/CONTRIBUTING.md` must return `403 Forbidden` so server docs aren't exposed on deployed instances.
2. Inspector `About` navigation tab switches cleanly alongside `Requests`, `Connection & cURL`, and `Response & Quota` without breaking live webhook polling.

---

### Task 1: Open-Source Repository Kit (`LICENSE`, `README.md`, `CONTRIBUTING.md`)

**Files:**
- Create: `LICENSE`
- Create: `README.md`
- Create: `CONTRIBUTING.md`
- Modify: `tests/HttpIntegrationTest.php`

- [ ] **Step 1: Add failing HTTP test asserting `/README.md` is blocked (`403`) and UI exposes GitHub open-source branding**
- [ ] **Step 2: Run `HttpIntegrationTest.php` to watch it fail**
- [ ] **Step 3: Create `LICENSE`, `README.md`, and `CONTRIBUTING.md`**

---

### Task 2: Standalone Open-Source Platform Branding in Landing & Inspector UI

**Files:**
- Modify: `views/landing.php`
- Modify: `views/inspect.php`
- Modify: `assets/app.js`

- [ ] **Step 1: Update `views/landing.php` with Open-Source Self-Hosted Webhook Testing Platform branding, GitHub button, 3-pillar feature cards, and MIT footer**
- [ ] **Step 2: Add CordDrop-style `About` tab to `views/inspect.php` and wire tab switching in `assets/app.js`**
- [ ] **Step 3: Run PHP syntax lint and all 3 test suites (`BootstrapTest`, `NoSqlStoreTest`, `HttpIntegrationTest`)**
