# Contributing

Thanks for helping improve MD Pause Reminders. The module is licensed AGPL-3.0-only; by contributing you agree your contribution is released under the same licence.

## Ground rules

- Never modify WHMCS core files or its database schema; use documented hooks, APIs and Capsule.
- Keep the source readable and unencoded. No third-party runtime dependencies.
- Keep PHP 7.4-compatible syntax (no `match`, `?->`, union types, `mixed`, constructor promotion, `str_contains`, …). `tests/StaticChecksTest.php` checks the most common cases.
- Escape all output, validate all input, and re-check authorization server-side.
- Every state-changing operation must be idempotent and recoverable, and every write to a WHMCS service must be verified by reading it back.
- Add the SPDX header and the direct-access guard to every new PHP file.
- Do not claim compatibility with a WHMCS or PHP version you have not actually tested.

## Workflow

1. Fork and create a branch.
2. Run `php -l` on changed files and `php tests/run.php`; add tests for new logic.
3. Update `CHANGELOG.md` and the documentation.
4. Open a pull request describing what was tested and on which WHMCS/PHP versions.

Never attach real invoices, client data, credentials or logs to issues or pull requests.
