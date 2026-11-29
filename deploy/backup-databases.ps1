# Nightly backup of the shop, POS and OSPOS databases plus uploaded images.
# Run by the scheduled task \OmaniShop\NightlyBackup (see install-backup-task.ps1).
#
# - Dumps each database with mysqldump --single-transaction (no downtime).
# - Zips the dumps and upload folders into one file per night.
# - Keeps 14 nights locally and copies each zip to OneDrive (off-machine copy).
# - Writes a log next to the backups; a failed database makes the run exit 1.
#
# Restore one database:  unzip, then
#   mysql -u root -p <database> < <database>.sql

param(
    [string]$BackupRoot = 'F:\backups\aleiz',
    [string]$OffsiteRoot = 'C:\Users\Dell\OneDrive\Backups\aleiz',
    [int]$KeepDays = 14
)

$mysqlBin = 'D:\xampp\mysql\bin'
$credentials = 'D:\xampp\secrets\backup.cnf'
$stamp = Get-Date -Format 'yyyy-MM-dd_HHmm'
$work = Join-Path $BackupRoot "work-$stamp"
$zip = Join-Path $BackupRoot "aleiz-backup-$stamp.zip"
$log = Join-Path $BackupRoot 'backup.log'
$failed = @()

New-Item -ItemType Directory -Force -Path $work | Out-Null
function Write-Log([string]$Message) {
    $line = "$(Get-Date -Format 's') $Message"
    Add-Content -Path $log -Value $line -Encoding utf8
    Write-Output $line
}

# The live databases: shop, POS (main + every store) and OSPOS.
$query = "SELECT schema_name FROM information_schema.schemata WHERE schema_name IN ('omani_shop','dev_ishtiak_db','ospos_db') OR schema_name LIKE 'dev\\_ishtiak\\_store\\_%' ORDER BY 1"
$listing = cmd.exe /d /c "`"$mysqlBin\mysql.exe`" --defaults-extra-file=`"$credentials`" -N -e `"$query`" 2>&1"
$names = @($listing | Where-Object { $_ -match '^[a-z0-9_]+$' })
if ($LASTEXITCODE -ne 0 -or $names.Count -eq 0) { Write-Log "ERROR could not list databases: $($listing -join ' ')"; exit 1 }

foreach ($name in $names) {
    $out = Join-Path $work "$name.sql"
    # cmd handles the redirect so the dump is written byte-for-byte (UTF-8).
    cmd.exe /d /c "`"$mysqlBin\mysqldump.exe`" --defaults-extra-file=`"$credentials`" --single-transaction --routines --triggers --events --default-character-set=utf8mb4 --databases $name > `"$out`" 2> `"$out.err`""
    if ($LASTEXITCODE -ne 0 -or (Get-Item $out).Length -lt 1000) {
        $failed += $name
        Write-Log "ERROR dump failed for ${name}: $(Get-Content "$out.err" -Raw)"
    }
    Remove-Item "$out.err" -ErrorAction SilentlyContinue
}

# Uploaded product photos, logos and POS uploads.
$uploads = @{
    'shop-storage' = 'D:\xampp\htdocs\omani-shop\api\storage\app\public'
    'pos-uploads' = 'D:\xampp\htdocs\dev-ishtiak\public\uploads'
}
foreach ($key in $uploads.Keys) {
    if (Test-Path $uploads[$key]) {
        Copy-Item $uploads[$key] (Join-Path $work "files\$key") -Recurse -Force
    }
}

Compress-Archive -Path "$work\*" -DestinationPath $zip -CompressionLevel Optimal -Force
Remove-Item $work -Recurse -Force
$sizeMb = [math]::Round((Get-Item $zip).Length / 1MB, 2)
Write-Log "OK $zip ($sizeMb MB, $($names.Count) databases, $($failed.Count) failed)"

if ($OffsiteRoot) {
    try {
        New-Item -ItemType Directory -Force -Path $OffsiteRoot | Out-Null
        Copy-Item $zip $OffsiteRoot -Force
        Get-ChildItem $OffsiteRoot -Filter 'aleiz-backup-*.zip' |
            Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } | Remove-Item -Force
        Write-Log "OK copied to $OffsiteRoot"
    } catch {
        Write-Log "WARN offsite copy failed: $_"
    }
}

Get-ChildItem $BackupRoot -Filter 'aleiz-backup-*.zip' |
    Where-Object { $_.LastWriteTime -lt (Get-Date).AddDays(-$KeepDays) } | Remove-Item -Force

if ($failed.Count -gt 0) { exit 1 }
