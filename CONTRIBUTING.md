# Contributing to QBLHook

Thank you for helping improve **QBLHook**!

## Core Design Principles

1. **Zero Backend Dependencies**: QBLHook intentionally runs on pure native PHP 8.0+ without Composer packages, Node build pipelines, or external database daemons so anyone can drop the folder onto a staging server or internal VPC in seconds.
2. **Strict Data Lockdown**: Captured webhook payloads and metadata live inside `data/` as JSON documents. Never weaken the `.htaccess`, `router.php`, or `index.php` rules that block direct HTTP access to `.json`, `.lock`, `.md`, and internal directories (`403 Forbidden`).
3. **UUIDv4 Everywhere**: Every endpoint ID and captured request ID must be validated with `qbl_normalize_uuid4()` before touching filesystem paths.

## Local Development

Start the local server:

```bash
php -S 127.0.0.1:8090 router.php
```

Open `http://127.0.0.1:8090` in your browser.

## Running the Test Suite

Before opening a Pull Request, verify PHP syntax and run all test suites:

```bash
for f in index.php router.php src/*.php views/*.php views/partials/*.php tests/*.php; do php -l "$f" || exit 1; done
php -d zend.assertions=1 -d assert.exception=1 tests/BootstrapTest.php
php -d zend.assertions=1 -d assert.exception=1 tests/NoSqlStoreTest.php
php -d zend.assertions=1 -d assert.exception=1 tests/HttpIntegrationTest.php
```

## Submitting Changes

1. Fork the repository and create a feature branch (`git checkout -b feat/your-feature`).
2. Add tests covering your bugfix or feature in `tests/`.
3. Ensure all tests pass cleanly with zero PHP warnings or deprecations.
4. Open a Pull Request describing what changed and why.
