# Registers \OmaniShop\NightlyBackup (runs backup-databases.ps1 at 02:30 every
# night as SYSTEM, logged in or not) and locks D:\xampp\secrets down to
# SYSTEM, Administrators and the current user. Run as Administrator.

# Fully qualified: the PC and the user are both called "Dell", and a bare
# name resolves to the computer account.
param([string]$User = "$env:USERDOMAIN\$env:USERNAME")

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole(
    [Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Write-Output 'Run this from PowerShell opened with "Run as administrator".'; exit 1 }

$script = Join-Path $PSScriptRoot 'backup-databases.ps1'
$action = New-ScheduledTaskAction -Execute 'powershell.exe' `
    -Argument "-NoProfile -ExecutionPolicy Bypass -File `"$script`""
$trigger = New-ScheduledTaskTrigger -Daily -At '02:30'
$settings = New-ScheduledTaskSettingsSet -StartWhenAvailable -ExecutionTimeLimit (New-TimeSpan -Hours 1) `
    -RestartCount 2 -RestartInterval (New-TimeSpan -Minutes 15) -MultipleInstances IgnoreNew
$principal = New-ScheduledTaskPrincipal -UserId 'SYSTEM' -LogonType ServiceAccount -RunLevel Highest
Register-ScheduledTask -TaskPath '\OmaniShop\' -TaskName 'NightlyBackup' -Action $action -Trigger $trigger `
    -Settings $settings -Principal $principal -Force | Out-Null
Write-Output 'Registered \OmaniShop\NightlyBackup (daily 02:30, SYSTEM)'

# Database passwords live here; nobody else on this PC needs to read them.
# Permissions are set on the folder only; files inherit them (/reset).
icacls 'D:\xampp\secrets' /inheritance:r /grant:r 'SYSTEM:(OI)(CI)F' 'Administrators:(OI)(CI)F' "${User}:(OI)(CI)F" | Out-Null
icacls 'D:\xampp\secrets\*' /reset | Out-Null
Write-Output 'Locked D:\xampp\secrets'
