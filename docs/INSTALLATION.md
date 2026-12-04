# Installation

> Development preview — WHMCS runtime compatibility has not yet been verified. Not recommended for production use. Install on a **staging** copy of WHMCS only.

## Requirements

- WHMCS 8.8.0 or 8.13.8 (the two targeted versions; neither has been runtime-tested yet).
- A PHP version supported by your WHMCS version. The source avoids PHP features newer than 7.4.
- MySQL or MariaDB (WHMCS' own database). The module creates four `mod_md_pause_*` tables.
- Working WHMCS cron (reminders, automation and the daily reconciliation all depend on it).

## Steps

1. **Download** `pause_reminders-0.1.zip` from the GitHub releases page.
2. **Extract** it. The archive contains a single folder tree: `modules/addons/pause_reminders/`.
3. **Upload** the `pause_reminders` folder to `<whmcs root>/modules/addons/pause_reminders/`. The addon works with a renamed admin directory because it only uses relative admin URLs and the WHMCS-provided module link.
4. **Activate**: *System Settings → Addon Modules → MD Pause Reminders → Activate*. This creates the tables (safe to repeat).
5. **Configure** (same page → *Configure*):
   - **Access Control:** tick the administrator role(s) that may use the addon. The invoice-page panel and every addon action check this on the server.
   - **Enable hosting protection (EXPERIMENTAL):** leave unticked until tested on staging.
   - **Additional reminder email templates:** optional; one exact template name per line. Only templates of type *invoice* are honoured.
   - **Long-pause indicator:** default 45 days (informational only).
6. Open **Addons → MD Pause Reminders**.
7. Open an existing unpaid invoice (*Billing → Invoices → edit*). The **MD Pause Reminders** panel appears below the invoice controls.

## After installing

- Check the four standard reminder templates exist under *System Settings → Email Templates* with these exact names (type *Invoice*): `Invoice Payment Reminder`, `First Invoice Overdue Notice`, `Second Invoice Overdue Notice`, `Third Invoice Overdue Notice`. If you renamed them, add the new names under *Additional reminder email templates*.
- Review *Automation Settings* for late fees, automatic capture and automatic cancellation. Pausing reminders does not affect those.

## Upgrading

Overwrite the files in `modules/addons/pause_reminders/`, then open *System Settings → Addon Modules*. WHMCS detects the new version and runs the upgrade routine. Data and settings are kept.

## Deactivating / removing

See "Safe deactivation" in the [README](../README.md). Tables are never dropped automatically. To remove the data after deactivation, drop the four `mod_md_pause_*` tables manually, only after confirming no service still has an addon-applied override (`mod_md_pause_service_state` rows other than `restored`).
