<a class="col-lg-4 col-md-6 col-sm-6 col-xs-12" id="tt-customer-otp-link" href="{$tt_cotp_settings_url|escape:'html':'UTF-8'}">
  <span class="link-item">
    <i class="material-icons">verified_user</i>
    2FA Güvenlik (OTP)
    {if $tt_cotp_active}
      <small style="display:block;font-size:11px;color:#2e7d32;margin-top:2px">Aktif</small>
    {else}
      <small style="display:block;font-size:11px;color:#888;margin-top:2px">Pasif</small>
    {/if}
  </span>
</a>