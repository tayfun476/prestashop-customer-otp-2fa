<?php
/**
 * TT Customer OTP (2FA) Guard — PrestaShop 1.7 / 8.x / 9.x Customer 2FA Module
 *
 * Allows customers to optionally enable 2FA OTP (Email OTP or Authenticator TOTP) from
 * their My Account page, while giving administrators global Off / Optional / Force-All control.
 * Zero native session_start() calls — 100% PrestaShop encrypted Cookie & Mail::Send() native.
 *
 * @author    Tayfun Taşkın <iletisim@tayfuntaskin.com.tr>
 * @copyright 2026 Tayfun Taşkın (https://tayfuntaskin.com.tr)
 * @license   Free Open-Source (Tayfun Taşkın signature must remain intact)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

require_once __DIR__ . '/classes/CustomerTotpHelper.php';

class TtCustomerOtp extends Module
{
    public const CFG_MODE         = 'TT_COTP_MODE';          // off | optional | force_all
    public const CFG_DEFAULT_METH = 'TT_COTP_DEFAULT_METH';  // email | totp
    public const CFG_MAX_ATTEMPTS = 'TT_COTP_MAX_ATTEMPTS';
    public const CFG_OTP_TIMEOUT  = 'TT_COTP_TIMEOUT_SECONDS';

    public function __construct()
    {
        $this->name = 'ttcustomerotp';
        $this->tab = 'front_office_features';
        $this->version = '1.1.0';
        $this->author = 'Tayfun Taşkın';
        $this->need_instance = 0;
        $this->bootstrap = true;
        $this->ps_versions_compliancy = [
            'min' => '1.7.0.0',
            'max' => '9.99.99',
        ];

        parent::__construct();

        $this->displayName = $this->l('TT Customer OTP (2FA) Doğrulama');
        $this->description = $this->l('PrestaShop 1.7 ve üzeri sürümler için müşteri girişlerinde 2FA OTP (E-posta / Authenticator) doğrulaması. Müşteri isteğe bağlı açabilir veya admin panelden herkese aktif/pasif yapılabilir. Geliştirici: Tayfun Taşkın.');
        $this->confirmUninstall = $this->l('TT Customer OTP modülünü kaldırmak istediğinize emin misiniz? Müşteri OTP ve log tabloları silinecektir.');
    }

    public function install()
    {
        if (!parent::install()) {
            return false;
        }
        if (!(include __DIR__ . '/sql/install.php')) {
            return false;
        }

        Configuration::updateValue(self::CFG_MODE, 'optional');
        Configuration::updateValue(self::CFG_DEFAULT_METH, 'email');
        Configuration::updateValue(self::CFG_MAX_ATTEMPTS, 5);
        Configuration::updateValue(self::CFG_OTP_TIMEOUT, 300);

        return $this->registerHook('displayCustomerAccount')
            && $this->registerHook('actionAuthentication')
            && $this->registerHook('actionCustomerLogoutAfter')
            && $this->registerHook('actionFrontControllerInitBefore');
    }

    public function uninstall()
    {
        Configuration::deleteByName(self::CFG_MODE);
        Configuration::deleteByName(self::CFG_DEFAULT_METH);
        Configuration::deleteByName(self::CFG_MAX_ATTEMPTS);
        Configuration::deleteByName(self::CFG_OTP_TIMEOUT);

        include __DIR__ . '/sql/uninstall.php';

        return parent::uninstall();
    }

    public function getOtpTimeoutSeconds()
    {
        $val = (int) Configuration::get(self::CFG_OTP_TIMEOUT);
        if ($val <= 0) {
            return 300;
        }
        return max(30, min(3600, $val));
    }

    public function formatTimeoutLabel($seconds)
    {
        $seconds = (int) $seconds;
        if ($seconds % 60 === 0) {
            return ((int) ($seconds / 60)) . ' dakika';
        }
        return $seconds . ' saniye';
    }

    /**
     * Global mode: 'off', 'optional', or 'force_all'
     */
    public function getGlobalMode()
    {
        $m = (string) Configuration::get(self::CFG_MODE);
        return in_array($m, ['off', 'optional', 'force_all'], true) ? $m : 'optional';
    }

    /**
     * Show "2FA Güvenlik (OTP)" link inside Customer My Account page (when mode != off)
     */
    public function hookDisplayCustomerAccount($params)
    {
        if ($this->getGlobalMode() === 'off') {
            return '';
        }
        $context = Context::getContext();
        if (!isset($context->customer) || !$context->customer->isLogged()) {
            return '';
        }

        $row = $this->getOrCreateCustomerRow((int) $context->customer->id);
        $this->context->smarty->assign([
            'tt_cotp_settings_url' => $context->link->getModuleLink($this->name, 'settings', [], true),
            'tt_cotp_active' => (bool) $row['otp_enabled'] || $this->getGlobalMode() === 'force_all',
            'tt_cotp_mode' => $this->getGlobalMode(),
        ]);

        return $this->display(__FILE__, 'views/templates/hook/my_account.tpl');
    }

    /**
     * Immediately clear any previous OTP signature upon fresh customer login
     */
    public function hookActionAuthentication($params)
    {
        $this->clearCustomerOtpCookie(Context::getContext());
    }

    public function hookActionCustomerLogoutAfter($params)
    {
        $this->clearCustomerOtpCookie(Context::getContext());
    }

    /**
     * Intercept Front Office requests for logged-in customers who require OTP verification
     */
    public function hookActionFrontControllerInitBefore($params)
    {
        if (PHP_SAPI === 'cli' || defined('_PS_ADMIN_DIR_')) {
            return;
        }

        $mode = $this->getGlobalMode();
        if ($mode === 'off') {
            return;
        }

        $context = Context::getContext();
        if (!isset($context->customer) || !$context->customer || !$context->customer->isLogged()) {
            return;
        }

        // Allow logout cleanly
        if (Tools::getIsset('mylogout') || Tools::getIsset('logout')) {
            $this->clearCustomerOtpCookie($context);
            return;
        }

        // Do not redirect away from our own verify controller or AJAX requests
        $fc = (string) Tools::getValue('fc');
        $mod = (string) Tools::getValue('module');
        $ctrl = strtolower((string) Tools::getValue('controller'));
        if ($fc === 'module' && $mod === $this->name && $ctrl === 'verify') {
            return;
        }
        if (Tools::getValue('ajax') || (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower((string) $_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')) {
            return;
        }

        $customerId = (int) $context->customer->id;
        $row = $this->getOrCreateCustomerRow($customerId);

        if (!$this->doesCustomerRequireOtp($mode, $row)) {
            return;
        }

        if ($this->isCustomerOtpVerified($context, $customerId)) {
            return;
        }

        $back = (string) ($_SERVER['REQUEST_URI'] ?? '');
        $verifyUrl = $context->link->getModuleLink($this->name, 'verify', ['back' => $back], true);
        Tools::redirect($verifyUrl);
    }

    public function doesCustomerRequireOtp($mode, array $row)
    {
        if ($mode === 'force_all') {
            return true;
        }
        if ($mode === 'optional' && !empty($row['otp_enabled'])) {
            return true;
        }
        return false;
    }

    public function isCustomerOtpVerified($context, $customerId)
    {
        if (!isset($context->cookie)) {
            return false;
        }
        $stored = isset($context->cookie->tt_cotp_sig) ? (string) $context->cookie->tt_cotp_sig : '';
        if ($stored === '') {
            return false;
        }
        $expected = $this->computeCookieSig($customerId, (string) ($context->cookie->passwd ?? ''));
        return hash_equals($expected, $stored);
    }

    public function markCustomerOtpVerified($context, $customerId)
    {
        if (!isset($context->cookie)) {
            return;
        }
        $context->cookie->tt_cotp_sig = $this->computeCookieSig($customerId, (string) ($context->cookie->passwd ?? ''));
        $context->cookie->write();
    }

    public function clearCustomerOtpCookie($context)
    {
        if (!isset($context->cookie)) {
            return;
        }
        if (isset($context->cookie->tt_cotp_sig)) {
            unset($context->cookie->tt_cotp_sig);
            $context->cookie->write();
        }
    }

    private function computeCookieSig($customerId, $cookiePasswd)
    {
        $key = defined('_COOKIE_KEY_') ? _COOKIE_KEY_ : 'tt_cotp_fallback';
        return hash_hmac('sha256', 'cotp|' . (int) $customerId . '|' . substr((string) $cookiePasswd, 0, 16), $key);
    }

    public function buildCsrf($customerId, $hourOffset = 0)
    {
        $key = defined('_COOKIE_KEY_') ? _COOKIE_KEY_ : 'tt_cotp_fallback';
        $bucket = gmdate('YmdH', time() + ($hourOffset * 3600));
        return hash_hmac('sha256', 'cotp_csrf|' . (int) $customerId . '|' . $bucket, $key);
    }

    public function verifyCsrf($submitted, $customerId)
    {
        if ($submitted === '') {
            return false;
        }
        return hash_equals($this->buildCsrf($customerId, 0), $submitted)
            || hash_equals($this->buildCsrf($customerId, -1), $submitted);
    }

    public function getOrCreateCustomerRow($customerId)
    {
        $row = Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'tt_customer_otp` WHERE `id_customer` = ' . (int) $customerId);
        if ($row) {
            return $row;
        }
        $now = date('Y-m-d H:i:s');
        $defaultMeth = (string) Configuration::get(self::CFG_DEFAULT_METH) === 'totp' ? 'totp' : 'email';
        Db::getInstance()->insert('tt_customer_otp', [
            'id_customer' => (int) $customerId,
            'totp_secret' => pSQL(TtCustomerTotpHelper::generateSecret(32)),
            'otp_enabled' => 0,
            'otp_method' => pSQL($defaultMeth),
            'failed_attempts' => 0,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        return Db::getInstance()->getRow('SELECT * FROM `' . _DB_PREFIX_ . 'tt_customer_otp` WHERE `id_customer` = ' . (int) $customerId);
    }

    public function sendCustomerEmailOtp($customer)
    {
        $customerId = (int) $customer->id;
        $code = TtCustomerTotpHelper::generateEmailOtp();
        $timeoutSecs = $this->getOtpTimeoutSeconds();
        Db::getInstance()->update('tt_customer_otp', [
            'email_otp_hash' => pSQL(password_hash($code, PASSWORD_DEFAULT)),
            'email_otp_exp' => (int) (time() + $timeoutSecs),
            'updated_at' => date('Y-m-d H:i:s'),
        ], 'id_customer = ' . $customerId);

        $context = Context::getContext();
        $idLang = (int) ($customer->id_lang ?: $context->language->id ?: Configuration::get('PS_LANG_DEFAULT'));
        $iso = Language::getIsoById($idLang);
        $mailDir = __DIR__ . '/mails/';
        if (!$iso || !is_file($mailDir . $iso . '/customer_otp.html')) {
            $trId = (int) Language::getIdByIso('tr');
            $enId = (int) Language::getIdByIso('en');
            $idLang = $trId ?: ($enId ?: $idLang);
        }

        $shopName = (string) Configuration::get('PS_SHOP_NAME') ?: 'PrestaShop';
        $sent = (bool) Mail::Send(
            $idLang,
            'customer_otp',
            'Giriş Doğrulama Kodunuz: ' . $code,
            [
                '{firstname}' => (string) $customer->firstname,
                '{otp_code}' => $code,
                '{shop_name}' => $shopName,
                '{timeout_label}' => $this->formatTimeoutLabel($timeoutSecs),
            ],
            (string) $customer->email,
            trim((string) $customer->firstname . ' ' . (string) $customer->lastname),
            null,
            null,
            null,
            null,
            $mailDir,
            false,
            isset($context->shop->id) ? (int) $context->shop->id : null
        );

        $this->logEvent($customerId, (string) $customer->email, $sent ? 'email_otp_sent' : 'email_otp_fail', $sent ? 'Email OTP sent' : 'Mail::Send returned false');
        return $sent;
    }

    public function verifyCustomerCode($customer, array $row, $submitted, &$eventType = 'otp_success')
    {
        $submitted = trim((string) $submitted);
        if ($submitted === '') {
            return false;
        }

        // 1. Check TOTP (if customer uses TOTP)
        if ($row['otp_method'] === 'totp' && !empty($row['otp_enabled']) && TtCustomerTotpHelper::verifyCode((string) $row['totp_secret'], $submitted, 1)) {
            $eventType = 'totp_success';
            return true;
        }

        // 2. Check Email OTP
        if (!empty($row['email_otp_hash']) && !empty($row['email_otp_exp']) && time() <= (int) $row['email_otp_exp']) {
            if (password_verify($submitted, (string) $row['email_otp_hash'])) {
                $eventType = 'email_otp_success';
                return true;
            }
        }

        // 3. Check Recovery Code
        if (!empty($row['recovery_codes_json'])) {
            $hashes = json_decode((string) $row['recovery_codes_json'], true);
            if (is_array($hashes)) {
                $norm = strtoupper($submitted);
                foreach ($hashes as $idx => $h) {
                    if (is_string($h) && password_verify($norm, $h)) {
                        unset($hashes[$idx]);
                        Db::getInstance()->update('tt_customer_otp', [
                            'recovery_codes_json' => pSQL(json_encode(array_values($hashes))),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ], 'id_customer = ' . (int) $customer->id);
                        $eventType = 'recovery_used';
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function logEvent($customerId, $email, $eventType, $details = '')
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? substr((string) $_SERVER['REMOTE_ADDR'], 0, 60) : '0.0.0.0';
        Db::getInstance()->insert('tt_customer_otp_logs', [
            'id_customer' => (int) $customerId,
            'email' => pSQL((string) $email),
            'event_type' => pSQL((string) $eventType),
            'ip_address' => pSQL($ip),
            'details' => pSQL(substr((string) $details, 0, 250)),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Admin Back Office Configuration Page
     */
    public function getContent()
    {
        $output = '';

        if (Tools::isSubmit('submitTtCotpSettings')) {
            $mode = (string) Tools::getValue(self::CFG_MODE);
            if (!in_array($mode, ['off', 'optional', 'force_all'], true)) {
                $mode = 'optional';
            }
            $defMeth = Tools::getValue(self::CFG_DEFAULT_METH) === 'totp' ? 'totp' : 'email';
            $maxAtt = max(3, min(15, (int) Tools::getValue(self::CFG_MAX_ATTEMPTS, 5)));
            $otpTimeout = max(30, min(3600, (int) Tools::getValue(self::CFG_OTP_TIMEOUT, 300)));

            Configuration::updateValue(self::CFG_MODE, $mode);
            Configuration::updateValue(self::CFG_DEFAULT_METH, $defMeth);
            Configuration::updateValue(self::CFG_MAX_ATTEMPTS, $maxAtt);
            Configuration::updateValue(self::CFG_OTP_TIMEOUT, $otpTimeout);

            $output .= $this->displayConfirmation($this->l('Müşteri OTP (2FA) ayarları başarıyla kaydedildi.'));
        }

        // Admin action: Reset a specific customer's OTP (in case customer lost phone)
        if (Tools::isSubmit('submitTtCotpResetCustomer')) {
            $cid = (int) Tools::getValue('reset_id_customer');
            if ($cid > 0) {
                Db::getInstance()->update('tt_customer_otp', [
                    'otp_enabled' => 0,
                    'otp_method' => 'email',
                    'totp_secret' => pSQL(TtCustomerTotpHelper::generateSecret(32)),
                    'recovery_codes_json' => null,
                    'failed_attempts' => 0,
                    'locked_until' => null,
                    'updated_at' => date('Y-m-d H:i:s'),
                ], 'id_customer = ' . $cid);
                $this->logEvent($cid, '', 'admin_reset', 'Admin reset customer OTP');
                $output .= $this->displayConfirmation($this->l('Müşteri OTP ayarları sıfırlandı.'));
            }
        }

        $activeCustomers = Db::getInstance()->executeS(
            'SELECT o.*, c.firstname, c.lastname, c.email
             FROM `' . _DB_PREFIX_ . 'tt_customer_otp` o
             INNER JOIN `' . _DB_PREFIX_ . 'customer` c ON c.id_customer = o.id_customer
             WHERE o.otp_enabled = 1
             ORDER BY o.updated_at DESC LIMIT 50'
        ) ?: [];

        $logs = Db::getInstance()->executeS(
            'SELECT * FROM `' . _DB_PREFIX_ . 'tt_customer_otp_logs` ORDER BY `id_log` DESC LIMIT 25'
        ) ?: [];

        $this->context->smarty->assign([
            'tt_cotp_version' => $this->version,
            'tt_cotp_mode' => $this->getGlobalMode(),
            'tt_cotp_default_meth' => (string) Configuration::get(self::CFG_DEFAULT_METH) ?: 'email',
            'tt_cotp_max_attempts' => (int) Configuration::get(self::CFG_MAX_ATTEMPTS) ?: 5,
            'tt_cotp_timeout' => $this->getOtpTimeoutSeconds(),
            'tt_cotp_customers' => $activeCustomers,
            'tt_cotp_logs' => $logs,
            'tt_cotp_action' => AdminController::$currentIndex . '&configure=' . $this->name . '&token=' . Tools::getAdminTokenLite('AdminModules'),
        ]);

        return $output . $this->display(__FILE__, 'views/templates/admin/configure.tpl');
    }
}