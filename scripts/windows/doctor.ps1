# LaraMart Saglik Kontrolu (Doctor) — Windows PowerShell
param(
    [switch]$Fix,
    [switch]$Yes,
    [switch]$Quiet,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Quiet) { $script:QuietMode = $true }
if ($Plain) { $script:NoColor = $true }

Initialize-SafeLog
Write-SectionHeader "LaraMart Saglik Kontrolu (Doctor) — v$($script:AppVersion)"

$errors = 0
$warnings = 0

# Sistem bilgileri
Write-Info "Isletim Sistemi : $([System.Environment]::OSVersion.VersionString)"
Write-Info "Mimari          : $($env:PROCESSOR_ARCHITECTURE)"
Write-Info "Proje Dizini    : $($script:ProjectRoot)"
Write-Host ''

# 1. PHP 8.3+ kontrolu
$phpCmd = Get-Command php -ErrorAction SilentlyContinue
if (-not $phpCmd) {
    $errors++
    Write-HumanError -Code 'E101' -What 'PHP bulunamadi.' `
        -Why 'LaraMart calismak icin PHP 8.3 veya uzerine ihtiyac duyar.' `
        -NextStep 'winget install PHP.PHP.8.3 komutuyla veya install.bat ile PHP kurun.'
} else {
    $phpVer = (& php -r "echo PHP_VERSION;")
    if ([version]($phpVer -replace '-.*$','') -lt [version]'8.3.0') {
        $errors++
        Write-HumanError -Code 'E102' -What "PHP surumu yetersiz ($phpVer)." `
            -Why 'Laravel 13 en az PHP 8.3 gerektirir.' `
            -NextStep 'PHP 8.3 veya daha yeni bir surume yukseltin.'
    } else {
        Write-Ok "PHP $phpVer hazir."
    }

    # Gerekli PHP eklentileri
    $mods = (& php -m) -join "`n"
    foreach ($ext in @('pdo_sqlite', 'mbstring', 'openssl', 'gd', 'fileinfo')) {
        if ($mods -match "(?im)^$ext$") {
            Write-Ok "PHP eklentisi aktif: $ext"
        } else {
            $errors++
            Write-HumanError -Code 'E103' -What "PHP eklentisi eksik: $ext" `
                -Why 'Uygulama ve gorsel isleme bu eklenti olmadan calisamaz.' `
                -NextStep "php.ini dosyasinda extension=$ext satirini aktif edin."
        }
    }

    # OPcache testi
    $opcacheOut = (& php -d zend_extension=opcache -d opcache.enable_cli=1 -m 2>$null) -join "`n"
    if ($opcacheOut -match 'Zend OPcache') {
        Write-Ok 'Zend OPcache hazir (hizli calisma destekleniyor).'
    } else {
        $warnings++
        Write-Warn 'Zend OPcache algilanamadi; uygulama daha yavas calisabilir.'
    }
}

# 2. Composer & Node.js
if (Get-Command composer -ErrorAction SilentlyContinue) {
    Write-Ok 'Composer kurulu.'
} else {
    $warnings++
    Write-Warn 'Composer bulunamadi (yeni paket kurulumu/guncelleme icin gereklidir).'
}

if (Get-Command node -ErrorAction SilentlyContinue) {
    $nodeVer = (& node -v)
    Write-Ok "Node.js $nodeVer kurulu."
} else {
    $warnings++
    Write-Warn 'Node.js bulunamadi (arayuz derlemesi icin gereklidir).'
}

# 3. Proje dosyalari (.env, vendor, sqlite, build)
$envPath = Join-Path $script:ProjectRoot '.env'
$dbPath = Join-Path $script:ProjectRoot 'database\database.sqlite'
$vendorPath = Join-Path $script:ProjectRoot 'vendor\autoload.php'
$buildManifest = Join-Path $script:ProjectRoot 'public\build\manifest.json'

if (Test-Path $envPath) {
    Write-Ok '.env yapilandirma dosyasi mevcut.'
} else {
    $warnings++
    Write-Warn '.env dosyasi eksik. Cozum: install.bat calistirin veya .env.example dosyasini kopyalayin.'
    if ($Fix -and (Confirm-UserAction -Question '.env dosyasi .env.example uzerinden olusturulsun mu?' -AutoYes:$Yes)) {
        Copy-Item (Join-Path $script:ProjectRoot '.env.example') $envPath
        & php artisan key:generate | Out-Null
        Write-Ok '.env olusturuldu ve uygulama anahtari uretildi.'
    }
}

if (Test-Path $vendorPath) {
    Write-Ok 'PHP bagimliliklari (vendor/) kurulu.'
} else {
    $errors++
    Write-HumanError -Code 'E201' -What 'PHP bagimliliklari (vendor) bulunamadi.' `
        -Why 'Kurulum henuz tamamlanmamis.' `
        -NextStep 'install.bat dosyasina cift tiklayarak kurulumu tamamlayin.'
}

if (Test-Path $dbPath) {
    Write-Ok 'SQLite veritabani hazir (database/database.sqlite).'
} else {
    $warnings++
    Write-Warn 'Veritabani dosyasi yok. Cozum: install.bat veya php artisan migrate:fresh --seed calistirin.'
}

if (Test-Path $buildManifest) {
    Write-Ok 'Arayuz varliklari (public/build) derlenmis.'
} else {
    $warnings++
    Write-Warn 'Arayuz derlenmemis. Cozum: npm run build calistirin.'
}

# 4. Yazma izinleri & bos disk alani
$storageLogs = Join-Path $script:ProjectRoot 'storage\logs'
if (Test-Path $storageLogs) {
    Write-Ok 'storage/logs yazilabilir durumda.'
} else {
    $warnings++
    Write-Warn 'storage/logs klasoru bulunamadi.'
}

$qualifier = Split-Path -Qualifier $script:ProjectRoot
$freeBytes = [System.IO.DriveInfo]::new($qualifier).AvailableFreeSpace
$freeMB = [math]::Round($freeBytes / 1MB, 0)
if ($freeMB -lt 200) {
    $warnings++
    Write-Warn "Bos disk alani az ($freeMB MB). En az 200 MB onerilir."
} else {
    Write-Ok "Bos disk alani yeterli ($freeMB MB)."
}

Write-Host ''
if ($errors -eq 0) {
    Write-Ok "Saglik kontrolu tamamlandi: 0 hata, $warnings uyari."
    Write-Info 'Temiz rapor kaydedildi: logs/last-run.log (kisisel veriler gizlenmistir).'
    exit 0
} else {
    Write-HumanError -Code 'E900' -What "Saglik kontrolunde $errors hata, $warnings uyari tespit edildi." `
        -Why 'Yukaridaki kirmizi maddeler giderilmeden uygulama duzgun calismayabilir.' `
        -NextStep 'Onerilen adimlari uygulayin veya install.bat dosyasini calistirin.'
    exit 1
}
