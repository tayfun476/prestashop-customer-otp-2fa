{extends file='page.tpl'}

{block name='page_title'}
  İki Aşamalı Güvenlik (2FA OTP) Ayarları
{/block}

{block name='page_content'}
  <div class="card card-block" style="padding:24px;border-radius:10px">
    {if $tt_success}
      <div class="alert alert-success">{$tt_success|escape:'html':'UTF-8'}</div>
    {/if}
    {if $tt_error}
      <div class="alert alert-danger">{$tt_error|escape:'html':'UTF-8'}</div>
    {/if}

    {if !empty($tt_recovery_codes)}
      <div class="alert alert-warning">
        <strong>Tek Kullanımlık Kurtarma Kodlarınız (Güvenli bir yere kaydedin):</strong><br>
        <div style="margin-top:8px;font-family:monospace;font-size:14px">
          {foreach from=$tt_recovery_codes item=rc}
            <span style="display:inline-block;padding:4px 8px;margin:3px;background:#fff;border:1px solid #ddd;border-radius:4px">{$rc|escape:'html':'UTF-8'}</span>
          {/foreach}
        </div>
      </div>
    {/if}

    <div style="margin-bottom:20px;padding:14px 16px;background:#f8f9fa;border-radius:8px;border:1px solid #e5e7eb">
      <strong>Mevcut Durum:</strong>
      {if $tt_enabled || $tt_mode == 'force_all'}
        <span class="label label-success" style="background:#2e7d32;color:#fff;padding:3px 9px;border-radius:99px;font-size:12px">Aktif ({if $tt_enabled && $tt_method == 'totp'}Authenticator TOTP{else}E-posta OTP{/if})</span>
      {else}
        <span class="label label-default" style="background:#6c757d;color:#fff;padding:3px 9px;border-radius:99px;font-size:12px">Pasif</span>
      {/if}
      {if $tt_mode == 'force_all'}
        <p style="margin:8px 0 0;font-size:13px;color:#555">Mağaza güvenlik politikası gereği tüm hesaplarda 2FA doğrulaması aktiftir. Aşağıdan E-posta OTP veya Authenticator (TOTP) arasında seçim yapabilirsiniz.</p>
      {/if}
    </div>

    <div class="row">
      <div class="col-md-6" style="margin-bottom:20px">
        <div style="border:1px solid #e5e7eb;border-radius:10px;padding:18px;height:100%">
          <h4 style="margin-top:0">1. E-posta ile Doğrulama (OTP)</h4>
          <p style="font-size:13px;color:#555">Her girişte kayıtlı e-posta adresinize 5 dakika geçerli 6 haneli tek kullanımlık doğrulama kodu gönderilir.</p>
          <form method="post" action="{$tt_settings_url|escape:'html':'UTF-8'}">
            <input type="hidden" name="tt_cotp_csrf" value="{$tt_csrf|escape:'html':'UTF-8'}">
            <input type="hidden" name="tt_cotp_action" value="enable_email">
            <button type="submit" class="btn btn-primary">E-posta OTP'yi Aktif Et</button>
          </form>
        </div>
      </div>

      <div class="col-md-6" style="margin-bottom:20px">
        <div style="border:1px solid #e5e7eb;border-radius:10px;padding:18px;height:100%">
          <h4 style="margin-top:0">2. Authenticator Uygulaması (TOTP)</h4>
          <p style="font-size:13px;color:#555">Google Authenticator, Authy veya 1Password ile QR kodu tarayıp 6 haneli kodu girerek etkinleştirin:</p>
          <div style="margin:12px 0;text-align:center">
            <img src="https://api.qrserver.com/v1/create-qr-code/?size=150x150&data={$tt_otpauth_uri|urlencode}" alt="TOTP QR" width="150" height="150" style="border:1px solid #ddd;padding:6px;background:#fff;border-radius:8px">
          </div>
          <p style="font-size:12px;text-align:center">Manuel Anahtar: <code>{$tt_secret|escape:'html':'UTF-8'}</code></p>
          <form method="post" action="{$tt_settings_url|escape:'html':'UTF-8'}" style="display:flex;gap:8px;margin-top:10px">
            <input type="hidden" name="tt_cotp_csrf" value="{$tt_csrf|escape:'html':'UTF-8'}">
            <input type="hidden" name="tt_cotp_action" value="enable_totp">
            <input type="text" name="tt_setup_code" class="form-control" maxlength="6" placeholder="6 haneli kod" required style="text-align:center;letter-spacing:3px;font-weight:bold">
            <button type="submit" class="btn btn-primary">Doğrula</button>
          </form>
        </div>
      </div>
    </div>

    {if $tt_enabled && $tt_mode != 'force_all'}
      <div style="margin-top:10px;padding-top:16px;border-top:1px solid #eee">
        <form method="post" action="{$tt_settings_url|escape:'html':'UTF-8'}">
          <input type="hidden" name="tt_cotp_csrf" value="{$tt_csrf|escape:'html':'UTF-8'}">
          <input type="hidden" name="tt_cotp_action" value="disable_otp">
          <button type="submit" class="btn btn-danger">2FA OTP Korumasını Kapat</button>
        </form>
      </div>
    {/if}

    <div style="margin-top:20px;display:flex;justify-content:space-between;align-items:center;font-size:12px;color:#888">
      <a href="{$tt_my_account_url|escape:'html':'UTF-8'}">← Hesabıma Dön</a>
      <span>Geliştirici: <a href="https://tayfuntaskin.com.tr" target="_blank" rel="noopener">Tayfun Taşkın</a></span>
    </div>
  </div>
{/block}