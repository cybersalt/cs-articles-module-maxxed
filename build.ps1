# Build script for cs-articles-module-maxxed (plg_system_csarticlesmodulemaxxed).
#
#   .\build.ps1            test build:    plg_system_csarticlesmodulemaxxed_v<version>_<yyyyMMdd>_<HHmm>.zip
#   .\build.ps1 -Release   release build: plg_system_csarticlesmodulemaxxed_v<version>.zip
#
# Writes integrity.json (Joomla-Brain tools/integrity) before zipping, so the
# plugin's File check knows what it shipped. Never overwrites an existing zip:
# a released zip in the repo root stays as it is.
#
# Zips are built with 7-Zip because PowerShell's Compress-Archive omits
# directory entries, which breaks Joomla's installer.

param(
    [switch]$Release,
    [string]$OutDir = ''
)

$ErrorActionPreference = 'Stop'

$root     = Split-Path -Parent $MyInvocation.MyCommand.Path
$manifest = Join-Path $root 'csarticlesmodulemaxxed.xml'
$sevenZip = 'C:\Program Files\7-Zip\7z.exe'

if (-not (Test-Path $sevenZip)) {
    throw "7-Zip not found at $sevenZip."
}

if (-not $OutDir) { $OutDir = $root }
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null

if ((Get-Content $manifest -Raw) -notmatch '<version>([^<]+)</version>') {
    throw "Could not read <version> from $manifest"
}
$version = $matches[1]

# Shipped content (same list as the CI zip).
$items = @(
    'csarticlesmodulemaxxed.xml', 'script.php', 'integrity.json',
    'services', 'src', 'forms', 'language', 'media',
    'CHANGELOG.md', 'CHANGELOG.html', 'LICENSE', 'NOTICE'
)

# A UTF-8 BOM in front of <?php or in an .ini breaks Joomla.
$bom = @()
foreach ($dir in 'services', 'src', 'forms', 'language') {
    Get-ChildItem -Path (Join-Path $root $dir) -Recurse -File -Include '*.php', '*.xml', '*.ini' | ForEach-Object {
        $head = [IO.File]::ReadAllBytes($_.FullName) | Select-Object -First 3
        if ($head.Count -ge 3 -and $head[0] -eq 0xEF -and $head[1] -eq 0xBB -and $head[2] -eq 0xBF) { $bom += $_.FullName }
    }
}
if ($bom) {
    $bom | ForEach-Object { Write-Host "BOM: $_" -ForegroundColor Red }
    throw 'Strip the UTF-8 BOM and build again.'
}

# Integrity list, right before zipping.
$integrityTool = @(
    (Join-Path $root '.joomla-brain\tools\integrity\New-IntegrityList.ps1'),
    (Join-Path (Split-Path $root -Parent) 'Joomla-Brain\tools\integrity\New-IntegrityList.ps1')
) | Where-Object { Test-Path $_ } | Select-Object -First 1
if (-not $integrityTool) { throw 'Joomla-Brain tools/integrity not found (git submodule update --init).' }

& $integrityTool -ExtensionDir $root -Manifest $manifest

$name = if ($Release) {
    "plg_system_csarticlesmodulemaxxed_v$version.zip"
} else {
    "plg_system_csarticlesmodulemaxxed_v${version}_$(Get-Date -Format 'yyyyMMdd_HHmm').zip"
}
$zip = Join-Path $OutDir $name

if (Test-Path $zip) {
    throw "$zip already exists. Not overwriting it."
}

Push-Location $root
try {
    & $sevenZip a -tzip -mx=9 $zip @items | Out-Null
    if ($LASTEXITCODE -ne 0) { throw "7-Zip failed ($LASTEXITCODE)." }
} finally {
    Pop-Location
}

$hash = (Get-FileHash $zip -Algorithm SHA256).Hash.ToLowerInvariant()
Write-Host "Built $zip"
Write-Host "  $((Get-Item $zip).Length) bytes, sha256 $hash"
