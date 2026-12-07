<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

$sql = [
    'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'tt_customer_otp`',
    'DROP TABLE IF EXISTS `' . _DB_PREFIX_ . 'tt_customer_otp_logs`',
];
foreach ($sql as $q) {
    if (!Db::getInstance()->execute($q)) {
        return false;
    }
}
return true;