# LaraMart — 6., 7. ve 8. Hafta Hızlı Sunum Listesi

1. **Giriş (Müşteri):** `musteri1@laramart.test` (`password`)
2. **Sepet (`/sepet`):** 2 farklı satıcıdan ürün ekle
3. **Kargo ve Gruplama:** Satıcı bazlı gruplama ve kargo hesabı
4. **Ödeme (`/odeme`):** Adres seçimi ve sözleşme onay zorunluluğu
5. **Başarısız Ödeme (3D Secure):** `/odeme/hata` — sepet ve stok korunur
6. **Başarılı Ödeme (3D Secure):** 1 sipariş, 2 alt sipariş, stok düşümü
7. **Siparişlerim (`/hesabim/siparisler`):** Sipariş ve alt sipariş detayı
8. **Yorum Yetkisi:** Çıkış yap, `/urun/{slug}` — satın almayanda yorum formu yok
9. **Giriş (Satıcı):** `satici1@laramart.test` → `/satici/siparisler`
10. **Sipariş Durumları:** Hazırlanıyor → Kargoya Verildi (firma + takip no) → Teslim Edildi
11. **Durum Kilidi:** Teslim Edildi sonrası geri dönüş engeli
12. **Bildirimler:** `musteri1@laramart.test` → Bildirim Zili (`/hesabim/bildirimler`)
13. **Kargo Takibi:** `/hesabim/siparisler/{id}` — 4 adımlı kargo çubuğu
14. **İade Talebi:** 14 gün içi İade Talebi Aç
15. **Değerlendirme:** Ürünü Değerlendir ve yorum gönder
16. **İade Onayı (Satıcı):** `satici1@laramart.test` → `/satici/iadeler` → İade Onayla (stok iade, İade Edildi)
17. **Satıcı Gelirleri (`/satici`):** Brüt ciro, komisyon, net kazanç, aylık hakediş
18. **Satıcı Başvurusu:** `musteri2@laramart.test` → `/satici-basvuru`
19. **Yorum Onayı (Admin):** `admin@laramart.test` → `/admin/yorumlar` → Yorum Onayla → ürün sayfasında puan/yorum
20. **Admin Özet (`/admin`):** Toplam ödenmiş ciro, günlük ciro, komisyon, yeni üyeler
21. **Admin Grafikler (`/admin`):** Son 30 gün satış grafiği ve en çok satan 10 ürün
22. **Satıcı Yönetimi (`/admin/saticilar`):** Satıcı başvuru onayla, komisyon oranı, aylık hakediş
23. **Dışa Aktarma (`/admin/siparisler`):** Excel/CSV İndir
24. **Diğer Admin Ekranları:** `/admin/kategoriler`, `/admin/markalar`, `/admin/urunler`, `/admin/kuponlar`, `/admin/bannerlar`, `/admin/kullanicilar`
