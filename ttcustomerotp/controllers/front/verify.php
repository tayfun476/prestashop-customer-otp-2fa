<?php
if (!defined('_PS_VERSION_')) {
    exit;
}

class TtCustomerOtpVerifyModuleFrontController extends ModuleFrontController
{
    public $auth = true;
    public $ssl = true;

    public function initContent()
    {
        parent::initContent();

        /** @var TtCustomerOtp $mod */
        $mod = $this->module;
        $customer = $this->context->customer;
        $cid = (int) $customer->id;
        $mode = $mod->getGlobalMode();
        $row = $mod->getOrCreateCustomerRow($cid);

        $back = trim((string) Tools::getValue('back'));
        if ($back === '' || $back[0] !== '/' || strpos($back, '//') === 0 || strpos($back, 'ttcustomerotp') !== false) {
            $back = $this->context->link->getPageLink('my-account', true);
        }

        if ($mode === 'off' || !$mod->doesCustomerRequireOtp($mode, $row) || $mod->isCustomerOtpVerified($this->context, $cid)) {
            Tools::redirect($back);
        }

        $csrf = $mod->buildCsrf($cid);
        $errorMsg = '';
        $infoMsg = '';
        $effectiveMethod = (!empty($row['otp_enabled']) && $row['otp_method'] === 'totp') ? 'totp' : 'email';

        // Auto-send Email OTP on first GET if email method is active and no valid code exists
        if (
            $effectiveMethod === 'email'
            && $_SERVER['REQUEST_METHOD'] !== 'POST'
            && (empty($row['email_otp_hash']) || (int) $row['email_otp_exp'] < time())
        ) {
            if ($mod->sendCustomerEmailOtp($customer)) {
                $row = $mod->getOrCreateCustomerRow($cid);
                $infoMsg = '6 haneli doğrulama kodu ' . $customer->email . ' adresinize gönderildi.';
            } else {
                $errorMsg = 'Doğrulama e-postası gönderilemedi. Lütfen tekrar deneyin veya mağaza desteğiyle iletişime geçin.';
            }
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!$mod->verifyCsrf((string) Tools::getValue('tt_cotp_csrf'), $cid)) {
                $errorMsg = 'Güvenlik oturumu geçersiz. Sayfayı yenileyip tekrar deneyin.';
            } else {
                $act = (string) Tools::getValue('tt_cotp_action');

                if ($act === 'resend_email') {
                    if ($mod->sendCustomerEmailOtp($customer)) {
                        $row = $mod->getOrCreateCustomerRow($cid);
                        $infoMsg = 'Yeni 6 haneli doğrulama kodu e-posta adresinize gönderildi (' . $mod->formatTimeoutLabel($mod->getOtpTimeoutSeconds()) . ' geçerlidir).';
                    } else {
                        $errorMsg = 'E-posta gönderilemedi. Lütfen biraz sonra tekrar deneyin.';
                    }
                } elseif ($act === 'verify_code') {
                    if (!empty($row['locked_until']) && strtotime((string) $row['locked_until']) > time()) {
                        $errorMsg = 'Çok fazla hatalı deneme yapıldı. Lütfen 15 dakika sonra tekrar deneyin.';
                    } else {
                        $submitted = trim((string) Tools::getValue('tt_cotp_code'));
                        $evType = 'otp_success';
                        if ($mod->verifyCustomerCode($customer, $row, $submitted, $evType)) {
                            $mod->markCustomerOtpVerified($this->context, $cid);
                            Db::getInstance()->update('tt_customer_otp', [
                                'failed_attempts' => 0,
                                'locked_until' => null,
                                'email_otp_hash' => null,
                                'email_otp_exp' => null,
                                'last_verified_at' => date('Y-m-d H:i:s'),
                                'updated_at' => date('Y-m-d H:i:s'),
                            ], 'id_customer = ' . $cid);
                            $mod->logEvent($cid, (string) $customer->email, $evType, 'Customer OTP verified');
                            Tools::redirect($back);
                        } else {
                            $maxAtt = max(3, (int) Configuration::get(TtCustomerOtp::CFG_MAX_ATTEMPTS) ?: 5);
                            $att = (int) $row['failed_attempts'] + 1;
                            $locked = $att >= $maxAtt ? date('Y-m-d H:i:s', time() + 900) : null;
                            Db::getInstance()->update('tt_customer_otp', [
                                'failed_attempts' => $att,
                                'locked_until' => $locked,
                                'updated_at' => date('Y-m-d H:i:s'),
                            ], 'id_customer = ' . $cid);
                            $mod->logEvent($cid, (string) $customer->email, 'otp_fail', 'Failed attempt #' . $att);
                            if (!empty($row['email_otp_hash']) && !empty($row['email_otp_exp']) && time() > (int) $row['email_otp_exp']) {
                                $errorMsg = 'Doğrulama kodunun süresi doldu. Lütfen yeni kod gönderin.';
                            } else {
                                $errorMsg = 'Doğrulama kodu geçersiz veya süresi dolmuş.';
                            }
                        }
                    }
                }
            }
        }

        $remainingSeconds = (!empty($row['email_otp_exp']) && (int) $row['email_otp_exp'] > time())
            ? ((int) $row['email_otp_exp'] - time())
            : 0;

        $this->context->smarty->assign([
            'tt_method' => $effectiveMethod,
            'tt_email' => (string) $customer->email,
            'tt_csrf' => $csrf,
            'tt_back' => $back,
            'tt_error' => $errorMsg,
            'tt_info' => $infoMsg,
            'tt_remaining_seconds' => $remainingSeconds,
            'tt_timeout_label' => $mod->formatTimeoutLabel($mod->getOtpTimeoutSeconds()),
            'tt_verify_url' => $this->context->link->getModuleLink($this->module->name, 'verify', [], true),
            'tt_logout_url' => $this->context->link->getPageLink('index', true, null, 'mylogout'),
        ]);

        $this->setTemplate('module:ttcustomerotp/views/templates/front/verify.tpl');
    }
}