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

class OuiVendorResolver
{
    const REPLACE_OUI_TABLE = 'vendordevices_replace_oui';

    /** @var array<string,string>|null */
    private static $vendorMap = null;

    /** @var array<int,string>|null */
    private static $replaceOuiList = null;

    /** @var array<int,array>|null */
    private static $replaceOuiEntries = null;

    /** @var bool|null */
    private static $replaceOuiTableExists = null;

    public static function normalizeOui($value)
    {
        return strtoupper(preg_replace('/[^a-fA-F0-9]/', '', (string) $value));
    }

    public static function ouiFromMac($mac)
    {
        $oui = strtoupper(str_replace(array(':', '-'), '', (string) $mac));
        return substr($oui, 0, 6);
    }

    /**
     * @return array<string,string> map of OUI (6 hex chars) => vendor name
     */
    public static function getVendorMap()
    {
        if (self::$vendorMap !== null) {
            return self::$vendorMap;
        }

        $map = array();
        $ethercodes = LIB_DIR . DIRECTORY_SEPARATOR . 'ethercodes.txt';

        if (is_readable($ethercodes)) {
            $cache_key = 'vendordevices_oui_map_' . filemtime($ethercodes);
            if (function_exists('apcu_fetch')) {
                $cached = apcu_fetch($cache_key, $ok);
                if ($ok) {
                    self::$vendorMap = $cached;
                    return self::$vendorMap;
                }
            }

            $fh = fopen($ethercodes, 'r');
            if ($fh) {
                while (($line = fgets($fh)) !== false) {
                    $line = trim($line);
                    if ($line === '' || $line[0] === '#') {
                        continue;
                    }
                    $pos = strpos($line, ':');
                    if ($pos === false) {
                        continue;
                    }
                    $oui = self::normalizeOui(substr($line, 0, $pos));
                    $vendor = substr($line, $pos + 1);
                    if (strlen($oui) === 6) {
                        $map[$oui] = $vendor;
                    }
                }
                fclose($fh);
            }

            if (function_exists('apcu_store')) {
                apcu_store($cache_key, $map, 3600);
            }
        }

        self::$vendorMap = $map;
        return self::$vendorMap;
    }

    public static function getVendor($oui)
    {
        $oui = self::normalizeOui($oui);
        $map = self::getVendorMap();
        return isset($map[$oui]) ? $map[$oui] : null;
    }

    /**
     * Parses a comma-separated string of OUIs into a normalized, deduplicated
     * list of 6-char hex OUIs. Pure function, kept for backward compatibility
     * with the legacy `vendordevices.replace_oui` ini config value.
     *
     * @return array<int,string>
     */
    public static function parseOuiList($raw)
    {
        $list = array();
        foreach (explode(',', (string) $raw) as $p) {
            $p = self::normalizeOui(trim($p));
            if (strlen($p) === 6) {
                $list[] = $p;
            }
        }

        return array_values(array_unique($list));
    }

    private static function db()
    {
        return class_exists('LMSDB') ? LMSDB::getInstance() : null;
    }

    private static function replaceOuiTableExists($DB)
    {
        if (self::$replaceOuiTableExists !== null) {
            return self::$replaceOuiTableExists;
        }

        self::$replaceOuiTableExists = (bool) $DB->GetOne(
            'SELECT 1 FROM information_schema.tables WHERE table_name = ?',
            array(self::REPLACE_OUI_TABLE)
        );

        return self::$replaceOuiTableExists;
    }

    /**
     * OUIs flagged for replacement, merged from the plugin's own DB table
     * (managed via the UI) and the legacy `vendordevices.replace_oui` ini
     * config value (kept as a read-only fallback for entries not yet
     * migrated to the DB).
     *
     * @return array<int,array{oui:string,note:?string,added_at:?string,source:string}>
     */
    public static function getReplaceOuiEntries()
    {
        if (self::$replaceOuiEntries !== null) {
            return self::$replaceOuiEntries;
        }

        $entries = array();
        $seen = array();

        $DB = self::db();
        if ($DB && self::replaceOuiTableExists($DB)) {
            $rows = $DB->GetAll(
                'SELECT oui, note, added_at FROM ' . self::REPLACE_OUI_TABLE . ' ORDER BY oui'
            );
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $oui = self::normalizeOui($row['oui']);
                    if (strlen($oui) !== 6) {
                        continue;
                    }
                    $entries[] = array(
                        'oui'      => $oui,
                        'note'     => $row['note'],
                        'added_at' => $row['added_at'],
                        'source'   => 'db',
                    );
                    $seen[$oui] = true;
                }
            }
        }

        foreach (self::parseOuiList(ConfigHelper::getConfig('vendordevices.replace_oui', '')) as $oui) {
            if (isset($seen[$oui])) {
                continue;
            }
            $entries[] = array(
                'oui'      => $oui,
                'note'     => null,
                'added_at' => null,
                'source'   => 'config',
            );
        }

        self::$replaceOuiEntries = $entries;
        return $entries;
    }

    /**
     * @return array<int,string> list of normalized 6-char OUIs flagged for replacement
     */
    public static function getReplaceOuiList()
    {
        if (self::$replaceOuiList !== null) {
            return self::$replaceOuiList;
        }

        self::$replaceOuiList = array_map(
            function ($entry) {
                return $entry['oui'];
            },
            self::getReplaceOuiEntries()
        );

        return self::$replaceOuiList;
    }

    public static function isFlaggedForReplacement($oui)
    {
        return in_array(self::normalizeOui($oui), self::getReplaceOuiList(), true);
    }

    /**
     * Adds (or updates the note of) an OUI in the DB-backed replacement list.
     *
     * @return bool true on success, false if the OUI is invalid or the DB
     *              table hasn't been installed yet (see install.sql)
     */
    public static function addReplaceOui($oui, $note = null, $userid = null)
    {
        $oui = self::normalizeOui($oui);
        if (strlen($oui) !== 6) {
            return false;
        }

        $DB = self::db();
        if (!$DB || !self::replaceOuiTableExists($DB)) {
            return false;
        }

        $note = ($note !== null && trim($note) !== '') ? trim($note) : null;

        $DB->Execute(
            'INSERT INTO ' . self::REPLACE_OUI_TABLE . ' (oui, note, userid)'
            . ' VALUES (?, ?, ?)'
            . ' ON CONFLICT (oui) DO UPDATE SET note = EXCLUDED.note',
            array($oui, $note, $userid ?: null)
        );

        self::reset();
        return true;
    }

    /**
     * Removes an OUI from the DB-backed replacement list. Has no effect on
     * OUIs coming from the legacy ini config fallback.
     *
     * @return bool true on success, false if the OUI is invalid or the DB
     *              table hasn't been installed yet
     */
    public static function removeReplaceOui($oui)
    {
        $oui = self::normalizeOui($oui);
        if (strlen($oui) !== 6) {
            return false;
        }

        $DB = self::db();
        if (!$DB || !self::replaceOuiTableExists($DB)) {
            return false;
        }

        $DB->Execute('DELETE FROM ' . self::REPLACE_OUI_TABLE . ' WHERE oui = ?', array($oui));

        self::reset();
        return true;
    }

    /**
     * Resets in-process caches (useful for tests or after config/DB changes).
     */
    public static function reset()
    {
        self::$vendorMap = null;
        self::$replaceOuiList = null;
        self::$replaceOuiEntries = null;
        self::$replaceOuiTableExists = null;
    }
}
