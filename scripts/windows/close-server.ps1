# LaraMart Sunucu Kapatma Araci (Sadece LaraMart sureclerini guvenle kapatir) — Windows
param(
    [int]$Port = 8000,
    [switch]$Quiet,
    [switch]$Plain
)

. (Join-Path $PSScriptRoot '..\shared\common.ps1')
if ($Quiet) { $script:QuietMode = $true }
if ($Plain) { $script:NoColor = $true }

$script:ServerStateFile = Join-Path $script:ProjectRoot '.laramart-server.json'

function Stop-LaraMartPhpProcess {
    param(
        [Parameter(Mandatory)][int]$ProcessId,
        [Parameter(Mandatory)][string]$Label
    )
    $proc = Get-Process -Id $ProcessId -ErrorAction SilentlyContinue
    if ($null -eq $proc) {
        return $false
    }
    if ($proc.ProcessName -ne 'php') {
        Write-Warn "$Label (PID $ProcessId) PHP sureci degil, guvenlik icin dokunulmadi."
        return $false
    }
    Stop-Process -Id $ProcessId -Force -ErrorAction SilentlyContinue
    Write-Ok "$Label durduruldu (PID: $ProcessId)."
    return $true
}

Initialize-SafeLog
Enter-ProcessLock

try {
    Write-SectionHeader "LaraMart Sunucu Kapatiliyor — v$($script:AppVersion)"

    $stoppedIds = New-Object System.Collections.Generic.HashSet[int]

    # 1) Kayitli .laramart-server.json dosyasindaki surecleri durdur
    if (Test-Path $script:ServerStateFile) {
        try {
            $state = Get-Content -Path $script:ServerStateFile -Raw -Encoding UTF8 | ConvertFrom-Json
            if ($state.port) { $Port = [int]$state.port }

            if ($state.web_pid) {
                $webId = [int]$state.web_pid
                if (Stop-LaraMartPhpProcess -ProcessId $webId -Label 'Web sunucusu') {
                    [void]$stoppedIds.Add($webId)
                }
            }
            if ($state.worker_pid) {
                $workerId = [int]$state.worker_pid
                if (Stop-LaraMartPhpProcess -ProcessId $workerId -Label 'Kuyruk sureci (queue:work)') {
                    [void]$stoppedIds.Add($workerId)
                }
            }
        } catch {
            Write-Warn 'Sunucu durum dosyasi okunamadi, proje bazli tarama yapiliyor.'
        }
        Remove-Item -Path $script:ServerStateFile -Force -ErrorAction SilentlyContinue
    }

    # 2) Yalnizca bu LaraMart klasorune ait olasi ek PHP sunucu/kuyruk sureclerini temizle
    try {
        $phpProcesses = Get-CimInstance -ClassName Win32_Process -Filter "Name = 'php.exe'" -ErrorAction SilentlyContinue
        foreach ($p in $phpProcesses) {
            $procId = [int]$p.ProcessId
            if ($stoppedIds.Contains($procId)) { continue }

            $cmd = [string]$p.CommandLine
            if ([string]::IsNullOrWhiteSpace($cmd)) { continue }

            $isProjectProcess = $cmd.IndexOf($script:ProjectRoot, [System.StringComparison]::OrdinalIgnoreCase) -ge 0
            $isLaraMartRouter = ($cmd -like '*router-fast.php*') -and ($cmd -like "*127.0.0.1:$Port*" -or $isProjectProcess)
            $isLaraMartWorker = ($cmd -like '*queue:work*') -and ($isProjectProcess -or ($cmd -like '*opcache.revalidate_freq=2*artisan*queue:work*'))

            if ($isLaraMartRouter) {
                if (Stop-LaraMartPhpProcess -ProcessId $procId -Label 'Web sunucusu') {
                    [void]$stoppedIds.Add($procId)
                }
            } elseif ($isLaraMartWorker) {
                if (Stop-LaraMartPhpProcess -ProcessId $procId -Label 'Kuyruk sureci (queue:work)') {
                    [void]$stoppedIds.Add($procId)
                }
            }
        }
    } catch {
        Write-SafeLog '[BILGI] Ek WMI surec taramasi atlandi.'
    }

    Write-Host ''
    if ($stoppedIds.Count -gt 0) {
        Write-Ok "LaraMart sunucusu ve arka plan surecleri temiz sekilde kapatildi (Toplam: $($stoppedIds.Count))."
    } else {
        Write-Info 'Su anda calisan bir LaraMart sunucusu bulunamadi.'
    }
} finally {
    Exit-ProcessLock
}
