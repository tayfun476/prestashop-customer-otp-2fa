<div class="panel">
  <div class="panel-heading">
    <i class="icon-shield"></i>
    TT Customer OTP (2FA) — Müşteri Giriş Güvenliği Ayarları
    <span class="badge" style="margin-left:8px">v{$tt_cotp_version|escape:'html':'UTF-8'}</span>
    <span class="pull-right" style="font-weight:normal;font-size:12px">
      Geliştirici: <a href="https://tayfuntaskin.com.tr" target="_blank" rel="noopener"><strong>Tayfun Taşkın</strong></a>
    </span>
  </div>

  <form method="post" action="{$tt_cotp_action|escape:'html':'UTF-8'}" class="form-horizontal">
    <div class="form-group">
      <label class="control-label col-lg-3">Müşteri OTP (2FA) Politikası</label>
      <div class="col-lg-6">
        <select name="TT_COTP_MODE" class="form-control">
          <option value="off" {if $tt_cotp_mode == 'off'}selected="selected"{/if}>Pasif (Herkese Kapalı)</option>
          <option value="optional" {if $tt_cotp_mode == 'optional'}selected="selected"{/if}>İsteğe Bağlı (Müşteri Hesabım Sayfasından Aktif Edebilir)</option>
          <option value="force_all" {if $tt_cotp_mode == 'force_all'}selected="selected"{/if}>Herkese Zorunlu Aktif (Tüm Müşteri Girişlerinde OTP İstenir)</option>
        </select>
        <p class="help-block">
          <strong>İsteğe Bağlı:</strong> Müşteriler <em>Hesabım → 2FA Güvenlik (OTP)</em> ekranından kendileri açıp kapatabilir.<br>
          <strong>Herkese Zorunlu Aktif:</strong> Tüm müşteriler girişte OTP doğrulamasından geçer (Authenticator kurmayanlara otomatik E-posta OTP gönderilir).
        </p>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">Varsayılan OTP Yöntemi</label>
      <div class="col-lg-5">
        <select name="TT_COTP_DEFAULT_METH" class="form-control">
          <option value="email" {if $tt_cotp_default_meth == 'email'}selected="selected"{/if}>E-posta ile 6 Haneli Kod (Önerilen)</option>
          <option value="totp" {if $tt_cotp_default_meth == 'totp'}selected="selected"{/if}>Authenticator Uygulaması (TOTP)</option>
        </select>
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">Maksimum Hatalı Deneme</label>
      <div class="col-lg-2">
        <input type="number" name="TT_COTP_MAX_ATTEMPTS" min="3" max="15" value="{$tt_cotp_max_attempts|intval}" class="form-control">
      </div>
    </div>

    <div class="form-group">
      <label class="control-label col-lg-3">OTP Kod Zaman Aşımı Süresi (Saniye)</label>
      <div class="col-lg-3">
        <input type="number" name="TT_COTP_TIMEOUT_SECONDS" min="30" max="3600" step="30" value="{$tt_cotp_timeout|intval}" class="form-control">
        <p class="help-block">E-posta OTP kodunun geçerlilik süresi (30 – 3600 sn). Örn: <code>120</code> = 2 dk, <code>300</code> = 5 dk (varsayılan), <code>600</code> = 10 dk. Müşteri doğrulama ekranında canlı geri sayım gösterilir.</p>
      </div>
    </div>

    <div class="panel-footer">
      <button type="submit" name="submitTtCotpSettings" class="btn btn-default pull-right">
        <i class="process-icon-save"></i> Ayarları Kaydet
      </button>
    </div>
  </form>
</div>

<div class="panel">
  <div class="panel-heading">
    <i class="icon-user"></i> 2FA OTP Aktif Müşteriler ({$tt_cotp_customers|count})
  </div>
  <div class="table-responsive">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>ID</th>
          <th>Müşteri</th>
          <th>E-posta</th>
          <th>Yöntem</th>
          <th>Son Doğrulama</th>
          <th class="text-right">İşlem</th>
        </tr>
      </thead>
      <tbody>
        {if empty($tt_cotp_customers)}
          <tr><td colspan="6" class="text-center text-muted">Henüz kendi hesabında OTP etkinleştiren müşteri yok.</td></tr>
        {else}
          {foreach from=$tt_cotp_customers item=cu}
            <tr>
              <td>#{$cu.id_customer|intval}</td>
              <td>{$cu.firstname|escape:'html':'UTF-8'} {$cu.lastname|escape:'html':'UTF-8'}</td>
              <td>{$cu.email|escape:'html':'UTF-8'}</td>
              <td><span class="label label-info">{$cu.otp_method|escape:'html':'UTF-8'}</span></td>
              <td>{$cu.last_verified_at|escape:'html':'UTF-8'}</td>
              <td class="text-right">
                <form method="post" action="{$tt_cotp_action|escape:'html':'UTF-8'}" style="display:inline">
                  <input type="hidden" name="reset_id_customer" value="{$cu.id_customer|intval}">
                  <button type="submit" name="submitTtCotpResetCustomer" class="btn btn-warning btn-xs">OTP Sıfırla</button>
                </form>
              </td>
            </tr>
          {/foreach}
        {/if}
      </tbody>
    </table>
  </div>
</div>

<div class="panel">
  <div class="panel-heading">
    <i class="icon-list"></i> Son Müşteri OTP Hareketleri (Son 25)
  </div>
  <div class="table-responsive">
    <table class="table table-striped">
      <thead>
        <tr>
          <th>Tarih</th>
          <th>Olay</th>
          <th>E-posta</th>
          <th>IP</th>
          <th>Detay</th>
        </tr>
      </thead>
      <tbody>
        {if empty($tt_cotp_logs)}
          <tr><td colspan="5" class="text-center text-muted">Henüz kayıt oluşmadı.</td></tr>
        {else}
          {foreach from=$tt_cotp_logs item=lg}
            <tr>
              <td>{$lg.created_at|escape:'html':'UTF-8'}</td>
              <td><span class="label {if $lg.event_type == 'otp_fail' || $lg.event_type == 'email_otp_fail'}label-danger{else}label-success{/if}">{$lg.event_type|escape:'html':'UTF-8'}</span></td>
              <td>{$lg.email|escape:'html':'UTF-8'}</td>
              <td><code>{$lg.ip_address|escape:'html':'UTF-8'}</code></td>
              <td>{$lg.details|escape:'html':'UTF-8'}</td>
            </tr>
          {/foreach}
        {/if}
      </tbody>
    </table>
  </div>
</div>

<div class="text-right text-muted" style="font-size:12px;margin:8px 0 18px">
  TT Customer OTP (2FA) v{$tt_cotp_version|escape:'html':'UTF-8'} · Geliştirici: <a href="https://tayfuntaskin.com.tr" target="_blank" rel="noopener"><strong>Tayfun Taşkın</strong></a> · Ücretsiz açık kaynak kullanım (Tayfun Taşkın imzası silinmemek şartı ile).
</div>