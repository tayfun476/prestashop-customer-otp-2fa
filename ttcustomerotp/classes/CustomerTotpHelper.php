<?php
/**
 * TT Customer OTP (2FA) Guard — RFC 6238 TOTP & Email OTP Helper
 *
 * @author    Tayfun Taşkın <iletisim@tayfuntaskin.com.tr>
 * @copyright 2026 Tayfun Taşkın (https://tayfuntaskin.com.tr)
 * @license   Free Open-Source (Mandatory Attribution: Tayfun Taşkın signature must remain intact)
 */

if (!defined('_PS_VERSION_')) {
    exit;
}

class TtCustomerTotpHelper
{
    private const BASE32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    public static function generateSecret($length = 32)
    {
        $alphabet = self::BASE32;
        $max = strlen($alphabet) - 1;
        $secret = '';
        for ($i = 0; $i < $length; $i++) {
            $secret .= $alphabet[random_int(0, $max)];
        }
        return $secret;
    }

    public static function base32Decode($secret)
    {
        $secret = strtoupper(preg_replace('/[^A-Z2-7]/', '', (string) $secret));
        if ($secret === '') {
            return '';
        }
        $buffer = 0;
        $bitsLeft = 0;
        $out = '';
        $len = strlen($secret);
        for ($i = 0; $i < $len; $i++) {
            $val = strpos(self::BASE32, $secret[$i]);
            if ($val === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $val;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $out .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }
        return $out;
    }

    public static function getCode($secret, $timeSlice = null, $period = 30, $digits = 6)
    {
        if ($timeSlice === null) {
            $timeSlice = (int) floor(time() / $period);
        }
        $key = self::base32Decode($secret);
        if ($key === '') {
            return '';
        }
        $time = pack('N*', 0) . pack('N*', $timeSlice);
        $hash = hash_hmac('sha1', $time, $key, true);
        $offset = ord(substr($hash, -1)) & 0x0F;
        $binary = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        );
        return str_pad((string) ($binary % (int) pow(10, $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function verifyCode($secret, $code, $discrepancy = 1, $period = 30)
    {
        $code = preg_replace('/\s+/', '', (string) $code);
        if (!preg_match('/^\d{6}$/', $code)) {
            return false;
        }
        $slice = (int) floor(time() / $period);
        for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
            $calc = self::getCode($secret, $slice + $i, $period);
            if ($calc !== '' && hash_equals($calc, $code)) {
                return true;
            }
        }
        return false;
    }

    public static function buildOtpAuthUri($issuer, $email, $secret)
    {
        $label = rawurlencode($issuer . ':' . $email);
        return sprintf(
            'otpauth://totp/%s?secret=%s&issuer=%s&algorithm=SHA1&digits=6&period=30',
            $label,
            rawurlencode($secret),
            rawurlencode($issuer)
        );
    }

    public static function generateRecoveryCodes($count = 8)
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $hex = strtoupper(bin2hex(random_bytes(4)));
            $codes[] = substr($hex, 0, 4) . '-' . substr($hex, 4, 4);
        }
        return $codes;
    }

    public static function generateEmailOtp()
    {
        return str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
    }
}