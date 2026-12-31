{extends file='page.tpl'}

{block name='page_title'}
  İki Aşamalı Doğrulama (OTP)
{/block}

{block name='page_content'}
  <div style="max-width:460px;margin:20px auto;padding:28px;border:1px solid #e5e7eb;border-radius:14px;background:#fff;box-shadow:0 12px 32px rgba(0,0,0,0.06)">
    <h3 style="margin-top:0;text-align:center">Güvenli Giriş Doğrulaması</h3>
    <p style="text-align:center;font-size:14px;color:#555;margin-bottom:20px">
      {if $tt_method == 'totp'}
        <strong>{$tt_email|escape:'html':'UTF-8'}</strong> hesabınız için Authenticator uygulamanızdaki 6 haneli kodu veya kurtarma kodunuzu girin.
      {else}
        <strong>{$tt_email|escape:'html':'UTF-8'}</strong> adresinize gönderilen 6 haneli tek kullanımlık doğrulama kodunu girin.
      {/if}
    </p>

    {if $tt_error}
      <div class="alert alert-danger">{$tt_error|escape:'html':'UTF-8'}</div>
    {/if}
    {if $tt_info}
      <div class="alert alert-success">{$tt_info|escape:'html':'UTF-8'}</div>
    {/if}
    {if $tt_remaining_seconds > 0}
      <div id="tt-cotp-timer" data-rem="{$tt_remaining_seconds|intval}" style="margin-bottom:16px;padding:10px 14px;border-radius:10px;background:#f8fafc;border:1px solid #cbd5e1;text-align:center;font-size:13px;color:#334155">
        Kodun kalan geçerlilik süresi: <strong id="tt-cotp-clock" style="font-size:15px">--:--</strong>
      </div>
    {/if}

    <form method="post" action="{$tt_verify_url|escape:'html':'UTF-8'}" autocomplete="off">
      <input type="hidden" name="tt_cotp_csrf" value="{$tt_csrf|escape:'html':'UTF-8'}">
      <input type="hidden" name="tt_cotp_action" value="verify_code">
      <input type="hidden" name="back" value="{$tt_back|escape:'html':'UTF-8'}">

      <div class="form-group">
        <label for="tt_cotp_code" style="font-weight:600">6 Haneli Doğrulama Kodu</label>
        <input id="tt_cotp_code" type="text" name="tt_cotp_code" class="form-control" inputmode="numeric" maxlength="16" placeholder="000000" autofocus required style="text-align:center;font-size:22px;letter-spacing:6px;font-weight:700;padding:12px">
      </div>

      <button type="submit" class="btn btn-primary btn-block" style="width:100%;padding:12px;font-weight:700">Doğrula ve Devam Et →</button>
    </form>

    <form method="post" action="{$tt_verify_url|escape:'html':'UTF-8'}" style="margin-top:10px">
      <input type="hidden" name="tt_cotp_csrf" value="{$tt_csrf|escape:'html':'UTF-8'}">
      <input type="hidden" name="tt_cotp_action" value="resend_email">
      <input type="hidden" name="back" value="{$tt_back|escape:'html':'UTF-8'}">
      <button type="submit" class="btn btn-secondary btn-block" style="width:100%;font-size:13px">E-posta ile Yeni Kod Gönder</button>
    </form>

    <div style="margin-top:18px;padding-top:14px;border-top:1px solid #eee;display:flex;justify-content:space-between;font-size:12px;color:#888">
      <a href="{$tt_logout_url|escape:'html':'UTF-8'}">← Çıkış Yap</a>
      <span>Geliştirici: <a href="https://tayfuntaskin.com.tr" target="_blank" rel="noopener">Tayfun Taşkın</a></span>
    </div>
  </div>
  {literal}
  <script>
  (function(){
    var box=document.getElementById('tt-cotp-timer'),clk=document.getElementById('tt-cotp-clock');
    if(!box||!clk)return;
    var s=parseInt(box.getAttribute('data-rem')||'0',10);
    var fmt=function(n){var m=Math.floor(n/60),r=n%60;return (m<10?'0':'')+m+':'+(r<10?'0':'')+r;};
    clk.textContent=fmt(s);
    var iv=setInterval(function(){
      s--;
      if(s<=0){
        clearInterval(iv);
        box.style.background='#fef2f2';
        box.style.borderColor='#fca5a5';
        box.style.color='#991b1b';
        box.innerHTML='Doğrulama kodunun süresi doldu. Lütfen <strong>E-posta ile Yeni Kod Gönder</strong> butonuna tıklayın.';
        return;
      }
      clk.textContent=fmt(s);
      if(s<=30){box.style.background='#fff7ed';box.style.borderColor='#fdba74';box.style.color='#9a3412';}
    },1000);
  })();
  </script>
  {/literal}
{/block}