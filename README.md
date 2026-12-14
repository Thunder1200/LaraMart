# LaraMart — Çok Satıcılı E-Ticaret Pazaryeri (v0.8.0)

**Laravel 13**, **Livewire 4**, **Tailwind CSS v4** ve **SQLite / MySQL 8** ile geliştirilmiş; müşteri, satıcı ve yönetici panellerine sahip hızlı ve güvenli çok satıcılı e-ticaret platformu.

## 30 Saniyede Başla (İşletim Sistemine Göre Tek Tık)

Tüm kurulum, başlatma, güncelleme, sağlık kontrolü ve kaldırma araçları `scripts/` klasörü altında işletim sistemine göre ayrılmıştır:

| İşletim Sistemi | Klasör | Kurulum | Başlatma | Güncelleme | Sağlık Kontrolü | Kaldırma |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| **Windows 10 / 11** | `scripts/windows/` | `install.bat` | `start.bat` | `update.bat` | `doctor.bat` | `uninstall.bat` |
| **macOS (Intel / Apple Silicon)** | `scripts/macos/` | `install.command` | `start.command` | `update.command` | `doctor.command` | `uninstall.command` |
| **Linux (Debian / Fedora / Arch)** | `scripts/linux/` | `install.desktop` | `start.desktop` | `update.desktop` | `doctor.desktop` | `uninstall.desktop` |

> Kurulum öncesi hiçbir şey indirilmez; her adım tahmini boyutuyla özetlenir ve açık **`E/H`** onayınız istenir.

## Proje Yapısı

```text
LaraMart/
├── app/                   # Uygulama kaynak kodu (Actions, Enums, Http, Livewire, Models, Policies, Services)
├── config/                # Laravel ve servis yapılandırmaları
├── database/              # Migration, Factory ve 100 ürünlü Seeder
├── docs/                  # Tüm dokümantasyon
│   ├── kilavuzlar/        # Basit Kılavuz, Teknik Kılavuz, SSS, Toplu Sunum Listesi
│   ├── analiz/            # ER diyagramı, wireframe, rakip analizi, kanban görevleri
│   └── google-flow-prompts/
├── lang/                  # Türkçe uygulama çevirileri
├── logs/                  # Gizlilik maskeli çalışma logları (last-run.log)
├── public/                # Web kökü, optimize WebP ürün görselleri, logo ve hızlı yerel router
├── resources/             # Blade şablonları, Tailwind CSS ve JS varlıkları
├── routes/                # Web ve kimlik doğrulama rotaları
├── scripts/               # İşletim sistemine göre ayrılmış tüm scriptler
│   ├── windows/           # .bat başlatıcıları ve .ps1 PowerShell motorları
│   ├── linux/             # .desktop başlatıcıları ve evrensel terminal açıcı
│   ├── macos/             # .command başlatıcıları
│   └── shared/            # Ortak kütüphaneler (common.ps1, common.sh), dil ve unix motorları
├── tests/                 # Unit ve Feature Pest testleri (87 test)
├── user-data/             # Kullanıcı çıktıları (uninstaller asla dokunmaz)
├── CHANGELOG.md           # Sürüm değişiklik günlüğü
├── versions.json          # Sabitlenmiş çalışma ortamı ve paket sürümleri
└── README.md
```

## Desteklenen İşletim Sistemleri ve Dağıtımlar

| Aile | Desteklenen Sistemler | Paket Yöneticisi |
| :--- | :--- | :--- |
| **Windows** | Windows 10, Windows 11 (`x86_64` / `ARM64`) | `winget` |
| **macOS** | Desteklenen güncel macOS sürümleri (Intel & Apple Silicon) | `brew` |
| **Debian / Ubuntu** | Debian, Ubuntu, Kubuntu, Xubuntu, Linux Mint, Pop!_OS, Zorin OS, elementary OS, MX Linux | `apt` |
| **Fedora / Red Hat** | Fedora Workstation, Silverblue / Kinoite / Bazzite *(immutable)*, Nobara, RHEL, AlmaLinux, Rocky Linux, CentOS Stream | `dnf` / `rpm-ostree` |
| **Arch Ailesi** | Arch Linux, EndeavourOS, CachyOS, Artix Linux *(OpenRC / runit / s6 / dinit)* | `pacman` |

## Demo Hesaplar (Şifre: `password`)

- **Yönetici (Admin):** `admin@laramart.test` → `/admin`
- **Satıcı 1–5:** `satici1@laramart.test` … `satici5@laramart.test` → `/satici`
- **Müşteri 1–20:** `musteri1@laramart.test` … `musteri20@laramart.test` → `/hesabim`

## Dokümantasyon

- **Teknik Bilgisi Olmayanlar İçin:** [Basit Kılavuz](docs/kilavuzlar/basit-kilavuz.md)
- **Geliştiriciler İçin:** [Teknik Kılavuz](docs/kilavuzlar/teknik-kilavuz.md)
- **Sorun Giderme ve Hata Kodları:** [SSS / Sorun Giderme](docs/kilavuzlar/sss.md)
- **6–7–8. Hafta Toplu Sunum Listesi:** [Sunum Kontrol Listesi](docs/kilavuzlar/sunum-kontrol-listesi-6-7-8.md)
- **Veritabanı & Tasarım Belgeleri:** [ER Diyagramı](docs/analiz/er-diagram.md) • [Wireframe](docs/analiz/wireframe.html) • [Rakip Analizi](docs/analiz/rakip-analizi.md)
- **Sürüm Geçmişi:** [CHANGELOG.md](CHANGELOG.md) • **Sürüm Tablosu:** [versions.json](versions.json)
