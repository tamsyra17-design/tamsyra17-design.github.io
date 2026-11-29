# Starts the production stack for https://aleiz.qzz.io
# - Laravel API on http://127.0.0.1:8010  (api.aleiz.qzz.io)
# - Next.js web on http://127.0.0.1:3000  (aleiz.qzz.io)
# The Cloudflare Tunnel service (Cloudflared agent) forwards both hostnames.

$root = Split-Path $PSScriptRoot -Parent

function Test-Port([int]$Port) {
    return [bool](Get-NetTCPConnection -LocalPort $Port -State Listen -ErrorAction SilentlyContinue)
}

if (-not (Test-Port 8010)) {
    Start-Process -FilePath "D:\xampp\php\php.exe" `
        -ArgumentList "artisan", "serve", "--host=127.0.0.1", "--port=8010" `
        -WorkingDirectory "$root\api" -WindowStyle Hidden
}

if (-not (Test-Port 3000)) {
    $env:NEXT_PUBLIC_API_URL = "https://api.aleiz.qzz.io"
    $env:NEXT_PUBLIC_SITE_URL = "https://aleiz.qzz.io"
    Start-Process -FilePath "C:\Program Files\nodejs\npm.cmd" `
        -ArgumentList "start" `
        -WorkingDirectory "$root\web" -WindowStyle Hidden
}
