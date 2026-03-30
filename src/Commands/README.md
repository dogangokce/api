# Anlık Bildirim Komutları

Bu dizin, Bipanel CMS API paketindeki anlık bildirimleri yönetmek için kullanılan komutları içerir.

## Mevcut Komutlar

### 1. Anlık Bildirim Gönder Komutu

**Komut:** `php artisan cms:push-notification:send`

Çeşitli hedefleme seçenekleriyle mobil uygulamalara anlık bildirimler gönderir.

#### Kullanım Örnekleri

**Etkileşimli Mod:**

```bash
php artisan cms:push-notification:send --interactive
```

**Tüm Kullanıcılara Gönder:**

```bash
php artisan cms:push-notification:send \
    --title="Yeni Ürün Lansmanı" \
    --message="En son ürünlerimize göz atın!" \
    --type="promotion"
```

**Belirli Bir Platforma Gönder:**

```bash
php artisan cms:push-notification:send \
    --title="iOS Güncellemesi" \
    --message="Uygulamanızı güncellemeyi unutmayın." \
    --target="platform" \
    --target-value="ios"
```

**Belirli Bir Kullanıcıya Gönder:**

```bash
php artisan cms:push-notification:send \
    --title="Sipariş Güncellemesi" \
    --message="Siparişiniz yola çıktı!" \
    --target="user" \
    --target-value="123" \
    --user-type="customer"
```

**Bildirimi Zamanlama:**

```bash
php artisan cms:push-notification:send \
    --title="Planlanmış Bildirim" \
    --message="Bu bildirim yarın sabah gidecek." \
    --schedule="2024-12-25 09:00:00"
```

---

### 2. Zamanlanmış Bildirimleri İşleme Komutu

**Komut:** `php artisan cms:push-notification:process-scheduled`

Zamanı gelmiş zamanlanmış anlık bildirimleri işler ve gönderir. Bu komut genellikle bir cron job (zamanlanmış görev) olarak her dakika çalıştırılmalıdır.

#### Kullanım

**Normal Çalıştırma:**

```bash
php artisan cms:push-notification:process-scheduled
```

**Limit ile Çalıştırma:**

```bash
php artisan cms:push-notification:process-scheduled --limit=100
```

**Test Modu (Göndermeden Kontrol):**

```bash
php artisan cms:push-notification:process-scheduled --dry-run
```

---

### 3. API Dokümantasyonu Oluşturma Komutu

**Komut:** `php artisan cms:api:generate-docs`

API rotalarından otomatik olarak API dokümantasyonu (Scribe kullanarak) oluşturur.

#### 3. Araç Kullanım Şekli

```bash
php artisan cms:api:generate-docs
```
