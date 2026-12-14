# LaraMart Iz Birakmayan Premium Uninstaller — Windows PowerShell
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
    Write-SectionHeader "LaraMart Kaldirma Araci (Uninstaller) — v$($script:AppVersion)"

    $candidates = New-Object System.Collections.Generic.List[object]

    if (Test-Path $script:ManifestFile) {
        $manifest = Get-Content $script:ManifestFile -Raw | ConvertFrom-Json
        foreach ($item in $manifest.items) {
            if (-not $item.existed_before) {
                $full = Join-Path $script:ProjectRoot $item.path
                if (Test-Path $full) {
                    $modified = $false
                    if ($item.sha256 -and (Test-Path $full -PathType Leaf)) {
                        $modified = ((Get-FileSha256 $full) -ne $item.sha256)
                    }
                    $candidates.Add(@{ path = $item.path; full = $full; modified = $modified })
                }
            }
        }
    } else {
        Write-Warn 'Kurulum manifesti bulunamadi; guvenli yedek tarama modu kullaniliyor.'
        foreach ($rel in @('vendor', 'node_modules', 'public/build', 'bootstrap/cache/config.php', 'bootstrap/cache/routes-v7.php')) {
            $full = Join-Path $script:ProjectRoot $rel
            if (Test-Path $full) {
                $candidates.Add(@{ path = $rel; full = $full; modified = $false })
            }
        }
    }

    if ($candidates.Count -eq 0) {
        Write-Ok 'Kaldirilacak kurulum artigi bulunamadi. Sisteminiz temiz.'
        exit 0
    }

    Write-Info 'Kullanici dosyalari (user-data/) ve onceden kurulu programlar kesinlikle korunur.'
    Write-Info 'Kaldirilacak ogeler:'
    foreach ($c in $candidates) {
        $note = if ($c.modified) { ' (DEGISTIRILMIS - sorulacak)' } else { '' }
        Write-Info "  - $($c.path)$note"
    }

    if ($DryRun) {
        Write-Warn 'ONIZLEME (DRY-RUN) MODU: Hicbir dosya silinmedi.'
        exit 0
    }

    $mode = '1'
    if (-not $Yes) {
        Write-Host ''
        Write-Host 'Secenekler:'
        Write-Host '  [1] Bu projeden once olmayan her seyi sil'
        Write-Host '  [2] Tek tek sec'
        Write-Host '  [3] Onizleme (hicbir sey silmeden cik)'
        $mode = Read-Host 'Seciminiz [1/2/3]'
    }

    if ($mode -eq '3') {
        Write-Info 'Onizleme secildi, hicbir dosya silinmedi.'
        exit 0
    }

    foreach ($c in $candidates) {
        # Guvenlik: hedef mutlaka proje koku icinde olmali
        $resolvedRoot = (Resolve-Path $script:ProjectRoot).Path
        $resolvedTarget = (Resolve-Path $c.full).Path
        if (-not $resolvedTarget.StartsWith($resolvedRoot, [System.StringComparison]::OrdinalIgnoreCase) -or $resolvedTarget -eq $resolvedRoot) {
            Write-Warn "Guvenlik nedeniyle atlandi: $($c.path)"
            continue
        }

        $shouldDelete = $true
        if ($mode -eq '2' -or $c.modified) {
            $q = if ($c.modified) { "$($c.path) kurulumdan sonra degistirilmis. Yine de silinsin mi?" } else { "$($c.path) silinsin mi?" }
            $shouldDelete = Confirm-UserAction -Question $q -AutoYes:$false
        }

        if ($shouldDelete) {
            Remove-Item -Path $resolvedTarget -Recurse -Force
            Write-Ok "Silindi: $($c.path)"
        } else {
            Write-Info "Korundu: $($c.path)"
        }
    }

    if ((Test-Path $script:ManifestFile) -and (Confirm-UserAction -Question 'Kurulum manifesti (.install-manifest.json) temizlensin mi?' -AutoYes:$Yes)) {
        Remove-Item $script:ManifestFile -Force
    }

    Write-Ok 'Kaldirma islemi tamamlandi. Kullanici dosyalari korundu.'
} finally {
    Exit-ProcessLock
}
