<p align="right"><strong>Dil / Language:</strong> <a href="README.md">🇬🇧 English</a> · <strong>🇹🇷 Türkçe</strong></p>

# TT Customer OTP (2FA) Guard v1.0.0 — PrestaShop 1.7 / 8.x / 9.x Müşteri OTP Doğrulama Modülü

![PrestaShop Müşteri OTP (2FA) Doğrulama Modülü Kapak](docs/images/cover-customer-otp.jpg)

PrestaShop **1.7, 8.x ve 9.x** mağazalarında müşteri hesaplarını **2FA OTP (E-posta ile 6 Haneli Kod ve Google Authenticator / Authy TOTP)** ile koruyan, sıfır dış bağımlılıklı, üretimde test edilmiş açık kaynaklı PrestaShop modülü.

- **Geliştirici:** [Tayfun Taşkın](https://tayfuntaskin.com.tr)
- **Resmi Proje & İndirme Sayfası:** [tayfuntaskin.com.tr/yazilim/prestashop-musteri-otp-2fa-dogrulama](https://tayfuntaskin.com.tr/yazilim/prestashop-musteri-otp-2fa-dogrulama)
- **Resimli Kurulum & Kullanım Rehberi:** [tayfuntaskin.com.tr/blog/prestashop-musteri-otp-2fa-dogrulama-modulu-ucretsiz-indir](https://tayfuntaskin.com.tr/blog/prestashop-musteri-otp-2fa-dogrulama-modulu-ucretsiz-indir)
- **Uyumluluk:** PrestaShop `1.7.0.0` – `9.x`, PHP `7.2` – `8.4`
- **Lisans:** Ücretsiz Açık Kaynak (**Tayfun Taşkın imzası silinmemek şartı ile**)

---

## Temel Özellikler

- **Yönetim Panelinden 3 Esnek Politika Modu:**
  1. **Pasif (Herkese Kapalı):** Müşteri OTP doğrulamasını tek tıkla kapatır.
  2. **İsteğe Bağlı (`optional`):** Müşteriler *Hesabım → 2FA Güvenlik (OTP)* sayfasından kendi hesapları için diledikleri zaman açıp kapatabilir.
  3. **Herkese Zorunlu Aktif (`force_all`):** Tüm müşteri girişlerinde OTP zorunlu olur (Authenticator kurmayanlara otomatik 6 haneli E-posta OTP gönderilir).
- **Çift Doğrulama Yöntemi:** **E-posta OTP** (PrestaShop yerleşik `Mail::Send()` ile HTML/TXT Türkçe & İngilizce şablon) ve **RFC 6238 TOTP** (Google Authenticator, Authy, 1Password + 8 adet tek kullanımlık kurtarma kodu).
- **Admin Müşteri Sıfırlama & Denetim Logları:** Telefonunu kaybeden müşterinin 2FA ayarını panelden tek tıkla **"OTP Sıfırla"** ile temizleyebilir ve son 25 giriş olayını izleyebilirsiniz.
- **Symfony & Tema Tam Uyum:** Native `session_start()` kullanmaz (PrestaShop şifreli çerezine HMAC-SHA256 imzalı kayıt), mağaza temanızın `page.tpl` yapısıyla birebir uyumlu görünür.

---

## Resimli Kurulum Rehberi (Yönetici)

1. [Releases](https://github.com/tayfun476/prestashop-customer-otp-2fa/releases/latest) sayfasından **`ttcustomerotp.zip`** dosyasını indirin.
2. PrestaShop Yönetim Paneli → **Modüller → Modül Yöneticisi → Modül Yükle** ekranından ZIP dosyasını yükleyip kurun.
3. **Yapılandır** ekranında **Müşteri OTP (2FA) Politikası** alanından `Pasif`, `İsteğe Bağlı` veya `Herkese Zorunlu Aktif` modunu seçip kaydedin:

![PrestaShop Yönetim Paneli — TT Customer OTP Kurulum ve Yapılandırma](docs/images/ui-admin-install-config.jpg)

---

## Resimli Müşteri Kullanım Rehberi (Ön Yüz)

### Adım 1 — Müşteri "Hesabım → 2FA Güvenlik (OTP)" Ayarları
Müşteriler kendi hesaplarına giriş yaptıktan sonra **Hesabım** sayfasındaki **2FA Güvenlik (OTP)** kutusundan tek tıkla **E-posta OTP**'yi açabilir veya QR kodu okutarak **Google Authenticator / Authy** eşleştirmesi yapıp 8 adet kurtarma kodu alabilir:

![Müşteri Hesabım — 2FA Güvenlik (OTP) Ayarları Ekranı](docs/images/ui-customer-settings.jpg)

### Adım 2 — Müşteri Girişinde OTP Doğrulama Ekranı
OTP aktif olan müşteri giriş yaptığında (veya yönetici *Herkese Zorunlu* modunu açtığında) temiz, tema uyumlu doğrulama ekranı açılır; müşteri e-postasına gelen 6 haneli kodu veya Authenticator kodunu girerek hesabına güvenle devam eder:

![Müşteri Girişinde İki Aşamalı OTP Doğrulama Ekranı](docs/images/ui-customer-verify.jpg)

---

## Lisans & Kullanım Şartı

Bu modül tüm PrestaShop mağazalarında **tamamen ücretsiz** kullanılabilir. **Tek zorunlu şart:** Modül arayüzünde, müşteri sayfalarında ve kaynak kodlarda yer alan **`Geliştirici: Tayfun Taşkın (tayfuntaskin.com.tr)`** imzasının silinmemesi ve değiştirilmemesidir. Detaylar için [LICENSE](LICENSE) dosyasına bakınız.