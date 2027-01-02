[CmdletBinding()]
param(
    [string]$OutputDirectory = "dist/staging",
    [string]$Version = "0.7.1",
    [switch]$StagingCandidate,
    [switch]$OwnerAuthorized
)

$ErrorActionPreference = 'Stop'
$moduleRoot = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path
$repoRoot = (Resolve-Path (Join-Path $PSScriptRoot '..\..\..\..')).Path

if (-not $StagingCandidate -or -not $OwnerAuthorized) {
    throw 'ZIP creation requires -StagingCandidate and explicit -OwnerAuthorized approval.'
}
if ($Version -notmatch '^\d+\.\d+\.\d+$') {
    throw "Invalid package version: $Version"
}

$outputRoot = Join-Path $repoRoot $OutputDirectory
New-Item -ItemType Directory -Force -Path $outputRoot | Out-Null

$descriptor = Join-Path $moduleRoot 'core\modules\modLetsfixTickets.class.php'
if (-not (Test-Path $descriptor)) {
    throw "Missing module descriptor: $descriptor"
}

$manifestFile = Join-Path $moduleRoot 'build\makepack-letsfixtickets.conf'
if (-not (Test-Path $manifestFile)) {
    throw "Missing package manifest: $manifestFile"
}

$entries = @(Get-Content -LiteralPath $manifestFile | ForEach-Object { $_.Trim() } | Where-Object { $_ -and -not $_.StartsWith('#') })
$requiredFiles = @('core/modules/modLetsfixTickets.class.php', 'class/letsfixticketsextrafields.class.php', 'lib/letsfixtickets.lib.php', 'sql/llx_letsfixtickets_mapping.sql', 'sql/llx_letsfixtickets_mapping.key.sql')
$requiredDirectories = @('admin/', 'class/', 'sql/', 'langs/', 'lib/', 'docs/')
foreach ($required in $requiredFiles) {
    if ($entries -notcontains $required) {
        throw "Package manifest is missing required file: $required"
    }
}
foreach ($required in $requiredDirectories) {
    if ($entries -notcontains $required) {
        throw "Package manifest is missing required directory: $required"
    }
}

$workRoot = Join-Path ([System.IO.Path]::GetTempPath()) ("letsfixtickets-package-" + [guid]::NewGuid().ToString('N'))
$packageRoot = Join-Path $workRoot 'letsfixtickets'
$zipPath = Join-Path $outputRoot ("letsfixtickets-$Version.zip")
New-Item -ItemType Directory -Force -Path $packageRoot | Out-Null

try {
    foreach ($entry in $entries) {
        $relativePath = $entry.Replace('/', '\')
        if ([System.IO.Path]::IsPathRooted($relativePath) -or $relativePath -match '(^|\\)\.\.($|\\)') {
            throw "Unsafe package path: $entry"
        }

        $sourcePath = Join-Path $moduleRoot $relativePath
        $targetPath = Join-Path $packageRoot $relativePath
        if ($entry.EndsWith('/')) {
            if (-not (Test-Path -LiteralPath $sourcePath -PathType Container)) {
                throw "Missing package directory: $entry"
            }
            $reparsePoint = Get-ChildItem -LiteralPath $sourcePath -Force -Recurse | Where-Object { $_.Attributes -band [System.IO.FileAttributes]::ReparsePoint } | Select-Object -First 1
            if ($reparsePoint) {
                throw "Reparse point is not allowed in package path: $entry"
            }
            New-Item -ItemType Directory -Force -Path $targetPath | Out-Null
            Get-ChildItem -LiteralPath $sourcePath -Force | Copy-Item -Destination $targetPath -Recurse -Force
        } else {
            if (-not (Test-Path -LiteralPath $sourcePath -PathType Leaf)) {
                throw "Missing package file: $entry"
            }
            if ((Get-Item -LiteralPath $sourcePath).Attributes -band [System.IO.FileAttributes]::ReparsePoint) {
                throw "Reparse point is not allowed in package path: $entry"
            }
            New-Item -ItemType Directory -Force -Path (Split-Path -Parent $targetPath) | Out-Null
            Copy-Item -LiteralPath $sourcePath -Destination $targetPath -Force
        }
    }

    if (Test-Path -LiteralPath $zipPath) {
        Remove-Item -LiteralPath $zipPath -Force
    }
    # Compress-Archive in Windows PowerShell 5.1 writes backslash entry names, which Dolibarr on Linux rejects.
    Add-Type -AssemblyName System.IO.Compression
    Add-Type -AssemblyName System.IO.Compression.FileSystem
    $zipStream = [System.IO.File]::Open($zipPath, [System.IO.FileMode]::Create)
    $zipWriter = New-Object System.IO.Compression.ZipArchive($zipStream, [System.IO.Compression.ZipArchiveMode]::Create)
    try {
        Get-ChildItem -LiteralPath $packageRoot -File -Recurse | Sort-Object FullName | ForEach-Object {
            $entryName = 'letsfixtickets/' + $_.FullName.Substring($packageRoot.Length + 1).Replace('\', '/')
            [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zipWriter, $_.FullName, $entryName, [System.IO.Compression.CompressionLevel]::Optimal)
        }
    } finally {
        $zipWriter.Dispose()
        $zipStream.Dispose()
    }

    $archive = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
    try {
        if (@($archive.Entries | Where-Object { $_.FullName.Contains('\') }).Count -gt 0) {
            throw 'Built ZIP contains backslash entry names.'
        }
        $archivePaths = @($archive.Entries | ForEach-Object { $_.FullName.Replace('\', '/').TrimStart('/') })
        foreach ($required in @('letsfixtickets/core/modules/modLetsfixTickets.class.php', 'letsfixtickets/class/letsfixticketsextrafields.class.php', 'letsfixtickets/lib/letsfixtickets.lib.php', 'letsfixtickets/sql/llx_letsfixtickets_mapping.sql', 'letsfixtickets/sql/llx_letsfixtickets_mapping.key.sql')) {
            if ($archivePaths -notcontains $required) {
                throw "Built ZIP is missing required entry: $required"
            }
        }
        if (@($archive.Entries | Where-Object { $_.FullName.Replace('\', '/').TrimStart('/') -notmatch '^letsfixtickets/' }).Count -gt 0) {
            throw 'Built ZIP contains entries outside the letsfixtickets/ root.'
        }
    } finally {
        $archive.Dispose()
    }

    $fileManifest = @{}
    Get-ChildItem -LiteralPath $packageRoot -File -Recurse | Sort-Object FullName | ForEach-Object {
        $relative = $_.FullName.Substring($packageRoot.Length + 1).Replace('\', '/')
        $fileManifest[$relative] = @{
            sha256 = (Get-FileHash -LiteralPath $_.FullName -Algorithm SHA256).Hash.ToLowerInvariant()
            size = $_.Length
        }
    }
    $zipHash = (Get-FileHash -LiteralPath $zipPath -Algorithm SHA256).Hash.ToLowerInvariant()
    $buildManifest = @{
        package = 'letsfixtickets'
        version = $Version
        type = 'staging-candidate'
        zip = (Split-Path -Leaf $zipPath)
        zip_sha256 = $zipHash
        files = $fileManifest
    }
    $manifestPath = "$zipPath.manifest.json"
    [System.IO.File]::WriteAllText($manifestPath, ($buildManifest | ConvertTo-Json -Depth 6), [System.Text.UTF8Encoding]::new($false))

    Write-Output "Staging candidate: $zipPath"
    Write-Output "SHA-256: $zipHash"
    Write-Output "Manifest: $manifestPath"
} finally {
    if (Test-Path -LiteralPath $workRoot) {
        Remove-Item -LiteralPath $workRoot -Recurse -Force
    }
}
