<#
  Builds a deployment package of this site in a folder next to the project:

    premiumhomes-deploy\site-files.zip   all site files, without git data, wp-config.php,
                                         logs, backups and this deploy folder
    premiumhomes-deploy\database.sql     export of the local database
    premiumhomes-deploy\wp-config.php    live-server config template to fill in

  Run from anywhere (XAMPP's MySQL must be running):
    powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\premiumhomes\deploy\package.ps1

  Options:
    -Database premiumhomes  -DbUser root  -DbPassword ""  -MysqlBin C:\xampp\mysql\bin  -OutDir <folder>
#>
param(
    [string]$Database   = 'premiumhomes',
    [string]$DbUser     = 'root',
    [string]$DbPassword = '',
    [string]$MysqlBin   = 'C:\xampp\mysql\bin',
    [string]$OutDir     = ''
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem

$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path.TrimEnd('\')
if (-not $OutDir) { $OutDir = Join-Path (Split-Path -Parent $root) 'premiumhomes-deploy' }
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null
$zipPath = Join-Path $OutDir 'site-files.zip'
$sqlPath = Join-Path $OutDir 'database.sql'

# Paths are relative to the project root, with forward slashes.
function Test-Skip([string]$rel) {
    $top = @('.git/', 'deploy/', 'wp-content/cache/', 'wp-content/upgrade/', 'wp-content/upgrade-temp-backup/')
    foreach ($p in $top) { if ($rel.StartsWith($p)) { return $true } }
    if ($rel -in @('wp-config.php', '.gitignore')) { return $true }
    $name = [System.IO.Path]::GetFileName($rel)
    return ($name -like '*.log') -or ($name -like '*.bak') -or ($name -like '*.sql') -or ($name -in @('Thumbs.db', 'Desktop.ini', '.DS_Store'))
}

# 1. Files -> zip (forward-slash entry names, so it extracts correctly on Linux hosts)
Write-Host "Packing files from $root ..."
if (Test-Path $zipPath) { Remove-Item $zipPath -Force }
$zip = [System.IO.Compression.ZipFile]::Open($zipPath, [System.IO.Compression.ZipArchiveMode]::Create)
$count = 0
try {
    Get-ChildItem -LiteralPath $root -Recurse -File -Force | ForEach-Object {
        $rel = $_.FullName.Substring($root.Length + 1).Replace('\', '/')
        if (Test-Skip $rel) { return }
        [void][System.IO.Compression.ZipFileExtensions]::CreateEntryFromFile(
            $zip, $_.FullName, $rel, [System.IO.Compression.CompressionLevel]::Fastest)
        $count++
    }
}
finally { $zip.Dispose() }
Write-Host ("  {0} files -> {1} ({2:N0} MB)" -f $count, $zipPath, ((Get-Item $zipPath).Length / 1MB))

# wp-config template for the server
Copy-Item (Join-Path $PSScriptRoot 'wp-config.production.php') (Join-Path $OutDir 'wp-config.php') -Force
Write-Host "  wp-config template -> $(Join-Path $OutDir 'wp-config.php')"

# 2. Database -> .sql
$dump = Join-Path $MysqlBin 'mysqldump.exe'
if (-not (Test-Path $dump)) { throw "mysqldump.exe not found in $MysqlBin (use -MysqlBin)" }
Write-Host "Exporting database '$Database' ..."
$dumpArgs = @("--user=$DbUser", '--default-character-set=utf8mb4', '--single-transaction',
              '--add-drop-table', '--routines', '--triggers', "--result-file=$sqlPath", $Database)
if ($DbPassword) { $dumpArgs = @("--password=$DbPassword") + $dumpArgs }
& $dump @dumpArgs
if ($LASTEXITCODE -ne 0) { throw "mysqldump failed (exit $LASTEXITCODE). Is MySQL running?" }
Write-Host ("  -> {0} ({1:N1} MB)" -f $sqlPath, ((Get-Item $sqlPath).Length / 1MB))

Write-Host ''
Write-Host 'Done. On the server:'
Write-Host '  1. Extract site-files.zip into public_html (or the domain folder).'
Write-Host '  2. Create a database and import database.sql.'
Write-Host '  3. Fill in wp-config.php (database + fresh keys) and upload it to the site root.'
Write-Host '  4. Replace http://localhost:8080/premiumhomes with https://your-domain in the database'
Write-Host '     (Better Search Replace plugin, or: wp search-replace ... --all-tables).'
Write-Host '  5. Settings -> Permalinks -> Save.'
