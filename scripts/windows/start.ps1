# LaraMart Hizli Sunucu Baslatici (OPcache + Gzip + Cache-Control + queue:work) — Windows
param(
    [int]$Port = 8000,
    [switch]$NoBrowser,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Plain) { $script:NoColor = $true }

Initialize-SafeLog
Write-SectionHeader "LaraMart Sunucu Baslatiliyor — v$($script:AppVersion)"

if (-not (Test-Path (Join-Path $script:ProjectRoot 'vendor\autoload.php')) -or -not (Test-Path (Join-Path $script:ProjectRoot '.env'))) {
    Write-HumanError -Code 'E202' -What 'Kurulum henuz tamamlanmamis.' `
        -Why 'vendor/ veya .env dosyasi eksik.' `
        -NextStep 'Once install.bat dosyasina cift tiklayarak kurulumu tamamlayin.'
    exit 1
}

$phpFastArgs = @(
    '-d', 'zend_extension=opcache',
    '-d', 'opcache.enable=1',
    '-d', 'opcache.enable_cli=1',
    '-d', 'opcache.memory_consumption=128',
    '-d', 'opcache.interned_strings_buffer=16',
    '-d', 'opcache.max_accelerated_files=10000',
    '-d', 'opcache.revalidate_freq=2'
)

Push-Location $script:ProjectRoot
try {
    if (-not (Test-Path 'public\build\manifest.json')) {
        Write-Info 'Arayuz derleniyor (npm run build)...'
        & npm run build
    }

    Write-Info 'Laravel onbellekleri hazirlaniyor...'
    & php artisan optimize | Out-Null

    $worker = Start-Process -FilePath 'php' -ArgumentList ($phpFastArgs + @('artisan', 'queue:work', '--sleep=3', '--tries=1')) -WorkingDirectory $script:ProjectRoot -WindowStyle Hidden -PassThru

    Write-Ok "Site adresi : http://127.0.0.1:$Port"
    Write-Ok 'Performans  : Zend OPcache + WebP + Gzip + Cache-Control + SQLite WAL'
    Write-Info 'Kapatmak icin bu pencereyi kapatin veya Ctrl+C yapin.'
    Write-Host ''

    if (-not $NoBrowser) {
        Start-Job -ScriptBlock { param($p) Start-Sleep -Seconds 2; Start-Process "http://127.0.0.1:$p" } -ArgumentList $Port | Out-Null
    }

    try {
        & php @phpFastArgs -S "127.0.0.1:$Port" -t public 'public\router-fast.php'
    } finally {
        if ($worker -and -not $worker.HasExited) {
            Stop-Process -Id $worker.Id -Force -ErrorAction SilentlyContinue
        }
        Write-Info 'Sunucu ve arka plan kuyruk sureci temiz sekilde kapatildi.'
    }
} finally {
    Pop-Location
}
