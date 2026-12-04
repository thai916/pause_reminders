# Changelog

All notable changes to MD Pause Reminders are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [0.1] - 2026-12-04 (development preview / pre-release)

> Development preview — WHMCS runtime compatibility has not yet been verified. Not recommended for production use.

### Added
- Per-invoice payment reminder pause using the `EmailPreSend` hook with an exact-match allowlist of the four standard reminder templates (optional extra templates must be of type `invoice`).
- Status panel on the admin invoice page (`AdminInvoicesControlsOutput`) linking to a dedicated per-invoice settings page.
- Resume workflow: new due date (default today + 7 days) through `UpdateInvoice`, verified; optional immediate reminder through `SendEmail` with safe retry; one-time form tokens against duplicate submissions.
- Experimental, opt-in hosting protection through the native Override Auto-Suspend setting: original settings preserved and restored exactly, every write verified by reading the service back, reference counting across invoices, conflict detection, rollback on failure.
- Hosting release choices on resume: immediately, on a date (default new due date + 7 days), or when the invoice is fully paid.
- Automatic cleanup on `InvoicePaid`, `InvoiceCancelled` and `InvoiceRefunded`; daily reconciliation (`DailyCronJob`) for deleted invoices, structural changes, scheduled releases and abandoned operations.
- Central dashboard with per-currency totals, filters, search, sorting, pagination and a long-pause indicator; per-invoice audit history; hosting protection overview with conflict resolution.
- Safe deactivation (automatic restoration, refusal when unresolved) and a "Prepare for deactivation" page.
- Dependency-free unit test suite and static checks; documentation; AGPL-3.0-only licence.

### Known limitations
- Not verified on any WHMCS installation (8.8.0 or 8.13.8). See `docs/TESTING.md`.
- Hosting protection is disabled by default and experimental.
