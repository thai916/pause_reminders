<#
  Builds the installable ZIP: dist/pause_reminders-<version>.zip

  The archive contains only modules/addons/pause_reminders/** (plus a copy of
  the LICENSE inside the module folder). Entry names use forward slashes.

  Usage:  powershell -ExecutionPolicy Bypass -File tools/build-package.ps1

  Copyright (C) 2026 Yak Brains
  SPDX-License-Identifier: AGPL-3.0-only
#>
$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression
Add-Type -AssemblyName System.IO.Compression.FileSystem

$root = Split-Path -Parent $PSScriptRoot
$module = Join-Path $root 'modules/addons/pause_reminders'
$versionLine = Select-String -Path (Join-Path $module 'lib/Support.php') -Pattern "const VERSION = '([^']+)'"
$version = $versionLine.Matches[0].Groups[1].Value
$dist = Join-Path $root 'dist'
New-Item -ItemType Directory -Force -Path $dist | Out-Null
$zipPath = Join-Path $dist ("pause_reminders-$version.zip")
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }

$zip = [System.IO.Compression.ZipFile]::Open($zipPath, 'Create')
try {
    $files = Get-ChildItem -Path $module -Recurse -File | Sort-Object FullName
    foreach ($file in $files) {
        $relative = $file.FullName.Substring($root.Length).TrimStart('\', '/').Replace('\', '/')
        [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $file.FullName, $relative, 'Optimal')
    }
    $license = Join-Path $root 'LICENSE'
    [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile($zip, $license, 'modules/addons/pause_reminders/LICENSE', 'Optimal')
} finally {
    $zip.Dispose()
}
Write-Host "Created $zipPath"
$check = [System.IO.Compression.ZipFile]::OpenRead($zipPath)
try { $check.Entries | ForEach-Object { $_.FullName } } finally { $check.Dispose() }
