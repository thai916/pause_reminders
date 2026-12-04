<?php
/**
 * MD Pause Reminders - WHMCS addon module.
 *
 * Pause payment reminders for individual invoices and optionally protect
 * associated hosting services from automatic suspension.
 *
 * Copyright (C) 2026 Yak Brains
 * SPDX-License-Identifier: AGPL-3.0-only
 *
 * This program is free software: you can redistribute it and/or modify it
 * under the terms of the GNU Affero General Public License, version 3 only,
 * as published by the Free Software Foundation. It is distributed WITHOUT ANY
 * WARRANTY; see the LICENSE file.
 */

if (!defined('WHMCS')) {
    die('This file cannot be accessed directly');
}

require_once __DIR__ . '/lib/bootstrap.php';

use YakBrains\PauseReminders\AdminController;
use YakBrains\PauseReminders\Container;
use YakBrains\PauseReminders\Lang;
use YakBrains\PauseReminders\Schema;
use YakBrains\PauseReminders\Support;
use YakBrains\PauseReminders\WhmcsGateway;

/**
 * Module metadata and configuration fields.
 */
function pause_reminders_config()
{
    return array(
        'name' => 'MD Pause Reminders',
        'description' => Lang::t('module.description'),
        'author' => 'Yak Brains',
        'language' => 'english',
        'version' => Support::VERSION,
        'fields' => array(
            'enable_hosting_protection' => array(
                'FriendlyName' => 'Enable hosting protection (EXPERIMENTAL)',
                'Type' => 'yesno',
                'Description' => 'Allows selected hosting services to be protected from automatic suspension through the native Override Auto-Suspend setting. Untested on a live WHMCS install - leave off in production.',
            ),
            'extra_templates' => array(
                'FriendlyName' => 'Additional reminder email templates',
                'Type' => 'textarea',
                'Rows' => '3',
                'Cols' => '40',
                'Description' => 'Optional. One exact template name per line. Only templates of type "invoice" are honoured. The four standard reminder templates are always included.',
            ),
            'age_days' => array(
                'FriendlyName' => 'Long-pause indicator (days)',
                'Type' => 'text',
                'Size' => '5',
                'Default' => (string) Support::DEFAULT_AGE_DAYS,
                'Description' => 'Informational marker for invoices paused longer than this. Nothing is changed automatically.',
            ),
        ),
    );
}

/**
 * Create the module tables. Safe to run repeatedly.
 */
function pause_reminders_activate()
{
    try {
        Schema::install();
        return array('status' => 'success', 'description' => Lang::t('life.activated'));
    } catch (\Throwable $e) {
        return array('status' => 'error', 'description' => 'Unable to create the addon tables: ' . $e->getMessage());
    }
}

/**
 * Deactivation is refused while an addon-applied hosting override cannot be
 * restored safely. Tables and history are never dropped.
 *
 * (Whether WHMCS honours an error return and keeps the module active must be
 * confirmed on a live install; the "Prepare for deactivation" action on the
 * Hosting protection page covers the case where it does not.)
 */
function pause_reminders_deactivate()
{
    try {
        if (!Schema::tablesExist()) {
            return array('status' => 'success', 'description' => Lang::t('life.deactivated'));
        }
        $adminId = WhmcsGateway::currentAdminId();
        $result = Container::hosting()->prepareForDeactivation($adminId > 0 ? $adminId : null);
        $count = count($result['unresolved']);
        if ($count > 0) {
            return array('status' => 'error', 'description' => Lang::t('life.deactivate_blocked', array('count' => $count)));
        }
        return array('status' => 'success', 'description' => Lang::t('life.deactivated'));
    } catch (\Throwable $e) {
        return array('status' => 'error', 'description' => 'Deactivation was refused because safety checks failed: ' . $e->getMessage());
    }
}

/**
 * Run after the module version changes. Existing data is preserved.
 *
 * @param array $vars ['version' => previously installed version, ...]
 */
function pause_reminders_upgrade($vars)
{
    $from = isset($vars['version']) ? (string) $vars['version'] : '0';
    Schema::upgrade($from);
}

/**
 * Admin area output (Addons > MD Pause Reminders).
 */
function pause_reminders_output($vars)
{
    try {
        $adminId = WhmcsGateway::currentAdminId();
        if (!WhmcsGateway::adminHasAccess($adminId)) {
            echo '<div class="alert alert-danger">' . Support::h(Lang::t('life.forbidden')) . '</div>';
            return;
        }
        if (!Schema::tablesExist()) {
            echo '<div class="alert alert-danger">' . Support::h(Lang::t('life.tables_missing')) . '</div>';
            return;
        }
        $isPost = isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'POST';
        if ($isPost) {
            // CSRF: refuse state changes unless the WHMCS admin token validates.
            if (!function_exists('check_token')) {
                echo '<div class="alert alert-danger">' . Support::h(Lang::t('life.csrf_missing')) . '</div>';
                return;
            }
            check_token('WHMCS.admin.default');
        }
        $token = function_exists('generate_token') ? (string) generate_token('plain') : '';
        $modulelink = isset($vars['modulelink']) ? (string) $vars['modulelink'] : 'addonmodules.php?module=' . Support::MODULE;
        $ageDays = isset($vars['age_days']) ? (int) $vars['age_days'] : Support::DEFAULT_AGE_DAYS;

        $controller = new AdminController(
            Container::reminders(),
            Container::hosting(),
            Container::store(),
            Container::gateway(),
            $modulelink,
            $adminId,
            $token,
            $ageDays
        );
        // $_POST is only handed over for genuine POST requests.
        echo $controller->dispatch($_GET, $isPost ? $_POST : array(), $isPost);
    } catch (\Throwable $e) {
        if (function_exists('logActivity')) {
            logActivity('MD Pause Reminders: admin page error - ' . Support::truncate($e->getMessage(), 200));
        }
        echo '<div class="alert alert-danger">' . Support::h(Lang::t('life.error', array(
            'message' => 'an unexpected error occurred; see System Activity Log',
        ))) . '</div>';
    }
}
