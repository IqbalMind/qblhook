# QBLHook Open-Source & Branding Specification

**Date:** 2026-12-01
**Repository:** `https://github.com/iqbalmind/qblhook`
**License:** MIT (`iqbalmind`)

## Intent & Positioning
Position **QBLHook** standalone as an **Open-Source, Self-Hosted Webhook Testing & Inspection Platform** (`MIT License`). When enterprise networks, egress firewalls, or webhook providers block third-party webhook bins or shared domains, teams can drop QBLHook onto any PHP 8+ server, allowed staging domain, internal VPC, or localhost in 30 seconds — with zero Composer packages and zero external databases.

## Scope & Approaches
- **Selected Approach**: Standalone QBLHook open-source branding (`github.com/iqbalmind/qblhook`) — no cross-product coupling — pairing comprehensive GitHub documentation (`README.md`, `LICENSE`, `CONTRIBUTING.md`) with refined CordDrop-inspired UI copy, a "Why Self-Host QBLHook?" feature strip, an `About` view in the Inspector sidebar (mirroring CordDrop's `About` nav item), and `.htaccess`/router protection ensuring `.md` docs remain blocked over public HTTP while visible on GitHub.
- **Rejected**: Suite umbrella / external database dependencies.

## Deliverables
1. `LICENSE`: Standard MIT License (`Copyright (c) 2026 iqbalmind`).
2. `README.md`: Hero badges, screenshots/preview overview, "Why QBLHook?" problem statement (bypassing blocked public webhook bins & keeping payloads private), feature matrix, 30-second deployment guides (Apache/LiteSpeed `.htaccess`, PHP built-in server, Docker one-liner, Nginx snippet), Security & Storage architecture, REST API endpoints, and test runner instructions.
3. `CONTRIBUTING.md`: Concise contributor workflow, zero-dependency rules, and test commands.
4. `views/landing.php`: Open-source badge + GitHub header button, "Self-Hosted Webhook Testing Platform" hero messaging, 3-card feature highlight row (Zero Dependencies, Private File-Based NoSQL, Built-In Daily Quota), and clean open-source footer.
5. `views/inspect.php` & `assets/app.js`: CordDrop-style `About` sidebar navigation item showing QBLHook open-source info, security guarantees, self-host quick command, and GitHub link.
