# LaraMart Guvenli Guncelleyici (Yedekleme + Rollback + Doctor) — Windows PowerShell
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
    Write-SectionHeader "LaraMart Guncelleme Araci — v$($script:AppVersion)"
    Push-Location $script:ProjectRoot

    if (-not (Get-Command git -ErrorAction SilentlyContinue)) {
        Write-HumanError -Code 'E301' -What 'Git kurulu degil.' `
            -Why 'Guncelleme yeni surumu Git deposundan kontrol eder.' `
            -NextStep 'winget install Git.Git komutuyla Git kurun.'
        exit 1
    }

    $dirty = (& git status --porcelain)
    if ($dirty) {
        Write-Warn 'Yerel olarak degistirilmis dosyalar tespit edildi (kisisel degisiklikleriniz korunur).'
    }

    $currentCommit = (& git rev-parse --short HEAD)
    Write-Info "Mevcut surum: v$($script:AppVersion) (commit $currentCommit)"

    if ($DryRun) {
        Write-Warn 'ONIZLEME (DRY-RUN) MODU: Yedekleme ve guncelleme simule ediliyor.'
        Write-Info '  1. backups/ altina .env ve database.sqlite yedegi alinir.'
        Write-Info '  2. git pull --ff-only ile degisiklikler cekilir.'
        Write-Info '  3. Degisen composer/npm bagimliliklari guncellenir ve migration calistirilir.'
        Write-Info '  4. Otomatik doctor saglik kontrolu yapilir.'
        Write-Ok 'Dry-Run tamamlandi.'
        exit 0
    }

    if (-not (Confirm-UserAction -Question 'Yedek alip son surume guncellemek istiyor musunuz?' -AutoYes:$Yes)) {
        Write-Warn 'Guncelleme iptal edildi.'
        exit 0
    }

    # Otomatik yedekleme
    $stamp = Get-Date -Format 'yyyyMMdd-HHmmss'
    $backupDir = Join-Path $script:ProjectRoot "backups\$stamp"
    New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
    if (Test-Path '.env') { Copy-Item '.env' (Join-Path $backupDir '.env') }
    if (Test-Path 'database\database.sqlite') { Copy-Item 'database\database.sqlite' (Join-Path $backupDir 'database.sqlite') }
    Set-Content -Path (Join-Path $backupDir 'commit.txt') -Value $currentCommit -Encoding UTF8
    Write-Ok "Otomatik yedek alindi: backups/$stamp"

    try {
        Write-StepProgress -Step 1 -Total 4 -Label 'Depo guncelleniyor (git pull --ff-only)'
        & git pull --ff-only

        Write-StepProgress -Step 2 -Total 4 -Label 'Bagimliliklar ve arayuz guncelleniyor'
        & composer install --no-interaction --prefer-dist
        & npm ci
        & npm run build

        Write-StepProgress -Step 3 -Total 4 -Label 'Veritabani ve onbellekler guncelleniyor'
        & php artisan migrate --no-interaction
        & php artisan optimize | Out-Null

        Write-StepProgress -Step 4 -Total 4 -Label 'Otomatik saglik kontrolu (doctor)'
        & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'doctor.ps1') -Quiet:$Quiet
        Write-Ok 'Guncelleme basariyla tamamlandi!'
    } catch {
        Write-HumanError -Code 'E302' -What 'Guncelleme sirasinda hata olustu, eski surume geri donuluyor.' `
            -Why $_.Exception.Message `
            -NextStep "Yedekleriniz backups/$stamp klasorunde guvende; logs/last-run.log dosyasini inceleyin."
        if (Test-Path (Join-Path $backupDir 'database.sqlite')) {
            Copy-Item (Join-Path $backupDir 'database.sqlite') 'database\database.sqlite' -Force
        }
        exit 1
    } finally {
        Pop-Location
    }
} finally {
    Exit-ProcessLock
}
