-- LMSVendorDevicesPlugin - Database Schema
-- PostgreSQL version
-- Run manually once when installing/upgrading the plugin:
--   psql -U <user> -d <lms_db> -f install.sql
--
-- Backs the "OUI flagged for replacement" list so it can be managed from
-- the plugin's own UI instead of editing lms.ini by hand. Any OUIs already
-- present in the legacy `vendordevices.replace_oui` ini setting keep working
-- as a read-only fallback until moved here.

CREATE TABLE IF NOT EXISTS vendordevices_replace_oui (
    oui CHAR(6) PRIMARY KEY,
    note VARCHAR(255),
    userid INTEGER,
    added_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
);
