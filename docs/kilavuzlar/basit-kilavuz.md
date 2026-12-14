# LaraMart — Basit Kullanım Kılavuzu

Bu rehber teknik bilgisi olmayan kullanıcıların LaraMart'ı birkaç tıkla kurup çalıştırması ve istediğinde iz bırakmadan kaldırması için hazırlanmıştır.

---

## 1. Windows'ta Kurulum ve Çalıştırma
1. `scripts/windows/` klasöründe **`install.bat`** dosyasına çift tıklayın.
2. **SmartScreen Uyarısı Çıkarsa:** İnternetten indirilen yeni scriptlerde Windows *"Windows kişisel bilgisayarınızı korudu"* penceresi gösterebilir. **"Ek bilgi"** → **"Yine de çalıştır"** seçeneğine tıklayın. *(Bazı antivirüs programları da yerel `.bat` dosyalarına yanlış alarm verebilir; dosya yalnızca proje içindeki kurulum adımlarını çalıştırır.)*
3. Ekranda kurulacak bileşenler ve tahmini boyutları listelenir. Onaylamak için **`E`** yazıp Enter'a basın.
4. Kurulum bitince `scripts/windows/` içindeki **`start.bat`** dosyasına çift tıklayın. Tarayıcınızda otomatik olarak `http://127.0.0.1:8000` açılır.

## 2. macOS'ta Kurulum ve Çalıştırma
1. İlk kez açarken Apple **Gatekeeper** *"tanımlanamayan geliştirici"* uyarısı verebilir.
2. `scripts/macos/` klasöründeki **`install.command`** dosyasına **sağ tıklayın → Aç** deyin ve onaylayın. (Alternatif: *Sistem Ayarları → Gizlilik ve Güvenlik → Yine de Aç*).
3. Kurulum tamamlandıktan sonra `scripts/macos/` içindeki **`start.command`** dosyasına çift tıklayarak siteyi başlatın.

## 3. Linux'ta Kurulum ve Çalıştırma
1. İlk kullanımda başlatıcı dosyalarına çalıştırma izni verilmelidir:
   - Dosya yöneticisinde `scripts/linux/` içindeki `install.desktop` / `start.desktop` dosyasına sağ tıklayıp **Özellikler → İzinler → Program olarak çalıştır** (veya **"Başlatmaya İzin Ver / Güvenilir Başlatıcı"**) seçeneğini açın.
   - Ya da bir kez `chmod +x scripts/linux/*.desktop scripts/linux/*.sh scripts/shared/unix/*.sh` çalıştırın.
2. **`scripts/linux/install.desktop`** dosyasına çift tıklayıp onay (`E`) verin, ardından **`scripts/linux/start.desktop`** ile siteyi açın.
3. **Immutable (Silverblue, Kinoite, Bazzite) kullanıcıları:** Sistem klasörlerine dokunulmaz; PHP/Node araçları Homebrew veya Distrobox ile kullanıcı alanında çalıştırılır.

## 4. Güncelleme, Sağlık Kontrolü ve Kaldırma
- **Güncelleme:** İşletim sisteminizin klasöründeki (`scripts/windows/`, `scripts/macos/`, `scripts/linux/`) **`update`** dosyasına çift tıklayın. Güncellemeden önce otomatik yedek alınır; sorun çıkarsa eski sürüme güvenle dönülür.
- **Sağlık Kontrolü (Doctor):** Bir sorun yaşarsanız **`doctor`** dosyasına çift tıklayın. Kişisel bilgileriniz gizlenerek temiz bir rapor `logs/last-run.log` dosyasına yazılır.
- **İz Bırakmadan Kaldırma:** **`uninstall`** dosyasına çift tıklayın. **"Tek tek seç"**, **"Önizleme"** veya **"Bu projeden önce olmayan her şeyi sil"** seçeneklerinden birini seçin. `user-data/` klasörünüzdeki kişisel dosyalarınıza asla dokunulmaz.
