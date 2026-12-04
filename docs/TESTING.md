# Testing

> Development preview — WHMCS runtime compatibility has not yet been verified. Not recommended for production use.

This document separates what was **actually executed** from what **still has to be executed on a WHMCS installation**. No result below is assumed.

Never run cron suspension, termination or real email delivery tests against production client accounts.

## 1. Automated checks (executed)

Environment: PHP 8.4.25 (CLI) on Windows. No WHMCS, MySQL, PHP 7.4 or PHP 8.1–8.3 was available.

| Check | Command | Result (release 0.1) |
|---|---|---|
| PHP syntax check of every `.php` file (module and tests: 44 files) | `php -l <file>` for each file | **Passed** – 0 errors |
| Dependency-free unit tests | `php tests/run.php` | **Passed** – 125 tests, 813 assertions, 0 failures |
| Translation keys, licence headers, direct-access guards, forbidden syntax heuristics | included in `tests/run.php` (`StaticChecksTest`) | **Passed** |
| Code/schema column consistency and interface conformance | included in `tests/run.php` (`SchemaConsistencyTest`) | **Passed** |

Result line of the last run: `Tests: 125, passed: 125, failed: 0, assertions: 813`

### What the unit tests cover

They run the module's real business logic against an in-memory store and a fake WHMCS gateway with failure injection:

- Exact template allowlist and `EmailPreSend` decision (suppress only an allowlisted invoice-type template of a paused invoice; nothing else; minimal lookups).
- Pause / resume / cleanup / reconciliation workflows, including: due-date API failure, silent no-op, record-save failure with compensating due-date revert, email failure and safe retry, repeated and forged form tokens, partial payments, paid/cancelled/refunded/deleted invoices, reopened and split invoices, structural changes.
- Hosting protection: first-protection capture of original settings, exact restoration (including a pre-existing override with an expiry date), reference counting across invoices, ownership checks, read-back verification, rollback of failed or garbled writes, failed rollback with recoverable state, manual-change conflict detection, concurrent operations during apply/restore, lost insert race, crash recovery, scheduled release, deactivation preparation.
- All admin pages render without PHP notices; output is escaped; state changes are ignored on GET; forged ids are refused.

### What they do **not** prove

- Anything about real WHMCS behaviour: hooks firing, API behaviour, email template names, database schema creation, admin UI placement, CSRF helpers, role access, deactivation behaviour.
- `CapsuleStore`, `Schema`, `WhmcsGateway`, `HookHandlers`, `pause_reminders.php` and `hooks.php` are **not executed** by the unit tests (they need WHMCS/Capsule). They pass `php -l` only.
- PHP 7.4 compatibility. PHP 8.4 syntax checks do **not** establish backward compatibility. `StaticChecksTest` bans the common PHP 8-only constructs (heuristic), but the module must still be run on PHP 7.4 to claim compatibility.

## 2. Assumptions that must be verified at runtime

Each item is **Not executed** until you record a result.

| # | Assumption | How to verify | Result |
|---|---|---|---|
| U1 | For the four reminder templates, `EmailPreSend` `relid` is the invoice ID, and the template names are exactly as in the allowlist, on 8.8.0 and 8.13.8 | Temporarily log `$vars` in a throwaway hook, or run reminder cron with an invoice paused and confirm no email and a `reminder_suppressed` history entry | Not executed |
| U2 | `AdminInvoicesControlsOutput` renders the status panel on the invoice edit page in both versions | Open an invoice | Not executed |
| U3 | `UpdateClientProduct` accepts `overideautosuspend=on` with `overidesuspenduntil=0000-00-00` and stores no expiry; `off` + a date restores | Enable protection on a test service, inspect `tblhosting.overideautosuspend / overidesuspenduntil` | Not executed |
| U4 | Native override prevents automatic **suspension** for nonpayment | Overdue test service + run automation cron | Not executed |
| U5 | Native override prevents automatic **termination** for nonpayment | Same, beyond the termination threshold | Not executed |
| U6 | `pause_reminders_deactivate()` returning an error prevents deactivation | Create a *conflict* state, try to deactivate | Not executed |
| U7 | Role access is stored in `tbladdonmodules` (`setting = 'access'`, comma-separated role IDs) and `$_SESSION['adminid']` identifies the admin | Use two roles, one without access | Not executed |
| U8 | `check_token('WHMCS.admin.default')` / `generate_token('plain')` work inside addon output | Submit forms; send one POST without a token | Not executed |
| U9 | `localAPI()` (GetInvoice, UpdateInvoice, UpdateClientProduct, SendEmail) works without an admin username from admin pages, hooks and cron | Run the workflows | Not executed |
| U10 | Suppressed reminders do not leave WHMCS bookkeeping that prevents later reminders after resume | Pause, run cron on overdue days, resume with a new due date, run cron again | Not executed |
| U11 | `InvoicePaid`, `InvoiceCancelled`, `InvoiceRefunded` fire for admin-recorded payments, gateway payments, credit and refunds; `InvoiceSplit` fires with the documented parameters | Perform each action | Not executed |
| U12 | `GetInvoice` returns line items with `type = Hosting` and `relid = service id` | Inspect an order-generated invoice | Not executed |
| U13 | `tblconfiguration` keys `AutoSuspension`, `AutoSuspensionDays`, `AutoTermination`, `AutoTerminationDays` exist (used only for informational warnings) | Compare with *Automation Settings* | Not executed |
| U14 | Tables are created with InnoDB and the indexes in `Schema.php` on MySQL and MariaDB, on both WHMCS versions | Activate; `SHOW CREATE TABLE` | Not executed |
| U15 | `SendEmail` with `Invoice Payment Reminder` and the invoice ID sends the standard reminder with the current balance | Resume with "send now" | Not executed |
| U16 | Module code runs on PHP 7.4 (WHMCS 8.8.0 environment) and on the PHP 8.x used by 8.13.8 | Run everything on both | Not executed |

If U3 fails (the API does not store the "no expiry" date), hosting protection must stay disabled; the module will report the failed write and roll back, but the feature would need rework.

## 3. Staging setup

1. Obtain a WHMCS development licence and install **8.8.0** and **8.13.8** on separate staging sites (PHP 7.4 for 8.8.0 if supported by your install; the PHP version appropriate to 8.13.8).
2. Mail: use a mail catcher or "Disable email sending" plus the Email Log; never real client addresses.
3. Provisioning: use no server module (or a dummy/"Auto Release"-style test product). Never point suspension/termination tests at a real server.
4. Create a test client, a product with a hosting service, and an order that generates **one invoice with a domain, hosting and a custom line item**. Record a partial payment (50%).
5. Cron: run `php crons/cron.php` manually (or the documented per-task options) so you control when reminder and automation tasks execute. Adjust the invoice due date and service Next Due Date in the database/admin area to create the day-offset conditions.
6. Upload the module, activate, assign role access, and enable *Hosting protection* on staging only.
7. Record the results in the table below; attach nothing that contains real data.

## 4. Test checklist (A–M)

Status legend: **Unit** = business logic exercised by automated tests (executed, passed); **Runtime** = needs WHMCS (not executed).

| Test | Description | Unit | Runtime |
|---|---|---|---|
| A | Normal invoice (no pause) – reminders sent normally | Passed (decision logic: other invoices/templates not suppressed) | Not executed |
| B | Partial payment – invoice stays Unpaid, balance and history intact | Passed (module never changes billing data) | Not executed |
| C | Pause – upcoming, 1st, 2nd, 3rd overdue suppressed; other invoices unaffected | Passed (decision logic) | Not executed |
| D | Email isolation – creation, confirmation, receipt, hosting, domain, support unaffected | Passed (exact-match allowlist) | Not executed |
| E | Hosting protection – override enabled, original preserved, suspension and **termination** prevented, unrelated services unaffected | Passed for state handling; suspension/termination behaviour cannot be unit tested | Not executed |
| F | Pre-existing override restored exactly | Passed | Not executed |
| G | Multiple invoices on one service – reference counting | Passed | Not executed |
| H | Resume – due date +7 days, balance unchanged, optional reminder sent | Passed | Not executed |
| I | Keep hosting protected until paid; released on full payment | Passed | Not executed |
| J | Full payment while paused – pause removed, protection released, receipts unaffected | Passed (cleanup); WHMCS payment flow not exercised | Not executed |
| K | Errors/security – roles, forged ids, other-client service, bad dates, CSRF, repeat submits, API/DB/email failures, concurrency, manual override changes, cancelled/refunded/deleted/split invoices | Passed except role access and CSRF (WHMCS-provided) | Not executed |
| L | Install / repeat activation / upgrade / deactivate / reactivate / hook loading / custom admin dir | Not applicable (needs WHMCS) | Not executed |
| M | Run A–L on WHMCS 8.8.0 and 8.13.8 | – | Not executed |

### Runtime procedure (summary)

**A/C/D** – Create three unpaid invoices for one client; pause one. Move due dates so each reminder stage is due, run the invoice reminder cron, and check the Email Log: only the paused invoice's reminders are missing; its history shows `Payment reminder suppressed`. Trigger invoice creation, payment, domain and ticket emails and confirm they are sent.

**E/F** – Enable *Hosting protection*; protect a service whose override is off, and another with override on and an expiry date. Verify `tblhosting`, make the service overdue past the suspension and termination thresholds, run automation cron: no suspension/termination. Release and verify the exact original values.

**G** – Two invoices with items for the same service: release one, confirm the override remains, release the other, confirm restoration.

**H/I** – Resume with the default date; verify the invoice due date, the immediate email and that normal reminders follow. Repeat with each hosting choice; confirm the *date* choice releases on the daily cron after that date.

**J** – Record the final payment while paused/resumed; confirm *Paid* status, receipt email, pause removed, protection released.

**K** – As an admin without addon access request addon URLs; submit forms with a bad/missing token; replay a resume POST; change the native override by hand while protected; cancel, refund, delete, split and merge test invoices; make the API fail (e.g. block outgoing mail) and watch the failure reporting.

**L** – Activate twice, upgrade by bumping the version in a copy, deactivate with and without protected services, reactivate, use a renamed admin directory.

## 5. Results log (fill in on staging)

| Date | WHMCS version | PHP version | Tester | Tests run | Result / notes |
|---|---|---|---|---|---|
| | 8.8.0 | | | | |
| | 8.13.8 | | | | |
