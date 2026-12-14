# Değişiklik Günlüğü (CHANGELOG)

Bu proje [Semantic Versioning](https://semver.org/) (`X.Y.Z`) sürüm standardını izler.

## [0.8.0] — 2026-12-14 (Hafta 8 + Altın Kurallar Altyapısı)
### Eklenenler
- **Admin Paneli (9 Yönetim Ekranı):** Dashboard, Satıcı Başvuru Onay/Red (e-posta bildirimli), Siparişler & Excel UTF-8 CSV Dışa Aktarma, Kategoriler, Markalar, Ürünler, Kuponlar, Bannerlar, Kullanıcılar ve Yorumlar.
- **Analitik & Raporlar:** Admin toplam ödenmiş ciro (DB ile birebir tutarlı), günlük ciro, en çok satan 10 ürün ve son 30 günün satış grafiği.
- **Komisyon Hesaplama Servisi:** `CommissionCalculator` (kategori bazlı oran, satıcı özel oranı, üst kategori/varsayılan oran ve 4 birim testi).
- **Satıcı Kazanç Paneli:** Brüt ciro, komisyon kesintisi, net kazanç ve aylık hakediş listesi (`seller_payouts`).
- **Altın Kurallar Cross-Platform Altyapısı:** Windows (`.bat`/PowerShell), macOS (`.command`) ve Linux (`.desktop`/Bash 3.2+) için çift tıklamalı `install`, `start`, `update`, `uninstall`, `doctor` araçları; gizlilik korumalı `logs/last-run.log`, `.install-manifest.json`, SHA sabitli çoklu işletim sistemi CI/CD ve çift katmanlı dokümantasyon (`docs/basit-kilavuz.md`, `docs/teknik-kilavuz.md`, `docs/sss.md`).
- **İnsanca Hata Sayfaları:** `E403` ve `E404` ekranları.

## [0.7.0] — 2026-11-28 (Hafta 7)
- `SubOrderStatus` Enum durum makinesi (geçersiz durum geçişi koruması).
- Satıcı sipariş & kargo yönetim paneli, 14 günlük iade talebi ve satıcı onay/red akışı.
- Doğrulanmış satın alma yorumları, admin yorum moderasyonu ve Laravel Notifications (e-posta + site içi zil).
- Performans optimizasyonu: 210 ürün görseli WebP + 420px thumbnail (%93 küçülme), SQLite WAL, `CatalogCache`, OPcache & gzip başlatıcı.

## [0.6.0] — 2026-11-27 (Hafta 6)
- Checkout, iyzico Sandbox + 3D Secure akışı, `CreateOrderAction` (`DB::transaction` + `lockForUpdate()` + idempotency), kuyruklu onay e-postası, Siparişlerim, Dark Mode, yeni LaraMart logosu ve AJAX favoriler.

## [0.1.0] – [0.5.0] — 2026-11-27 (Hafta 1–5)
- 20 zorunlu tablo, 100 ürün & 210 benzersiz varyant görseli, rol bazlı kimlik doğrulama, kategori CRUD + mega menü, Livewire ürün detay & arama autocomplete, dinamik kategori filtreleri, satıcı paneli, sepet, misafir-üye sepet birleşmesi, satıcı bazlı kargo, kuponlar, favoriler ve adres defteri.
