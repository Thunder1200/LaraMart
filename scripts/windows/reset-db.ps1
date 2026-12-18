# LaraMart Onayli ve Yedekli Veritabani Sifirlama — Windows PowerShell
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
    Write-SectionHeader "LaraMart Veritabani Sifirlama — v$($script:AppVersion)"

    if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
        Write-HumanError -Code 'E401' -What 'PHP 8.3+ sisteminizde bulunamadi.' `
            -Why 'Veritabani sifirlama islemi php artisan komutunu kullanir.' `
            -NextStep 'Resmi kurulum: winget install PHP.PHP.8.3 (veya https://windows.php.net).'
        exit 1
    }

    $envPath = Join-Path $script:ProjectRoot '.env'
    if (-not (Test-Path $envPath)) {
        Write-HumanError -Code 'E402' -What '.env yapilandirma dosyasi bulunamadi.' `
            -Why 'Proje henuz kurulmamis veya yapilandirma dosyasi eksik.' `
            -NextStep 'Once scripts/windows/install.bat dosyasini calistirin.'
        exit 1
    }

    $dbPath = Join-Path $script:ProjectRoot 'database\database.sqlite'
    $hasDb = Test-Path $dbPath

    Write-Warn 'Bu islem veritabanindaki mevcut tum degisiklikleri (siparisler, yorumlar, sepetler vb.) siler.'
    Write-Info 'Yapilacak adimlar:'
    if ($hasDb) {
        Write-Info '  1. Mevcut database/database.sqlite dosyasi backups/ altina yedeklenir.'
    } else {
        Write-Info '  1. Yeni bos database/database.sqlite dosyasi olusturulur.'
    }
    Write-Info '  2. Tum tablolar sifirdan kurulur ve baslangic demo verileri yuklenir (migrate:fresh --seed).'
    Write-Info '  3. Uygulama onbellegi temizlenir (optimize:clear).'

    if ($DryRun) {
        Write-Warn 'ONIZLEME (DRY-RUN) MODU: Veritabanina dokunulmadi.'
        Write-Ok 'Dry-Run tamamlandi.'
        exit 0
    }

    if (-not (Confirm-UserAction -Question 'Yedek alip veritabanini baslangic durumuna sifirlamak istiyor musunuz?' -AutoYes:$Yes)) {
        Write-Warn 'Veritabani sifirlama kullanici tarafindan iptal edildi.'
        exit 0
    }

    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $backupDir = Join-Path $script:ProjectRoot "backups\db-reset-$stamp"
    $backupFile = Join-Path $backupDir 'database.sqlite'

    Push-Location $script:ProjectRoot
    try {
        Write-StepProgress -Step 1 -Total 3 -Label 'Mevcut veritabani yedekleniyor'
        if ($hasDb) {
            New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
            Copy-Item -Path $dbPath -Destination $backupFile -Force
            Write-Ok "Yedek alindi: backups/db-reset-$stamp/database.sqlite"
        } else {
            New-Item -ItemType File -Path $dbPath -Force | Out-Null
            Write-Info 'Yeni SQLite veritabani dosyasi olusturuldu.'
        }

        Write-StepProgress -Step 2 -Total 3 -Label 'Veritabani sifirlaniyor ve demo veriler yukleniyor'
        & php artisan migrate:fresh --seed --force --no-interaction
        if ($LASTEXITCODE -ne 0) {
            throw "php artisan migrate:fresh --seed basarisiz oldu (cikis kodu: $LASTEXITCODE)."
        }

        Write-StepProgress -Step 3 -Total 3 -Label 'Uygulama onbellegi temizleniyor'
        & php artisan optimize:clear --no-interaction | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw "php artisan optimize:clear basarisiz oldu (cikis kodu: $LASTEXITCODE)."
        }

        Write-Host ''
        Write-Ok 'Veritabani basariyla sifirlandi ve demo veriler yeniden yuklendi!'
        if ($hasDb) {
            Write-Info "Gerekirse eski veritabanina backups/db-reset-$stamp/database.sqlite dosyasindan donebilirsiniz."
        }
    } catch {
        Write-HumanError -Code 'E403' -What 'Veritabani sifirlama sirasinda hata olustu, yedekten geri donuluyor.' `
            -Why $_.Exception.Message `
            -NextStep 'Acik sunucu/veritabani baglantilarini kapatip tekrar deneyin; ayrinti icin logs/last-run.log dosyasina bakin.'
        if (Test-Path $backupFile) {
            Copy-Item -Path $backupFile -Destination $dbPath -Force
            Write-Warn "Eski veritabani backups/db-reset-$stamp/database.sqlite uzerinden geri yuklendi."
        }
        exit 1
    } finally {
        Pop-Location
    }
} finally {
    Exit-ProcessLock
}
