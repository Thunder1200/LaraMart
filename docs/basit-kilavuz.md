# LaraMart — Basit Kullanım Kılavuzu

Bu rehber teknik bilgisi olmayan kullanıcıların LaraMart'ı birkaç tıkla kurup çalıştırması ve istediğinde iz bırakmadan kaldırması için hazırlanmıştır.

---

## 1. Windows'ta Kurulum ve Çalıştırma
1. Proje klasöründe **`install.bat`** dosyasına çift tıklayın.
2. **SmartScreen Uyarısı Çıkarsa:** İnternetten indirilen yeni scriptlerde Windows *"Windows kişisel bilgisayarınızı korudu"* penceresi gösterebilir. **"Ek bilgi"** → **"Yine de çalıştır"** seçeneğine tıklayın. *(Bazı antivirüs programları da yerel `.bat` dosyalarına yanlış alarm verebilir; dosya yalnızca proje içindeki kurulum adımlarını çalıştırır.)*
3. Ekranda kurulacak bileşenler ve tahmini boyutları listelenir. Onaylamak için **`E`** yazıp Enter'a basın.
4. Kurulum bitince **`start.bat`** (veya `laramart-baslat.bat`) dosyasına çift tıklayın. Tarayıcınızda otomatik olarak `http://127.0.0.1:8000` açılır.

## 2. macOS'ta Kurulum ve Çalıştırma
1. İlk kez açarken Apple **Gatekeeper** *"tanımlanamayan geliştirici"* uyarısı verebilir.
2. **`install.command`** dosyasına **sağ tıklayın → Aç** deyin ve onaylayın. (Alternatif: *Sistem Ayarları → Gizlilik ve Güvenlik → Yine de Aç*).
3. Kurulum tamamlandıktan sonra **`start.command`** dosyasına çift tıklayarak siteyi başlatın.

## 3. Linux'ta Kurulum ve Çalıştırma
1. İlk kullanımda başlatıcı dosyalarına çalıştırma izni verilmelidir:
   - Dosya yöneticisinde `install.desktop` / `start.desktop` dosyasına sağ tıklayıp **Özellikler → İzinler → Program olarak çalıştır** (veya **"Başlatmaya İzin Ver / Güvenilir Başlatıcı"**) seçeneğini açın.
   - Ya da bir kez `chmod +x *.desktop scripts/*.sh` çalıştırın.
2. **`install.desktop`** dosyasına çift tıklayıp onay (`E`) verin, ardından **`start.desktop`** ile siteyi açın.
3. **Immutable (Silverblue, Kinoite, Bazzite) kullanıcıları:** Sistem klasörlerine dokunulmaz; PHP/Node araçları Homebrew veya Distrobox ile kullanıcı alanında çalıştırılır.

## 4. Güncelleme, Sağlık Kontrolü ve Kaldırma
- **Güncelleme:** `update.bat` / `update.command` / `update.desktop` dosyasına çift tıklayın. Güncellemeden önce otomatik yedek alınır; sorun çıkarsa eski sürüme güvenle dönülür.
- **Sağlık Kontrolü (Doctor):** Bir sorun yaşarsanız `doctor.bat` / `doctor.command` / `doctor.desktop` çalıştırın. Kişisel bilgileriniz gizlenerek temiz bir rapor `logs/last-run.log` dosyasına yazılır.
- **İz Bırakmadan Kaldırma:** `uninstall.bat` / `uninstall.command` / `uninstall.desktop` çalıştırın. **"Tek tek seç"**, **"Önizleme"** veya **"Bu projeden önce olmayan her şeyi sil"** seçeneklerinden birini seçin. `user-data/` klasörünüzdeki kişisel dosyalarınıza asla dokunulmaz.
