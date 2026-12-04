# MD Pause Reminders for WHMCS

> **Development preview — WHMCS runtime compatibility has not yet been verified. Not recommended for production use.**

**Author:** Yak Brains · **Version:** 0.1 (pre-release) · **License:** [AGPL-3.0-only](LICENSE) · **Type:** WHMCS Addon Module

Open-source WHMCS addon to pause individual invoice payment reminders and protect hosting services from automatic suspension during project development.

---

## Problem statement

Web design and development agencies often bill a project on one WHMCS invoice (domain, hosting, maintenance and the development work), collect a 50% advance, and expect the balance only when the project is finished 30–45 days later.

For that whole period the invoice is still *Unpaid*, so WHMCS keeps sending upcoming and overdue payment reminders, and may automatically suspend the hosting service on the same invoice. Clients who have paid exactly what was agreed get confusing "you are overdue" emails.

MD Pause Reminders lets an administrator, **for one invoice only**:

1. **Pause** the payment reminder emails.
2. Optionally (experimental) protect selected hosting services from automatic suspension.
3. **Resume** reminders when the project is complete, with a new due date and an optional immediate reminder.

Everything else in WHMCS keeps working normally: the invoice stays Unpaid, clients can still view and pay it, partial payments stay recorded, and no global setting is changed.

## Features

- **Per-invoice reminder pause.** Suppresses only the four standard payment reminder templates (exact name match) for the paused invoice, through the documented `EmailPreSend` hook. No subject or keyword matching, no client-wide suppression.
- **Invoice page panel.** A status panel with links appears on the admin invoice page (`AdminInvoicesControlsOutput`); settings live on a dedicated per-invoice addon page, so there is no fragile DOM manipulation.
- **Resume workflow.** Confirmation page with outstanding balance, original and new due date (default: today + 7 days), "send payment reminder immediately" (default on), and a hosting protection choice. The due date is changed with the documented `UpdateInvoice` API and verified. The reminder is sent with `SendEmail`; a failure is reported honestly and can be retried safely.
- **Hosting protection (experimental, off by default).** Uses the native *Override Auto-Suspend* service setting. Original values are saved first, every write is read back, and the original override (status and expiry date) is restored exactly. Reference-counted when several invoices protect the same service.
- **Hosting release choices on resume:** release immediately, release on a date (default: new due date + 7 days), or keep protected until the invoice is fully paid.
- **Automatic cleanup** when an invoice is paid, cancelled or refunded (hooks) or deleted (daily reconciliation). Partial payments never resume reminders or release protection.
- **Central dashboard** (Addons → MD Pause Reminders): summary cards (per-currency totals), filters, search, sorting, pagination, a non-intrusive "paused for more than 45 days" marker, and per-invoice audit history.
- **Safe deactivation:** deactivation restores every protected service first and is refused while anything cannot be restored safely. A "Prepare for deactivation" page and manual recovery steps are provided.
- **Audit trail** in module tables plus the native WHMCS Activity Log for significant actions.

Screenshots: none yet — they will be added once the module has run on a real WHMCS installation.

## Important behaviour you should know

- **Manual reminders are blocked too.** While an invoice is paused, an administrator-initiated "Invoice Payment Reminder" or overdue notice for that invoice is suppressed as well, because WHMCS does not let an addon distinguish it from the automated one. Resume reminders first if you want to send one manually.
- **Only reminder emails are paused.** Pausing does **not** pause late fees, automatic payment capture, automatic invoice cancellation, domain expiry or any other WHMCS automation, and it does not change those settings. Review them for invoices you pause.
- **Hosting protection is per service, not per invoice.** The native override applies to the whole service, so an unrelated unpaid invoice for the same service is also affected. It does not prevent manual suspension and does not unsuspend an already suspended service.
- WHMCS documents that the override also temporarily prevents automatic termination for nonpayment. This addon has **not yet verified** that on a live installation.
- If reminder suppression cannot read its own tables (for example a database error), the email is sent normally and a diagnostic is written to the Activity Log. Suppression cannot be guaranteed during such a failure.

## Compatibility

| Item | Status |
|---|---|
| Target WHMCS versions | 8.8.0 and 8.13.8 |
| Runtime tested on WHMCS 8.8.0 | **No** |
| Runtime tested on WHMCS 8.13.8 | **No** |
| PHP | Source is written to stay PHP 7.4-compatible. Unit tests and syntax checks were run only on PHP 8.4.25, which does **not** prove 7.4 compatibility. |
| Database | MySQL / MariaDB through WHMCS Capsule (module tables use InnoDB). Not yet run against a real database. |
| WHMCS 9.x | Out of scope for 0.1 |

WHMCS' published system requirements for currently supported versions list PHP 7.2, 7.3, 7.4, 8.1, 8.2 and 8.3. A per-version PHP matrix for 8.8.0 could not be retrieved while preparing this release; check your installation's own requirements.

## Installation

1. Download `pause_reminders-0.1.zip` from the [releases page](https://github.com/thai916/pause_reminders/releases).
2. Extract it. It contains `modules/addons/pause_reminders/`.
3. Upload that folder to your WHMCS installation at `/modules/addons/pause_reminders/` (use a **staging** copy).
4. In the admin area open **System Settings → Addon Modules**, find *MD Pause Reminders* and click **Activate**.
5. Click **Configure**, tick the administrator role(s) under **Access Control**, and save. Leave *Enable hosting protection* off until you have tested it on staging.
6. Open **Addons → MD Pause Reminders**.
7. Open an existing unpaid invoice: the *MD Pause Reminders* panel appears near the invoice controls.

More detail: [docs/INSTALLATION.md](docs/INSTALLATION.md).

## Usage

1. On an unpaid invoice with an outstanding balance, click **Configure** in the MD Pause Reminders panel.
2. Tick **Pause payment reminders**, add an internal note and **Save Settings**.
3. When the project is complete click **Resume Payment Reminders**, check the new due date, and confirm.
4. Reminders then follow your normal WHMCS schedule from the new due date.

See [docs/USER-GUIDE.md](docs/USER-GUIDE.md).

## Security considerations

- Every action is checked server-side against the administrator role access list; hiding buttons is not relied upon.
- State changes are POST-only and protected by the WHMCS admin CSRF token plus one-time form tokens for resume and retry.
- Invoice and service IDs are re-validated on each request; a service must be an item of type *Hosting* on the invoice and belong to the invoice client.
- Output is escaped; database access uses Capsule with bound parameters.
- No public endpoints, no external services, no telemetry, and no WHMCS core files are modified.

Report vulnerabilities as described in [SECURITY.md](SECURITY.md).

## Limitations (0.1)

- Not yet verified on any WHMCS installation (see [docs/TESTING.md](docs/TESTING.md) for the runtime checks still required).
- Hosting protection is experimental and disabled by default.
- Hosting protection covers invoice items of type *Hosting* only (not product addons or domains).
- Deleted invoices are detected by the daily reconciliation, not instantly.
- Late fees, automatic capture and automatic cancellation are not controlled by this module.
- English only.

## Upgrade instructions

Upload the new files over `/modules/addons/pause_reminders/` and open **System Settings → Addon Modules**; WHMCS runs the module upgrade routine when the version changes. Existing data and settings are preserved and tables are never dropped.

## Safe deactivation

1. Open **Addons → MD Pause Reminders → Hosting protection** and click **Release all and restore settings**.
2. Resolve anything shown as *Error* or *Conflict*.
3. Deactivate the addon.

Deactivation also tries to restore everything automatically and returns an error if it cannot. After deactivation the native WHMCS payment reminders for paused invoices resume. Data tables are kept.

## Manual recovery

If a hosting service keeps an unwanted auto-suspend override: open it under **Clients → Products/Services**, edit **Override Auto-Suspend**, and set it to the values recorded in `mod_md_pause_service_state` (`original_override_status`, `original_override_date`; `0000-00-00` means no expiry). To end a reminder pause directly in the database: `UPDATE mod_md_pause_reminders SET reminders_paused = 0 WHERE invoice_id = <ID>;`. Details: [docs/TROUBLESHOOTING.md](docs/TROUBLESHOOTING.md).

## Development

```text
php tests/run.php          # dependency-free unit tests (no WHMCS needed)
```

Repository layout: the installable module is `modules/addons/pause_reminders/`; tests are in `tests/`; documentation is in `docs/`. See [CONTRIBUTING.md](CONTRIBUTING.md).

## License

Copyright (C) 2026 Yak Brains. Licensed under the **GNU Affero General Public License v3.0 only** (SPDX: `AGPL-3.0-only`). See [LICENSE](LICENSE). This repository contains no WHMCS source code.
