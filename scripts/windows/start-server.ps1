# LaraMart Arka Plan Sunucu Baslatici (OPcache + Gzip + Cache-Control + queue:work) — Windows
param(
    [int]$Port = 8000,
    [switch]$NoBrowser,
    [switch]$Quiet,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Quiet) { $script:QuietMode = $true }
if ($Plain) { $script:NoColor = $true }

$script:ServerStateFile = Join-Path $script:ProjectRoot '.laramart-server.json'

function Test-LocalPortOpen {
    param([int]$CheckPort)
    $client = New-Object System.Net.Sockets.TcpClient
    try {
        $async = $client.BeginConnect('127.0.0.1', $CheckPort, $null, $null)
        $connected = $async.AsyncWaitHandle.WaitOne(250, $false)
        if ($connected) {
            $client.EndConnect($async)
            return $true
        }
        return $false
    } catch {
        return $false
    } finally {
        $client.Close()
    }
}

Initialize-SafeLog
Enter-ProcessLock

try {
    Write-SectionHeader "LaraMart Sunucu Baslatiliyor — v$($script:AppVersion)"

    if (-not (Get-Command php -ErrorAction SilentlyContinue)) {
        Write-HumanError -Code 'E201' -What 'PHP 8.3+ sisteminizde bulunamadi.' `
            -Why 'LaraMart sunucusu PHP olmadan calistirilamaz.' `
            -NextStep 'Resmi kurulum: winget install PHP.PHP.8.3 (veya https://windows.php.net).'
        exit 1
    }

    if (-not (Test-Path (Join-Path $script:ProjectRoot 'vendor\autoload.php')) -or -not (Test-Path (Join-Path $script:ProjectRoot '.env'))) {
        Write-HumanError -Code 'E202' -What 'Kurulum henuz tamamlanmamis.' `
            -Why 'vendor/ veya .env dosyasi eksik.' `
            -NextStep 'Once scripts/windows/install.bat dosyasina cift tiklayarak kurulumu tamamlayin.'
        exit 1
    }

    # Zaten calisan LaraMart sunucusu var mi kontrol et
    if (Test-Path $script:ServerStateFile) {
        try {
            $existing = Get-Content -Path $script:ServerStateFile -Raw -Encoding UTF8 | ConvertFrom-Json
            $existingWeb = $null
            if ($existing.web_pid) {
                $existingWeb = Get-Process -Id ([int]$existing.web_pid) -ErrorAction SilentlyContinue
            }
            if ($existingWeb -and $existingWeb.ProcessName -eq 'php' -and (Test-LocalPortOpen -CheckPort ([int]$existing.port))) {
                Write-Warn "LaraMart sunucusu zaten calisiyor: http://127.0.0.1:$($existing.port) (PID: $($existing.web_pid))"
                Write-Info 'Kapatmak icin scripts/windows/close-server.bat dosyasini kullanabilirsiniz.'
                if (-not $NoBrowser) {
                    Start-Process "http://127.0.0.1:$($existing.port)"
                }
                exit 0
            } else {
                Remove-Item -Path $script:ServerStateFile -Force -ErrorAction SilentlyContinue
            }
        } catch {
            Remove-Item -Path $script:ServerStateFile -Force -ErrorAction SilentlyContinue
        }
    }

    if (Test-LocalPortOpen -CheckPort $Port) {
        Write-HumanError -Code 'E203' -What "127.0.0.1:$Port portu su anda baska bir program tarafindan kullaniliyor." `
            -Why 'Ayni portta iki web sunucusu ayni anda calisamaz.' `
            -NextStep "Once scripts/windows/close-server.bat calistirin veya farkli port deneyin (-Port $($Port + 1))."
        exit 1
    }

    if (-not (Test-Path $script:LogDir)) {
        New-Item -ItemType Directory -Path $script:LogDir -Force | Out-Null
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

    $artisanPath = Join-Path $script:ProjectRoot 'artisan'
    $publicPath = Join-Path $script:ProjectRoot 'public'
    $routerPath = Join-Path $script:ProjectRoot 'public\router-fast.php'

    Push-Location $script:ProjectRoot
    try {
        Write-StepProgress -Step 1 -Total 3 -Label 'Arayuz ve Laravel onbellekleri kontrol ediliyor'
        if (-not (Test-Path 'public\build\manifest.json')) {
            Write-Info 'Arayuz derleniyor (npm run build)...'
            & npm run build
            if ($LASTEXITCODE -ne 0) {
                throw 'npm run build basarisiz oldu.'
            }
        }
        & php artisan optimize --no-interaction | Out-Null

        Write-StepProgress -Step 2 -Total 3 -Label 'Web sunucusu ve kuyruk sureci arka planda baslatiliyor'
        $workerArgs = $phpFastArgs + @($artisanPath, 'queue:work', '--sleep=3', '--tries=1')
        $webArgs = $phpFastArgs + @('-S', "127.0.0.1:$Port", '-t', $publicPath, $routerPath)

        $workerProc = Start-Process -FilePath 'php' -ArgumentList $workerArgs `
            -WorkingDirectory $script:ProjectRoot -WindowStyle Hidden `
            -RedirectStandardOutput (Join-Path $script:LogDir 'queue-out.log') `
            -RedirectStandardError (Join-Path $script:LogDir 'queue-err.log') `
            -PassThru

        $webProc = Start-Process -FilePath 'php' -ArgumentList $webArgs `
            -WorkingDirectory $script:ProjectRoot -WindowStyle Hidden `
            -RedirectStandardOutput (Join-Path $script:LogDir 'server-out.log') `
            -RedirectStandardError (Join-Path $script:LogDir 'server-err.log') `
            -PassThru

        Write-StepProgress -Step 3 -Total 3 -Label "Sunucu saglik kontrolu yapiliyor (127.0.0.1:$Port)"
        $ready = $false
        for ($i = 0; $i -lt 24; $i++) {
            Start-Sleep -Milliseconds 250
            if ($webProc.HasExited) {
                break
            }
            if (Test-LocalPortOpen -CheckPort $Port) {
                $ready = $true
                break
            }
        }

        if (-not $ready) {
            if ($webProc -and -not $webProc.HasExited) {
                Stop-Process -Id $webProc.Id -Force -ErrorAction SilentlyContinue
            }
            if ($workerProc -and -not $workerProc.HasExited) {
                Stop-Process -Id $workerProc.Id -Force -ErrorAction SilentlyContinue
            }
            Write-HumanError -Code 'E204' -What 'LaraMart sunucusu beklenen surede baslatilamadi.' `
                -Why 'PHP sunucu sureci hata ile kapandi veya port acilamadi.' `
                -NextStep 'Ayrinti icin logs/server-err.log dosyasini kontrol edin.'
            exit 1
        }

        $state = @{
            app        = 'LaraMart'
            version    = $script:AppVersion
            port       = $Port
            url        = "http://127.0.0.1:$Port"
            started_at = (Get-Date -Format 'o')
            web_pid    = $webProc.Id
            worker_pid = $workerProc.Id
        } | ConvertTo-Json -Depth 4
        Write-AtomicUtf8File -Path $script:ServerStateFile -Content $state

        Write-Host ''
        Write-Ok "LaraMart sunucusu arka planda baslatildi!"
        Write-Ok "Site adresi : http://127.0.0.1:$Port"
        Write-Ok "Surecler    : Web PID $($webProc.Id) | Kuyruk PID $($workerProc.Id)"
        Write-Info 'Sunucuyu kapatmak icin scripts/windows/close-server.bat dosyasina cift tiklayin.'

        if (-not $NoBrowser) {
            Start-Process "http://127.0.0.1:$Port"
        }
    } finally {
        Pop-Location
    }
} finally {
    Exit-ProcessLock
}
