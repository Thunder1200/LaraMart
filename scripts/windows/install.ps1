# LaraMart Onayli, Ilerleme Cubuklu ve Idempotent Kurulum — Windows PowerShell
param(
    [switch]$DryRun,
    [switch]$Yes,
    [switch]$Quiet,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Quiet) { $script:QuietMode = $true }
if ($Plain) { $script:NoColor = $true }

Initialize-SafeLog
Enter-ProcessLock

try {
    Write-SectionHeader "LaraMart Kurulum Sihirbazi — v$($script:AppVersion)"

    if ($DryRun) {
        Write-Warn 'ONIZLEME (DRY-RUN) MODU: Hicbir dosya indirilmeyecek veya degistirilmeyecek.'
    }

    # On kontroller
    $qualifier = Split-Path -Qualifier $script:ProjectRoot
    $freeBytes = [System.IO.DriveInfo]::new($qualifier).AvailableFreeSpace
    $freeMB = [math]::Round($freeBytes / 1MB, 0)
    if ($freeMB -lt 300) {
        Write-HumanError -Code 'E105' -What "Yetersiz disk alani ($freeMB MB)." `
            -Why 'Kurulum ve bagimliliklar icin en az 300 MB bos alan gerekir.' `
            -NextStep 'Diskte yer acip kurulumu tekrar calistirin.'
        exit 1
    }

    if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
        Write-HumanError -Code 'E101' -What 'PHP 8.3+ sisteminizde bulunamadi.' `
            -Why 'LaraMart Laravel 13 altyapisini kullanir.' `
            -NextStep 'Resmi kurulum: winget install PHP.PHP.8.3 (veya https://windows.php.net).'
        exit 1
    }

    # Yapilacaklar ozeti (seffaflik ve tahmini boyut)
    $needComposer = -not (Test-Path (Join-Path $script:ProjectRoot 'vendor\autoload.php'))
    $needNpm = -not (Test-Path (Join-Path $script:ProjectRoot 'node_modules'))
    $needEnv = -not (Test-Path (Join-Path $script:ProjectRoot '.env'))
    $needDb = -not (Test-Path (Join-Path $script:ProjectRoot 'database\database.sqlite'))
    $needBuild = -not (Test-Path (Join-Path $script:ProjectRoot 'public\build\manifest.json'))

    $estMB = 0
    Write-Info 'Kurulum Plani (Mevcut bilesenler atlanir):'
    if ($needComposer) { Write-Info '  - Composer paketleri (vendor/): Laravel ve kutuphaneler (~65 MB)'; $estMB += 65 } else { Write-Ok 'Composer paketleri zaten kurulu (atlanacak).' }
    if ($needNpm) { Write-Info '  - Node.js paketleri (node_modules/): Tailwind CSS & Vite (~85 MB)'; $estMB += 85 } else { Write-Ok 'Node.js paketleri zaten kurulu (atlanacak).' }
    if ($needEnv) { Write-Info '  - .env yapilandirma dosyasi ve guvenlik anahtari (<1 MB)' } else { Write-Ok '.env dosyasi zaten mevcut (dokunulmayacak).' }
    if ($needDb) { Write-Info '  - Yerel SQLite veritabani ve 100 ornek urun verisi (~2 MB)' } else { Write-Ok 'Veritabani zaten mevcut (korunacak).' }
    if ($needBuild) { Write-Info '  - Arayuz CSS/JS derlemesi (public/build, ~1 MB)' } else { Write-Ok 'Arayuz zaten derlenmis.' }
    Write-Info "Toplam tahmini indirme boyutu: ~$estMB MB"

    if ($DryRun) {
        Write-Ok 'Dry-Run tamamlandi. Hicbir degisiklik yapilmadi.'
        exit 0
    }

    if (-not (Confirm-UserAction -Question 'Yukaridaki kurulum adimlarini baslatmak istiyor musunuz?' -AutoYes:$Yes)) {
        Write-Warn 'Kurulum kullanici tarafindan iptal edildi.'
        exit 0
    }

    $createdEntries = New-Object System.Collections.Generic.List[object]
    $totalSteps = 5

    Push-Location $script:ProjectRoot
    try {
        Write-StepProgress -Step 1 -Total $totalSteps -Label 'Yapilandirma (.env) hazirlaniyor'
        if ($needEnv) {
            Copy-Item '.env.example' '.env'
            & php artisan key:generate --no-interaction | Out-Null
            $createdEntries.Add(@{ path = '.env'; existed_before = $false; sha256 = (Get-FileSha256 (Join-Path $script:ProjectRoot '.env')) })
            Write-Ok '.env olusturuldu.'
        } else {
            $createdEntries.Add(@{ path = '.env'; existed_before = $true; sha256 = (Get-FileSha256 (Join-Path $script:ProjectRoot '.env')) })
        }

        Write-StepProgress -Step 2 -Total $totalSteps -Label 'PHP bagimliliklari kontrol ediliyor'
        if ($needComposer) {
            & composer install --no-interaction --prefer-dist
            $createdEntries.Add(@{ path = 'vendor'; existed_before = $false; sha256 = $null })
            Write-Ok 'Composer paketleri kuruldu.'
        }

        Write-StepProgress -Step 3 -Total $totalSteps -Label 'Arayuz paketleri ve Vite build'
        if ($needNpm) {
            & npm ci
            $createdEntries.Add(@{ path = 'node_modules'; existed_before = $false; sha256 = $null })
        }
        if ($needBuild) {
            & npm run build
            $createdEntries.Add(@{ path = 'public/build'; existed_before = $false; sha256 = $null })
            Write-Ok 'Arayuz basariyla derlendi.'
        }

        Write-StepProgress -Step 4 -Total $totalSteps -Label 'Veritabani ve ornek veriler hazirlaniyor'
        if ($needDb) {
            New-Item -ItemType File -Path 'database\database.sqlite' -Force | Out-Null
            & php artisan migrate:fresh --seed --no-interaction
            $createdEntries.Add(@{ path = 'database/database.sqlite'; existed_before = $false; sha256 = $null })
            Write-Ok 'Veritabani olusturuldu ve ornek veriler yuklendi.'
        } else {
            & php artisan migrate --no-interaction
            Write-Ok 'Veritabani tablolari guncel.'
        }

        Write-StepProgress -Step 5 -Total $totalSteps -Label 'Manifest ve onbellek kaydediliyor'
        & php artisan optimize | Out-Null
        $manifest = @{
            app = 'LaraMart'
            version = $script:AppVersion
            installed_at = (Get-Date -Format 'o')
            os = 'windows'
            items = $createdEntries
        } | ConvertTo-Json -Depth 5
        Write-AtomicUtf8File -Path $script:ManifestFile -Content $manifest
        Write-Ok 'Kurulum manifesti (.install-manifest.json) kaydedildi.'
    } finally {
        Pop-Location
    }

    Write-Host ''
    Write-Ok 'LaraMart kurulumu basariyla tamamlandi!'
    Write-Info 'Sitede gezmek icin start.bat dosyasina cift tiklayabilirsiniz.'
} finally {
    Exit-ProcessLock
}
