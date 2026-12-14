# Sık Sorulan Sorular (SSS) ve Sorun Giderme

## Hata Kodları Tablosu

| Hata Kodu | Ne Oldu? | Çözüm |
| :--- | :--- | :--- |
| **`E101`** | PHP 8.3+ bulunamadı | Windows'ta `winget install PHP.PHP.8.3`, macOS'ta `brew install php`, Linux'ta paket yöneticinizle PHP 8.3+ kurun. |
| **`E102`** | PHP sürümü 8.3'ten eski | PHP 8.3 veya daha yeni bir sürüme güncelleyin. |
| **`E103`** | Gerekli PHP eklentisi eksik (`pdo_sqlite`, `gd`, `mbstring`, `openssl`, `fileinfo`) | `php.ini` içinde ilgili eklentiyi açın veya Linux'ta `php-<eklenti>` paketini kurun. |
| **`E105`** | Disk alanı yetersiz (<300 MB) | Diskte yer açıp `install` aracını yeniden çalıştırın. |
| **`E109`** | Başka bir LaraMart işlemi zaten çalışıyor | Diğer pencerenin bitmesini bekleyin; eski kilit kaldıysa `.laramart.lock` dosyasını silin. |
| **`E201` / `E202`** | Kurulum tamamlanmamış (`vendor/` veya `.env` eksik) | `scripts/windows/install.bat`, `scripts/macos/install.command` veya `scripts/linux/install.desktop` dosyasını çalıştırın. |
| **`E301` / `E302`** | Güncelleme başarısız oldu | Sistem otomatik yedekten geri döner; `backups/` klasörü ve `logs/last-run.log` dosyasını kontrol edin. |
| **`E403`** | Yetkisiz erişim | Doğru rol hesabıyla (`admin@laramart.test`, `satici1@laramart.test` vb.) giriş yapın. |
| **`E404`** | Sayfa veya ürün bulunamadı | Ana sayfaya dönüp arama kutusundan ürünü tekrar arayın. |

## Sık Sorulan Sorular

**S: Siteyi çalıştırdım ama Debugbar altta görünmüyor, neden?**  
Performans için `.env` dosyasında `DEBUGBAR_ENABLED=false` olarak ayarlandı. Sorguları canlı incelemek isterseniz `.env` içinde `DEBUGBAR_ENABLED=true` yapıp `php artisan optimize:clear` çalıştırabilirsiniz.

**S: Kaldırma (uninstall) aracını çalıştırırsam kişisel dosyalarım silinir mi?**  
Hayır. Uninstaller yalnızca `.install-manifest.json` kaydında kurulumla eklenen dosyaları hedefler; değiştirdiğiniz dosyalar için tek tek onay ister ve `user-data/` klasörüne asla dokunmaz.

**S: Log dosyasını birine gönderirsem kişisel bilgilerim görünür mü?**  
Hayır. `logs/last-run.log` dosyasında kullanıcı adınız, ev dizininiz, bilgisayar adınız, IP adresiniz, e-posta adresleri ve anahtarlar otomatik olarak maskelenir.
