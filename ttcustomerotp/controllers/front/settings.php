<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class TtCustomerOtpSettingsModuleFrontController extends ModuleFrontController
{
    public $auth = true;
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        /** @var TtCustomerOtp $mod */
        $mod = $this->module;
        $mode = $mod->getGlobalMode();
        if ($mode === 'off') {
            Tools::redirect($this->context->link->getPageLink('my-account', true));
        }

        $customer = $this->context->customer;
        $cid = (int) $customer->id;
        $row = $mod->getOrCreateCustomerRow($cid);
        $csrf = $mod->buildCsrf($cid);

        $successMsg = '';
        $errorMsg = '';
        $newRecoveryCodes = [];

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$mod->verifyCsrf((string) Tools::getValue('tt_cotp_csrf'), $cid)) {
                $errorMsg = $this->trans('Güvenlik doğrulaması geçersiz. Sayfayı yenileyip tekrar deneyin.', [], 'Modules.Ttcustomerotp.Shop');
            } else {
                $act = (string) Tools::getValue('tt_cotp_action');

                if ($act === 'enable_email') {
                    Db::getInstance()->update('tt_customer_otp', [
                        'otp_enabled' => 1,
                        'otp_method' => 'email',
                        'updated_at' => date('Y-m-d H:i:s'),
                    ], 'id_customer = ' . $cid);
                    $mod->markCustomerOtpVerified($this->context, $cid);
                    $mod->logEvent($cid, (string) $customer->email, 'customer_enable_email', 'Customer enabled Email OTP');
                    $successMsg = 'E-posta ile İki Aşamalı Doğrulama (OTP) hesabınız için etkinleştirildi.';
                    $row = $mod->getOrCreateCustomerRow($cid);
                } elseif ($act === 'enable_totp') {
                    $code = trim((string) Tools::getValue('tt_setup_code'));
                    if (TtCustomerTotpHelper::verifyCode((string) $row['totp_secret'], $code, 1)) {
                        $newRecoveryCodes = TtCustomerTotpHelper::generateRecoveryCodes(8);
                        $hashes = array_map(function ($c) { return password_hash($c, PASSWORD_DEFAULT); }, $newRecoveryCodes);
                        Db::getInstance()->update('tt_customer_otp', [
                            'otp_enabled' => 1,
                            'otp_method' => 'totp',
                            'recovery_codes_json' => pSQL(json_encode($hashes)),
                            'updated_at' => date('Y-m-d H:i:s'),
                        ], 'id_customer = ' . $cid);
                        $mod->markCustomerOtpVerified($this->context, $cid);
                        $mod->logEvent($cid, (string) $customer->email, 'customer_enable_totp', 'Customer enabled Authenticator TOTP');
                        $successMsg = 'Authenticator (TOTP) 2FA koruması başarıyla etkinleştirildi! Aşağıdaki tek kullanımlık kurtarma kodlarını güvenli bir yere kaydedin.';
                        $row = $mod->getOrCreateCustomerRow($cid);
                    } else {
                        $errorMsg = 'Girilen 6 haneli Authenticator kodu eşleşmedi. Lütfen kontrol edip tekrar deneyin.';
                    }
                } elseif ($act === 'disable_otp') {
                    if ($mode === 'force_all') {
                        $errorMsg = 'Mağaza yöneticisi tüm hesaplar için 2FA OTP korumasını zorunlu kıldığı için kapatılamaz; ancak E-posta ve Authenticator arasında geçiş yapabilirsiniz.';
                    } else {
                        Db::getInstance()->update('tt_customer_otp', [
                            'otp_enabled' => 0,
                            'totp_secret' => pSQL(TtCustomerTotpHelper::generateSecret(32)),
                            'recovery_codes_json' => null,
                            'updated_at' => date('Y-m-d H:i:s'),
                        ], 'id_customer = ' . $cid);
                        $mod->logEvent($cid, (string) $customer->email, 'customer_disable_otp', 'Customer disabled OTP');
                        $successMsg = 'İki Aşamalı Doğrulama (OTP) hesabınız için devre dışı bırakıldı.';
                        $row = $mod->getOrCreateCustomerRow($cid);
                    }
                }
            }
        }

        $shopName = (string) Configuration::get('PS_SHOP_NAME') ?: 'PrestaShop';
        $otpAuthUri = TtCustomerTotpHelper::buildOtpAuthUri($shopName, (string) $customer->email, (string) $row['totp_secret']);

        $this->context->smarty->assign([
            'tt_mode' => $mode,
            'tt_enabled' => (int) $row['otp_enabled'],
            'tt_method' => (string) $row['otp_method'],
            'tt_secret' => (string) $row['totp_secret'],
            'tt_otpauth_uri' => $otpAuthUri,
            'tt_csrf' => $csrf,
            'tt_success' => $successMsg,
            'tt_error' => $errorMsg,
            'tt_recovery_codes' => $newRecoveryCodes,
            'tt_settings_url' => $this->context->link->getModuleLink($this->module->name, 'settings', [], true),
            'tt_my_account_url' => $this->context->link->getPageLink('my-account', true),
        ]);

        $this->setTemplate('module:ttcustomerotp/views/templates/front/settings.tpl');
    }
}