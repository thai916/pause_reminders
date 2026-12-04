# Security Policy

> MD Pause Reminders 0.1 is a development preview and has not yet been verified on a live WHMCS installation. Do not use it in production.

## Reporting a vulnerability

Please **do not open a public issue** for security problems.

Use GitHub private vulnerability reporting: open the repository's **Security** tab and choose **Report a vulnerability**
(https://github.com/thai916/pause_reminders/security/advisories/new).

Include the module version, WHMCS and PHP versions, and steps to reproduce. Never include real client data, credentials, API keys or database dumps.

## What is in scope

- Authorization bypass (acting without addon role access).
- CSRF on any state-changing action.
- Injection (SQL, XSS) in the addon pages or the invoice panel.
- Acting on an invoice or hosting service the request should not be able to reach.
- Anything that could leave a hosting service protected or modified without a recovery path.

## Design notes

- All admin actions require addon role access, POST and the WHMCS admin token; resume and retry also use one-time form tokens.
- The module exposes no public endpoint, makes no outbound network calls and collects no telemetry.
- Source files refuse direct access (`defined('WHMCS')`).
- Unexpected exceptions are shown to administrators as a generic message; details go to the WHMCS Activity Log (truncated). Messages returned by WHMCS APIs for expected failures (for example an email error) are shown to the administrator, escaped.

## Supported versions

Only the latest release is supported. Version 0.1 is a pre-release.
