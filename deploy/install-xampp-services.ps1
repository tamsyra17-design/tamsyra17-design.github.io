# Installs XAMPP Apache and MySQL as Windows services that start at boot
# (same as ticking "Svc" in the XAMPP Control Panel). Run as Administrator.
# The site and POS are down for a few seconds while the services take over.

$isAdmin = ([Security.Principal.WindowsPrincipal][Security.Principal.WindowsIdentity]::GetCurrent()).IsInRole(
    [Security.Principal.WindowsBuiltInRole]::Administrator)
if (-not $isAdmin) { Write-Output 'Run this from PowerShell opened with "Run as administrator".'; exit 1 }

# Native tools print normal progress on stderr; run them through cmd so
# Windows PowerShell does not treat that as an error.
function Invoke-Native([string]$CommandLine) {
    $output = cmd.exe /d /c "$CommandLine 2>&1"
    Write-Output $output
    if ($LASTEXITCODE -ne 0) { Write-Output "Exit code $LASTEXITCODE from: $CommandLine" }
}

# Stop the copies started from the Control Panel so the services can take the ports.
Get-Process httpd, mysqld -ErrorAction SilentlyContinue | Stop-Process -Force
Start-Sleep -Seconds 3

if (-not (Get-Service Apache2.4 -ErrorAction SilentlyContinue)) {
    Invoke-Native '"D:\xampp\apache\bin\httpd.exe" -k install -n "Apache2.4"'
}
if (-not (Get-Service mysql -ErrorAction SilentlyContinue)) {
    Invoke-Native '"D:\xampp\mysql\bin\mysqld.exe" --install mysql --defaults-file="D:\xampp\mysql\bin\my.ini"'
}

foreach ($name in 'mysql', 'Apache2.4') {
    if (-not (Get-Service $name -ErrorAction SilentlyContinue)) { Write-Output "Service $name was not installed."; continue }
    Set-Service $name -StartupType Automatic
    Invoke-Native "sc.exe failure $name reset= 86400 actions= restart/60000/restart/60000/restart/60000"
    try { Start-Service $name -ErrorAction Stop } catch { Write-Output "Could not start ${name}: $_" }
}

Get-Service mysql, Apache2.4 -ErrorAction SilentlyContinue | Format-Table Name, Status, StartType
