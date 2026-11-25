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

class LMSVendorDevicesPlugin extends LMSPlugin
{
    const PLUGIN_NAME = 'LMS Vendor Devices Plugin';
    const PLUGIN_DESCRIPTION = 'Lista urzadzen wedlug prefiksu OUI (producenta MAC).';
    const PLUGIN_AUTHOR = 'Lukasz Kopiszka <lukasz@alfa-system.pl>';
    const PLUGIN_SOFTWARE_VERSION = '1.1.0';
    const PLUGIN_DIRECTORY_NAME = 'LMSVendorDevicesPlugin';

    public function registerHandlers()
    {
        $this->handlers = array(
            'menu_initialized' => array(
                'class'  => 'VendorDevicesHandler',
                'method' => 'menuVendorDevices',
            ),
            'smarty_initialized' => array(
                'class'  => 'VendorDevicesHandler',
                'method' => 'smartyVendorDevices',
            ),
            'modules_dir_initialized' => array(
                'class'  => 'VendorDevicesHandler',
                'method' => 'modulesDirVendorDevices',
            ),
            'access_table_initialized' => array(
                'class'  => 'VendorDevicesHandler',
                'method' => 'accessTableInit',
            ),
            'nodeinfo_before_display' => array(
                'class'  => 'VendorDevicesHandler',
                'method' => 'nodeInfoBeforeDisplay',
            ),
        );
    }
}

require_once __DIR__ . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'OuiVendorResolver.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'handlers' . DIRECTORY_SEPARATOR . 'VendorDevicesHandler.php';
