# LaraMart — Teknik Kılavuz (Geliştiriciler İçin)

## 1. Mimari Standartlar
- **Çatı:** PHP 8.3+, Laravel 13, Livewire 4, Flux 2, Tailwind CSS v4, Vite 6.
- **Katmanlı İş Mantığı:** Controller sınıfları yalnızca yönlendirme yapar; tüm iş mantığı `app/Actions/` ve `app/Services/` içindedir (`CreateOrderAction`, `UpdateSubOrderStatusAction`, `DecideSellerApplicationAction`, `CartCalculator`, `CommissionCalculator`, `AdminAnalyticsService`, `SellerEarningsService`).
- **Doğrulama & Yetkilendirme:** Tüm form doğrulamaları `app/Http/Requests/` (Form Request), tüm sahiplik/rol kontrolleri `app/Policies/` (Policy) + `spatie/laravel-permission` üzerinden yapılır.
- **Durum Makinesi:** Alt sipariş geçişleri `App\Enums\SubOrderStatus` Enum'u ile doğrulanır; geçersiz geçişler (`Teslim Edildi → Hazırlanıyor`) reddedilir.
- **Performans:** 210 ürün görseli `800px` WebP + `420px` thumbnail WebP, SQLite `WAL` modu, otomatik temizlenen `CatalogCache`, OPcache + `public/router-fast.php` (gzip + `Cache-Control`).

## 2. Klasör Yapısı
- `app/` — Actions, Enums, Http (Controllers/Middleware/Requests), Livewire, Mail, Models, Notifications, Policies, Services, Support.
- `database/` — 20 zorunlu pazaryeri tablosu + indeks/bildirim/teslim tarihi migration'ları, 19 factory ve 100 ürünlü `DatabaseSeeder`.
- `scripts/` — İşletim sistemi bazlı scriptler (`windows/`, `linux/`, `macos/`) ve ortak kütüphane (`shared/common.sh`, `shared/common.ps1`, `shared/lang/`, `shared/unix/`).
- `logs/` — Gizlilik maskeli `last-run.log` (Git tarafından yoksayılır).
- `user-data/` — Kullanıcının dışa aktardığı raporlar ve kişisel çıktılar (uninstaller asla dokunmaz).

## 3. Geliştirici Komutları
```bash
# Kurulum önizleme (Dry-Run)
./scripts/shared/unix/install.sh --dry-run

# Sağlık kontrolü (sessiz / CI modu)
./scripts/shared/unix/doctor.sh --quiet

# Veritabanını sıfırla ve örnek verileri yükle
php artisan migrate:fresh --seed

# Kod stili, statik analiz ve otomatik testler
./vendor/bin/pint --test
./vendor/bin/phpstan analyse --memory-limit=512M
php artisan test
```

## 4. Güvenlik ve Tedarik Zinciri
- `.env` ve gizli anahtarlar `.gitignore` ile korunur; `logs/last-run.log` kullanıcı adı, ev dizini, bilgisayar adı, IP, e-posta ve anahtarları otomatik maskeler.
- GitHub Actions iş akışları (`.github/workflows/`) tam commit `SHA` ile sabitlenmiş aksiyonlar ve `contents: read` en az yetki ilkesiyle çalışır.
- Sürüm sınırları `versions.json`, `composer.lock` ve `package-lock.json` dosyalarında kilitlidir.
