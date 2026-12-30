[CmdletBinding()]
param(
    [string]$OutputDirectory = "dist",
    [string]$Version = "0.10.0"
)

$ErrorActionPreference = 'Stop'
$moduleRoot = Resolve-Path (Join-Path $PSScriptRoot '..')
$outputRoot = Resolve-Path (Join-Path $PSScriptRoot '..\..\..\..')
$outputRoot = Join-Path $outputRoot $OutputDirectory
New-Item -ItemType Directory -Force -Path $outputRoot | Out-Null

$descriptor = Join-Path $moduleRoot 'core\modules\modLetsfixTickets.class.php'
if (-not (Test-Path $descriptor)) {
    throw "Missing module descriptor: $descriptor"
}

throw 'Artifact generation is intentionally blocked until live staging validation and owner Go/No-Go approval are complete.'
