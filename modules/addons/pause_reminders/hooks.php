<?php
/**
 * MD Pause Reminders - hook registrations (loaded by WHMCS for active addons).
 *
 * Copyright (C) 2026 Yak Brains
 * SPDX-License-Identifier: AGPL-3.0-only
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/bootstrap.php';

use YakBrains\PauseReminders\EmailGuard;
use YakBrains\PauseReminders\HookHandlers;

// Payment reminder suppression for individually paused invoices (exact template match).
add_hook('EmailPreSend', 1, function ($vars) {
    return EmailGuard::handle(is_array($vars) ? $vars : array());
});

// Status panel on the admin invoice page (links to the per-invoice addon page).
add_hook('AdminInvoicesControlsOutput', 1, function ($vars) {
    return HookHandlers::invoicePanel(is_array($vars) ? $vars : array());
});

// Cleanup. InvoicePaid runs after the receipt email and payment automation.
add_hook('InvoicePaid', 1, function ($vars) {
    HookHandlers::invoiceClosed(is_array($vars) ? $vars : array(), 'paid');
});
add_hook('InvoiceCancelled', 1, function ($vars) {
    HookHandlers::invoiceClosed(is_array($vars) ? $vars : array(), 'cancelled');
});
add_hook('InvoiceRefunded', 1, function ($vars) {
    HookHandlers::invoiceClosed(is_array($vars) ? $vars : array(), 'refunded');
});

// A reopened invoice is never silently re-protected.
add_hook('InvoiceUnpaid', 1, function ($vars) {
    HookHandlers::invoiceUnpaid(is_array($vars) ? $vars : array());
});

// Split invoices are flagged for review; protection is never transferred.
add_hook('InvoiceSplit', 1, function ($vars) {
    HookHandlers::invoiceSplit(is_array($vars) ? $vars : array());
});

// Lightweight reconciliation using the existing WHMCS daily cron (no extra cron job).
add_hook('DailyCronJob', 1, function ($vars) {
    HookHandlers::dailyCron();
});
