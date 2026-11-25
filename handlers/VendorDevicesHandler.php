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

class VendorDevicesHandler
{
    public function menuVendorDevices(array $hook_data = array())
    {
        $hook_data['nodes']['submenu'][] = array(
            'name' => trans('Vendor Devices (OUI)'),
            'link' => '?m=vendordevices',
            'tip'  => trans('List of nodes by MAC vendor prefix (OUI)'),
            'prio' => 200,
        );
        return $hook_data;
    }

    public function smartyVendorDevices(Smarty $hook_data)
    {
        $template_dirs = $hook_data->getTemplateDir();
        $plugin_templates = PLUGINS_DIR . DIRECTORY_SEPARATOR
            . LMSVendorDevicesPlugin::PLUGIN_DIRECTORY_NAME . DIRECTORY_SEPARATOR . 'templates';
        array_unshift($template_dirs, $plugin_templates);
        $hook_data->setTemplateDir($template_dirs);
        return $hook_data;
    }

    public function modulesDirVendorDevices(array $hook_data = array())
    {
        $plugin_modules = PLUGINS_DIR . DIRECTORY_SEPARATOR
            . LMSVendorDevicesPlugin::PLUGIN_DIRECTORY_NAME . DIRECTORY_SEPARATOR . 'modules';
        array_unshift($hook_data, $plugin_modules);
        return $hook_data;
    }

    public function accessTableInit()
    {
        $access = AccessRights::getInstance();
        $access->insertPermission(new Permission(
            'VENDORDEVICES_full_access',
            trans('Vendor Devices (OUI)'),
            '^vendordevices$'
        ), AccessRights::FIRST_FORBIDDEN_PERMISSION);
    }

    public function nodeInfoBeforeDisplay(array $hook_data = array())
    {
        $DB = LMSDB::getInstance();
        $nid = isset($_GET['id']) ? (int) $_GET['id'] : 0;

        $hook_data['nodeinfo']['vendordevices_match'] = null;

        if ($nid < 1) {
            return $hook_data;
        }

        $mac = $DB->GetOne('SELECT mac FROM macs WHERE nodeid = ? LIMIT 1', array($nid));

        if (!$mac) {
            return $hook_data;
        }

        $mac_oui = OuiVendorResolver::ouiFromMac($mac);

        if (OuiVendorResolver::isFlaggedForReplacement($mac_oui)) {
            $vendor = OuiVendorResolver::getVendor($mac_oui);
            $hook_data['nodeinfo']['vendordevices_match'] = array(
                'oui'    => $mac_oui,
                'vendor' => $vendor ? $vendor : $mac_oui,
                'mac'    => $mac,
                'asset_ver' => (int) @filemtime(__DIR__ . '/../templates/vendordevices.css'),
            );
        }

        return $hook_data;
    }
}
