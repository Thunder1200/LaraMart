# LaraMart — 6., 7. ve 8. Hafta Toplu Sunum Kontrol Listesi

> **Hızlı Bilgi:** Giriş ekranındaki **Demo Hesaplar** kutusundan tek tıkla **"Doldur"** butonunu kullanabilirsin (Tüm hesapların şifresi: `password`). Sunumdan önce **`scripts/windows/start.bat`** ile sunucuyu başlat.

---

## 1. Altın Kurallar & Sistem Sağlığı (1 dk — Masaüstü / Terminal)
- [ ] **Tek Tıkla Başlatıcılar:** `scripts/` altında Windows (`windows/`), macOS (`macos/`) ve Linux (`linux/`) için ayrı ayrı kurulum, başlatma, güncelleme, sağlık kontrolü ve kaldırma araçlarının bulunduğunu göster.
- [ ] **Sağlık Kontrolü (`scripts/windows/doctor.bat`):** Çalıştırıp PHP 8.3, OPcache, veritabanı, arayüz ve gizlilik maskeli `logs/last-run.log` raporunu göster.

---

## 2. Misafir (Giriş Yapmadan)
- [ ] **Hız & Görseller:** Ana sayfada ve kategorilerde gez; WebP dönüşümü ve önbellek sayesinde sayfaların anlık açıldığını göster.
- [ ] **Yorum Kısıtı:** Bir ürüne gir; ürünü satın almamış kişinin **yorum yazma kutusunu göremediğini** göster.

---

## 3. Müşteri (`musteri1@laramart.test`) — Hafta 6 (Ödeme & Sipariş)
- [ ] **2 Farklı Satıcıdan Sepet:** *TechZone Elektronik* (`satici1`) ve *ModaEvim Giyim* (`satici2`) mağazalarından 1'er ürün sepete ekle.
- [ ] **Ödeme & Sözleşme (`/odeme`):** Mesafeli Satış Sözleşmesi işaretlenmeden ilerlenemediğini göster.
- [ ] **Başarısız Ödeme Testi:** 3D Secure ekranında *Başarısız* seç → `/odeme/hata` ekranını ve stok/sepetin bozulmadığını göster.
- [ ] **Başarılı Ödeme Testi:** 3D Secure onayı ile ödemeyi tamamla → Tek ana siparişte **2 ayrı satıcı paketi (alt sipariş)** oluştuğunu göster.
- [ ] **14 Gün İade Talebi:** `/hesabim/siparisler` üzerinden teslim edilmiş bir üründe **"İade Talebi Aç"** butonuna basıp iade iste.
- [ ] **Satıcı Başvurusu (Hafta 8 testi için):** `musteri2@laramart.test` ile `/satici-basvuru` formunu gönder (*Beklemede* kalır, `/satici` açılamaz).

---

## 4. Satıcı (`satici1@laramart.test`) — Hafta 7 & 8 (Kargo, İade & Kazanç)
- [ ] **Satıcı Kazanç Paneli (`/satici`):** Brüt ciro, komisyon kesintisi, **net kazanç** ve **aylık hakediş listesini** göster.
- [ ] **Kargo & Durum Geçişleri (`/satici/siparisler`):** Yeni gelen siparişi açıp sırayla **Hazırlanıyor → Kargoya Verildi** (kargo firması + takip no, ör. `YK202600999`) → **Teslim Edildi** yap.
- [ ] **Geçersiz Geçiş Koruması:** *Teslim Edildi* olduktan sonra eski durumlara (ör. *Hazırlanıyor*) geri dönülemediğini göster.
- [ ] **İade Onayı (`/satici/iadeler`):** Müşterinin iade talebini **Onayla** → Stok geri artar, sipariş *İade Edildi* olur.

---

## 5. Müşteri (`musteri1@laramart.test`) — Hafta 7 (Bildirimler & Yorum)
- [ ] **Site İçi Bildirimler:** Üst menüdeki kırmızı rozetli **Bildirim Zili**ne (`/hesabim/bildirimler`) tıklayıp kargo ve iade bildirimlerini göster.
- [ ] **Doğrulanmış Yorum:** Teslim edilmiş siparişin detayından **"★ Ürünü Değerlendir"** de, 5 yıldız ve yorum gönder (*Yönetici onayı bekliyor* uyarısını göster).

---

## 6. Yönetici / Admin (`admin@laramart.test`) — Hafta 7 & 8 (Admin Paneli & Raporlar)
- [ ] **Dashboard & Ciro Doğruluğu (`/admin`):** Toplam ödenmiş ciro, günlük ciro, platform komisyonu, yeni üyeler, **son 30 gün satış grafiği** ve **en çok satan 10 ürün** listesini göster.
- [ ] **Satıcı Başvuru Onayı (`/admin/saticilar`):** Bekleyen satıcı başvurusunu **Onayla** (otomatik e-posta & bildirim gider, satıcı paneli açılır) ve özel komisyon oranı / aylık hakediş butonlarını göster.
- [ ] **Yorum Onayı (`/admin/yorumlar`):** Müşterinin yorumunu **Onayla** → Ürün sayfasına tıklayıp yorumun yayınlandığını ve ortalama puanın güncellendiğini göster.
- [ ] **9 Yönetim Ekranı & Excel/CSV İndirme:** Üst sekmeden *Markalar, Kuponlar, Bannerlar, Ürünler, Kullanıcılar* ekranlarını gösterip `/admin/siparisler` üzerinden **"Excel / CSV Olarak İndir"** butonuna bas.

---

## 7. Teknik Kapanış *(Opsiyonel — 30 sn)*
- [ ] **Otomatik Testler:** Terminalde `php artisan test` çalıştırıp **87/87 geçen testi** (komisyon birim testleri, ciro tutarlılığı, geçersiz durum geçişi ve yorum koruması dahil) göster.
