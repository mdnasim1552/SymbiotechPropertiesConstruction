<#
  Builds a ready-to-publish copy of this site in a folder next to the project:

    premiumhomes-deploy\site-files.zip   all site files, without git data, wp-config.php,
                                         logs, backups and this deploy folder
    premiumhomes-deploy\database.sql     the local database, with every link already changed
                                         from the local address to the live one
    premiumhomes-deploy\wp-config.php    live-server config template (live address filled in)

  Run from anywhere (XAMPP's MySQL must be running):
    powershell -ExecutionPolicy Bypass -File C:\xampp\htdocs\premiumhomes\deploy\package.ps1

  To publish to a different address:
    ... package.ps1 -SiteUrl https://www.example.com

  Other options:
    -Database premiumhomes  -DbUser root  -DbPassword ""  -XamppDir C:\xampp  -OutDir <folder>
#>
param(
    [string]$SiteUrl    = 'http://www.symbiotechpropertiesandconstructionbd.wuaze.com',
    [string]$Database   = 'premiumhomes',
    [string]$DbUser     = 'root',
    [string]$DbPassword = '',
    [string]$XamppDir   = 'C:\xampp',
    [string]$OutDir     = ''
)

$ErrorActionPreference = 'Stop'
Add-Type -AssemblyName System.IO.Compression, System.IO.Compression.FileSystem

$SiteUrl = $SiteUrl.TrimEnd('/')
if ($SiteUrl -notmatch '^https?://[^/]+') { throw "-SiteUrl must start with http:// or https:// (got '$SiteUrl')" }

$root = (Resolve-Path (Join-Path $PSScriptRoot '..')).Path.TrimEnd('\')
if (-not $OutDir) { $OutDir = Join-Path (Split-Path -Parent $root) 'premiumhomes-deploy' }
New-Item -ItemType Directory -Force -Path $OutDir | Out-Null
$zipPath = Join-Path $OutDir 'site-files.zip'
$sqlPath = Join-Path $OutDir 'database.sql'

$mysql = Join-Path $XamppDir 'mysql\bin\mysql.exe'
$dump  = Join-Path $XamppDir 'mysql\bin\mysqldump.exe'
$php   = Join-Path $XamppDir 'php\php.exe'
foreach ($exe in @($mysql, $dump, $php)) {
    if (-not (Test-Path $exe)) { throw "$exe not found (use -XamppDir)" }
}
$auth = @("--user=$DbUser", '--default-character-set=utf8mb4')
if ($DbPassword) { $auth += "--password=$DbPassword" }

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

# 2. wp-config template with the live address filled in
$forceSsl = if ($SiteUrl.StartsWith('https://')) { 'true' } else { 'false' }
$config = (Get-Content -Raw -Encoding UTF8 (Join-Path $PSScriptRoot 'wp-config.production.php')).
    Replace('__SITE_URL__', $SiteUrl).Replace('__FORCE_SSL__', $forceSsl)
[System.IO.File]::WriteAllText((Join-Path $OutDir 'wp-config.php'), $config, (New-Object System.Text.UTF8Encoding $false))
Write-Host "  wp-config template -> $(Join-Path $OutDir 'wp-config.php')"

# 3. Database: copy it, change the address in the copy, export the copy
$localUrl = (& $mysql @auth --batch --skip-column-names `
    "--execute=SELECT option_value FROM wp_options WHERE option_name='siteurl'" $Database)
if ($LASTEXITCODE -ne 0 -or -not $localUrl) { throw "Could not read the site address from '$Database'. Is MySQL running?" }
$localUrl = "$localUrl".Trim().TrimEnd('/')
Write-Host "Exporting database '$Database' ($localUrl -> $SiteUrl) ..."

$tmpDb  = "${Database}_deploy_tmp"
$tmpSql = Join-Path $OutDir "$tmpDb.sql"
try {
    & $dump @auth --single-transaction --add-drop-table --routines --triggers "--result-file=$tmpSql" $Database
    if ($LASTEXITCODE -ne 0) { throw "mysqldump failed (exit $LASTEXITCODE). Is MySQL running?" }

    & $mysql @auth "--execute=DROP DATABASE IF EXISTS ``$tmpDb``; CREATE DATABASE ``$tmpDb`` CHARACTER SET utf8mb4"
    if ($LASTEXITCODE -ne 0) { throw 'Could not create the temporary database.' }
    & $mysql @auth "--execute=source $($tmpSql.Replace('\', '/'))" $tmpDb
    if ($LASTEXITCODE -ne 0) { throw 'Could not load the database copy.' }

    $srArgs = @((Join-Path $PSScriptRoot 'search-replace.php'), '--host=127.0.0.1', "--user=$DbUser",
                "--db=$tmpDb", "--from=$localUrl", "--to=$SiteUrl")
    if ($DbPassword) { $srArgs += "--pass=$DbPassword" }
    & $php @srArgs
    if ($LASTEXITCODE -ne 0) { throw 'Changing the site address failed (see above).' }

    & $dump @auth --single-transaction --add-drop-table --routines --triggers "--result-file=$sqlPath" $tmpDb
    if ($LASTEXITCODE -ne 0) { throw "mysqldump of the copy failed (exit $LASTEXITCODE)." }
}
finally {
    & $mysql @auth "--execute=DROP DATABASE IF EXISTS ``$tmpDb``"
    if (Test-Path $tmpSql) { Remove-Item $tmpSql -Force }
}
Write-Host ("  -> {0} ({1:N1} MB), links point to {2}" -f $sqlPath, ((Get-Item $sqlPath).Length / 1MB), $SiteUrl)

Write-Host ''
Write-Host "Done. To publish to $SiteUrl :"
Write-Host '  1. Upload site-files.zip to the site folder (htdocs / public_html) and extract it there.'
Write-Host '  2. In phpMyAdmin, open the site database, drop its tables, then import database.sql.'
Write-Host '  3. First time only: fill in the database details in wp-config.php and upload it.'
Write-Host '  4. Open the site in a private window. Nothing else to change.'
