# LaraMart Onayli, Sunucu-Farkinda ve Yedekli Veritabani Sifirlama — Windows PowerShell
param(
    [switch]$DryRun,
    [switch]$Yes,
    [switch]$Quiet,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Quiet) { $script:QuietMode = $true }
if ($Plain) { $script:NoColor = $true }

$script:ServerStateFile = Join-Path $script:ProjectRoot '.laramart-server.json'

function Remove-FileWithRetry {
    param([Parameter(Mandatory)][string]$Path)
    if (-not (Test-Path $Path)) { return }
    for ($i = 0; $i -lt 10; $i++) {
        try {
            Remove-Item -Path $Path -Force -ErrorAction Stop
            return
        } catch {
            Start-Sleep -Milliseconds 250
        }
    }
    throw "Dosya baska bir program tarafindan kilitli ve silinemedi: $(Split-Path -Leaf $Path)"
}

function Stop-RunningServerIfNeeded {
    $stoppedAny = $false
    $wasWebRunning = $false
    $savedPort = 8000

    if (Test-Path $script:ServerStateFile) {
        try {
            $state = Get-Content -Path $script:ServerStateFile -Raw -Encoding UTF8 | ConvertFrom-Json
            if ($state.port) { $savedPort = [int]$state.port }
            foreach ($idProp in @('web_pid', 'worker_pid')) {
                $procId = $state.$idProp
                if ($procId) {
                    $proc = Get-Process -Id ([int]$procId) -ErrorAction SilentlyContinue
                    if ($proc -and $proc.ProcessName -eq 'php') {
                        $stoppedAny = $true
                        if ($idProp -eq 'web_pid') { $wasWebRunning = $true }
                        Stop-Process -Id ([int]$procId) -Force -ErrorAction SilentlyContinue
                    }
                }
            }
        } catch {
            Write-SafeLog '[BILGI] Sunucu durum dosyasi okunamadi.'
        }
        Remove-Item -Path $script:ServerStateFile -Force -ErrorAction SilentlyContinue
    }

    try {
        $phpProcesses = Get-CimInstance -ClassName Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue
        foreach ($p in $phpProcesses) {
            $cmd = [string]$p.CommandLine
            if ([string]::IsNullOrWhiteSpace($cmd)) { continue }

            $isProjectProcess = $cmd.IndexOf($script:ProjectRoot, [System.StringComparison]::OrdinalIgnoreCase) -ge 0
            $isLaraMartRouter = ($cmd -like '*router-fast.php*') -and ($cmd -like "*127.0.0.1:$savedPort*" -or $isProjectProcess)
            $isLaraMartWorker = ($cmd -like '*queue:work*') -and ($isProjectProcess -or ($cmd -like '*opcache.revalidate_freq=2*artisan*queue:work*'))

            if ($isLaraMartRouter -or $isLaraMartWorker) {
                $stoppedAny = $true
                if ($isLaraMartRouter) { $wasWebRunning = $true }
                Stop-Process -Id ([int]$p.ProcessId) -Force -ErrorAction SilentlyContinue
            }
        }
    } catch {
        Write-SafeLog '[BILGI] Ek WMI surec taramasi atlandi.'
    }

    if ($stoppedAny) {
        Start-Sleep -Milliseconds 500
    }

    return @{
        StoppedAny    = $stoppedAny
        WasWebRunning = $wasWebRunning
        Port          = $savedPort
    }
}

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
    $walPath = "$dbPath-wal"
    $shmPath = "$dbPath-shm"
    $hasDb = Test-Path $dbPath

    Write-Warn 'Bu islem veritabanindaki mevcut tum degisiklikleri (siparisler, yorumlar, sepetler vb.) siler.'
    Write-Info 'Yapilacak adimlar:'
    Write-Info '  1. Acik LaraMart sunucu/kuyruk sureci varsa guvenle durdurulur (SQLite kilidi cozulur).'
    if ($hasDb) {
        Write-Info '  2. Mevcut database.sqlite (+ WAL/SHM dosyalari) backups/ altina yedeklenir.'
    } else {
        Write-Info '  2. Yeni bos database/database.sqlite dosyasi olusturulur.'
    }
    Write-Info '  3. Eski SQLite/WAL/SHM dosyalari temizlenir ve demo veriler sifirdan yuklenir (migrate --seed).'
    Write-Info '  4. Uygulama onbellegi temizlenir (sunucu onceden aciksa geri baslatilir).'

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
    $backupDb = Join-Path $backupDir 'database.sqlite'
    $backupWal = Join-Path $backupDir 'database.sqlite-wal'
    $backupShm = Join-Path $backupDir 'database.sqlite-shm'
    $serverInfo = @{ StoppedAny = $false; WasWebRunning = $false; Port = 8000 }
    $dbModified = $false

    Push-Location $script:ProjectRoot
    try {
        Write-StepProgress -Step 1 -Total 4 -Label 'Acik sunucu baglantilari kontrol ediliyor'
        $serverInfo = Stop-RunningServerIfNeeded
        if ($serverInfo.WasWebRunning) {
            Write-Info 'Acik LaraMart sunucusu gecici olarak durduruldu (islem sonunda geri acilacak).'
        } elseif ($serverInfo.StoppedAny) {
            Write-Info 'Arka planda kalan LaraMart kuyruk sureci temizlendi.'
        } else {
            Write-Ok 'Acik sunucu kilidi yok.'
        }

        Write-StepProgress -Step 2 -Total 4 -Label 'Mevcut veritabani yedekleniyor'
        if ($hasDb) {
            New-Item -ItemType Directory -Path $backupDir -Force | Out-Null
            Copy-Item -Path $dbPath -Destination $backupDb -Force
            if (Test-Path $walPath) { Copy-Item -Path $walPath -Destination $backupWal -Force }
            if (Test-Path $shmPath) { Copy-Item -Path $shmPath -Destination $backupShm -Force }
            Write-Ok "Yedek alindi: backups/db-reset-$stamp/"
        }

        Write-StepProgress -Step 3 -Total 4 -Label 'SQLite dosyalari temizleniyor ve demo veriler yukleniyor'
        # SQLite WAL/SHM kalintilarini temizleyerek Windows "disk I/O error" hatasini onle
        Remove-FileWithRetry -Path $walPath
        Remove-FileWithRetry -Path $shmPath
        $dbModified = $true
        Remove-FileWithRetry -Path $dbPath
        New-Item -ItemType File -Path $dbPath -Force | Out-Null

        & php artisan migrate --seed --force --no-interaction
        if ($LASTEXITCODE -ne 0) {
            throw "php artisan migrate --seed basarisiz oldu (cikis kodu: $LASTEXITCODE)."
        }

        Write-StepProgress -Step 4 -Total 4 -Label 'Uygulama onbellegi temizleniyor'
        & php artisan optimize:clear --no-interaction | Out-Null
        if ($LASTEXITCODE -ne 0) {
            throw "php artisan optimize:clear basarisiz oldu (cikis kodu: $LASTEXITCODE)."
        }

        Write-Host ''
        Write-Ok 'Veritabani basariyla sifirlandi ve demo veriler yeniden yuklendi!'
        if ($hasDb) {
            Write-Info "Gerekirse eski veritabanina backups/db-reset-$stamp/ klasorunden donebilirsiniz."
        }
    } catch {
        Write-HumanError -Code 'E403' -What 'Veritabani sifirlama sirasinda hata olustu, yedekten geri donuluyor.' `
            -Why $_.Exception.Message `
            -NextStep 'Once scripts/windows/close-server.bat calistirip tekrar deneyin; ayrinti icin logs/last-run.log dosyasina bakin.'
        if ($dbModified -and (Test-Path $backupDb)) {
            try { Remove-FileWithRetry -Path $walPath } catch {}
            try { Remove-FileWithRetry -Path $shmPath } catch {}
            try { Copy-Item -Path $backupDb -Destination $dbPath -Force } catch {}
            if (Test-Path $backupWal) { try { Copy-Item -Path $backupWal -Destination $walPath -Force } catch {} }
            if (Test-Path $backupShm) { try { Copy-Item -Path $backupShm -Destination $shmPath -Force } catch {} }
            Write-Warn "Eski veritabani backups/db-reset-$stamp/ uzerinden geri yuklendi."
        }
        exit 1
    } finally {
        Pop-Location
    }
} finally {
    Exit-ProcessLock
}

if ($serverInfo.WasWebRunning) {
    Write-Info 'Onceden acik olan LaraMart sunucusu tekrar baslatiliyor...'
    & powershell -NoProfile -ExecutionPolicy Bypass -File (Join-Path $PSScriptRoot 'start-server.ps1') -Port $serverInfo.Port -NoBrowser -Quiet:$Quiet -Plain:$Plain
}
