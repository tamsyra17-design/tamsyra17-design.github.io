# Closes inbound firewall holes for the web stack. Run as Administrator.
# - MySQL: no inbound at all (apps connect over localhost).
# - Apache and Node: no inbound on Public networks (cafes, hotspots).
#   Private (home/office LAN) stays open so shop devices on the LAN still work.
# Internet visitors are unaffected: they come in through the Cloudflare
# Tunnel, which is an outbound connection.

$targets = @(
    @{ Program = 'D:\xampp\mysql\bin\mysqld.exe'; Profiles = @('Public', 'Private', 'Domain', 'Any') },
    @{ Program = 'D:\xampp\apache\bin\httpd.exe'; Profiles = @('Public', 'Any') },
    @{ Program = 'C:\Program Files\nodejs\node.exe'; Profiles = @('Public', 'Any') }
)

foreach ($t in $targets) {
    Get-NetFirewallApplicationFilter |
        Where-Object { $_.Program -eq $t.Program } |
        Get-NetFirewallRule |
        Where-Object { $_.Direction -eq 'Inbound' -and $_.Action -eq 'Allow' -and $_.Enabled -eq 'True' } |
        Where-Object { $p = $_.Profile.ToString(); @($t.Profiles | Where-Object { $p -match $_ }).Count -gt 0 } |
        ForEach-Object {
            Disable-NetFirewallRule -Name $_.Name
            Write-Output "Disabled: $($_.DisplayName) [$($_.Profile)] $($t.Program)"
        }
}

# Belt and braces: block the database port from any other machine.
if (-not (Get-NetFirewallRule -DisplayName 'Block MySQL 3306 inbound' -ErrorAction SilentlyContinue)) {
    New-NetFirewallRule -DisplayName 'Block MySQL 3306 inbound' -Direction Inbound -Protocol TCP -LocalPort 3306 -RemoteAddress Any -Action Block | Out-Null
    Write-Output 'Added: Block MySQL 3306 inbound'
}
