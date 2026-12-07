<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [];

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'tt_customer_otp` (
    `id_customer_otp` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_customer` INT(11) UNSIGNED NOT NULL,
    `totp_secret` VARCHAR(64) NOT NULL,
    `otp_enabled` TINYINT(1) UNSIGNED NOT NULL DEFAULT 0,
    `otp_method` VARCHAR(16) NOT NULL DEFAULT "email",
    `recovery_codes_json` TEXT NULL,
    `email_otp_hash` VARCHAR(255) NULL,
    `email_otp_exp` INT(11) UNSIGNED NULL,
    `failed_attempts` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `locked_until` DATETIME NULL,
    `last_verified_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL,
    `updated_at` DATETIME NOT NULL,
    PRIMARY KEY (`id_customer_otp`),
    UNIQUE KEY `uniq_customer` (`id_customer`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

$sql[] = 'CREATE TABLE IF NOT EXISTS `' . _DB_PREFIX_ . 'tt_customer_otp_logs` (
    `id_log` INT(11) UNSIGNED NOT NULL AUTO_INCREMENT,
    `id_customer` INT(11) UNSIGNED NOT NULL DEFAULT 0,
    `email` VARCHAR(160) NULL,
    `event_type` VARCHAR(32) NOT NULL,
    `ip_address` VARCHAR(64) NOT NULL,
    `details` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL,
    PRIMARY KEY (`id_log`),
    KEY `idx_created` (`created_at`),
    KEY `idx_customer` (`id_customer`)
) ENGINE=' . _MYSQL_ENGINE_ . ' DEFAULT CHARSET=utf8mb4;';

foreach ($sql as $q) {
    if (!Db::getInstance()->execute($q)) {
        return false;
    }
}
return true;