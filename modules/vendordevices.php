<?php
/*
 * Copyright (C) 2026 Łukasz Kopiszka
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License Version 2
 * as published by the Free Software Foundation.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
 * GNU General Public License for more details.
 */

$layout['pagetitle'] = trans('Vendor Devices (OUI)');

$access = AccessRights::getInstance();
$global_access_regexp = ConfigHelper::getConfig('phpui.global_access_regexp', '');
$global_allow = !Auth::GetCurrentUser()
    || (!empty($global_access_regexp) && preg_match('/' . $global_access_regexp . '/i', 'vendordevices'));

$allow = false;
if (Auth::GetCurrentUser() && ($rights = $LMS->GetUserRights(Auth::GetCurrentUser()))) {
    $allow = $access->checkRights('vendordevices', $rights, $global_allow);
}

if (!$global_allow && !$allow) {
    $layout['error'] = trans('Access denied!');
    $SMARTY->display('noaccess.html');
    die;
}

$DB = $LMS->DB;

$vendordevices_asset_ver = (int) @filemtime(__DIR__ . '/../templates/vendordevices.css');

// ---- CSRF (token HMAC powiązany z sesją i akcją) ----
if (empty($_SESSION['vendordevices_csrf_key'])) {
    $_SESSION['vendordevices_csrf_key'] = bin2hex(random_bytes(32));
}
$vendordevices_csrf_token = function ($action) {
    return hash_hmac('sha256', session_id() . $action, $_SESSION['vendordevices_csrf_key']);
};

// ---- MANAGE REPLACEMENT LIST (add/remove OUI) ----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['vendordevices_action'])) {
    $action = (string) $_POST['vendordevices_action'];

    if (!hash_equals($vendordevices_csrf_token($action), (string) ($_POST['vendordevices_csrf'] ?? ''))) {
        $layout['error'] = trans('Access denied!');
        $SMARTY->display('noaccess.html');
        die;
    }

    if ($action === 'add_replace_oui' && isset($_POST['oui'])) {
        OuiVendorResolver::addReplaceOui(
            $_POST['oui'],
            isset($_POST['note']) ? $_POST['note'] : null,
            Auth::GetCurrentUser()
        );
    } elseif ($action === 'remove_replace_oui' && isset($_POST['oui'])) {
        OuiVendorResolver::removeReplaceOui($_POST['oui']);
    }

    $SESSION->redirect('?m=vendordevices');
}

$oui_map = OuiVendorResolver::getVendorMap();
$replace_oui = OuiVendorResolver::getReplaceOuiList();

// ---- DETAIL VIEW ----
if (isset($_GET['oui'])) {
    $oui = OuiVendorResolver::normalizeOui($_GET['oui']);
    if (strlen($oui) !== 6) {
        $SESSION->redirect('?m=vendordevices');
    }

    $vendor = isset($oui_map[$oui]) ? $oui_map[$oui] : trans('Unknown vendor');
    $is_replace = in_array($oui, $replace_oui);

    $rows = $DB->GetAll(
        'SELECT'
        . ' c.id AS customerid,'
        . ' c.lastname || \' \' || c.name AS customername,'
        . ' c.deleted AS customer_deleted,'
        . ' c.status AS customer_status,'
        . ' n.id AS nodeid,'
        . ' n.name AS nodename,'
        . ' inet_ntoa(n.ipaddr) AS nodeip,'
        . ' m.mac,'
        . ' n.lastonline'
        . ' FROM macs m'
        . ' JOIN nodes n ON n.id = m.nodeid'
        . ' JOIN customers c ON c.id = n.ownerid'
        . " WHERE UPPER(LEFT(REPLACE(REPLACE(m.mac, ':', ''), '-', ''), 6)) = ?"
        . ' ORDER BY c.deleted, c.status, c.lastname, c.name, n.name',
        array($oui)
    );

    if (!is_array($rows)) {
        $rows = array();
    }

    $lp = 1;
    foreach ($rows as &$row) {
        $row['lp'] = $lp++;
    }
    unset($row);

    $SMARTY->assign('vendordevices_rows', $rows);
    $SMARTY->assign('vendordevices_current_oui', $oui);
    $SMARTY->assign('vendordevices_asset_ver', $vendordevices_asset_ver);
    $SMARTY->assign('vendordevices_current_vendor', $vendor);
    $SMARTY->assign('vendordevices_is_replace', $is_replace);
    $SMARTY->display('vendordevicesdetail.html');
    die;
}

// ---- SUMMARY VIEW ----
$rows = $DB->GetAll(
    "SELECT"
    . " UPPER(LEFT(REPLACE(REPLACE(m.mac, ':', ''), '-', ''), 6)) AS oui,"
    . " COUNT(DISTINCT m.nodeid) AS device_count"
    . " FROM macs m"
    . " JOIN nodes n ON n.id = m.nodeid"
    . " GROUP BY oui"
    . " ORDER BY device_count DESC"
);

if (!is_array($rows)) {
    $rows = array();
}

$grouped = array();
$total = 0;
foreach ($rows as $row) {
    $vendor = isset($oui_map[$row['oui']]) ? $oui_map[$row['oui']] : trans('Unknown vendor');
    $count = (int) $row['device_count'];
    $is_replace = in_array($row['oui'], $replace_oui);
    $total += $count;

    if (!isset($grouped[$vendor])) {
        $grouped[$vendor] = array(
            'vendor'     => $vendor,
            'total'      => 0,
            'replace'    => 0,
            'is_replace' => false,
            'ouis'       => array(),
        );
    }
    $grouped[$vendor]['total'] += $count;
    if ($is_replace) {
        $grouped[$vendor]['replace'] += $count;
        $grouped[$vendor]['is_replace'] = true;
    }
    $grouped[$vendor]['ouis'][] = array(
        'oui'          => $row['oui'],
        'device_count' => $count,
        'is_replace'   => $is_replace,
    );
}

usort($grouped, function($a, $b) { return $b['total'] - $a['total']; });

$lp = 1;
foreach ($grouped as &$g) {
    $g['lp'] = $lp++;
}
unset($g);

$replace_oui_entries = OuiVendorResolver::getReplaceOuiEntries();
foreach ($replace_oui_entries as &$entry) {
    $entry['vendor'] = isset($oui_map[$entry['oui']]) ? $oui_map[$entry['oui']] : trans('Unknown vendor');
}
unset($entry);

$SMARTY->assign('vendordevices_grouped', array_values($grouped));
$SMARTY->assign('vendordevices_total', $total);
$SMARTY->assign('vendordevices_asset_ver', $vendordevices_asset_ver);
$SMARTY->assign('vendordevices_csrf', array(
    'add'    => $vendordevices_csrf_token('add_replace_oui'),
    'remove' => $vendordevices_csrf_token('remove_replace_oui'),
));
$SMARTY->assign('vendordevices_has_replace', !empty($replace_oui));
$SMARTY->assign('vendordevices_replace_entries', $replace_oui_entries);
$SMARTY->display('vendordevices.html');
