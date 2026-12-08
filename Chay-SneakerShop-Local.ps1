[CmdletBinding()]
param(
    [ValidateRange(1024, 65535)]
    [int]$Port = 8180,
    [switch]$Check
)

$ErrorActionPreference = 'Stop'
$root = $PSScriptRoot
$artisan = Join-Path $root 'artisan'

if (!(Test-Path -LiteralPath $artisan -PathType Leaf) -or
    !(Test-Path -LiteralPath (Join-Path $root 'vendor\autoload.php') -PathType Leaf) -or
    !(Test-Path -LiteralPath (Join-Path $root '.env') -PathType Leaf)) {
    throw 'Khong tim thay artisan, thu vien Composer hoac .env trong thu muc du an.'
}

$php = (Get-Command php.exe -ErrorAction SilentlyContinue).Source
if (!$php) {
    $php = Get-ChildItem 'C:\laragon\bin\php' -Directory -ErrorAction SilentlyContinue |
        ForEach-Object { Join-Path $_.FullName 'php.exe' } |
        Where-Object { Test-Path -LiteralPath $_ -PathType Leaf } |
        Select-Object -First 1
}
if (!$php) { throw 'Khong tim thay PHP. Hay mo Terminal trong Laragon va chay lai.' }

$url = "http://127.0.0.1:$Port"
$probe = [Net.Sockets.TcpListener]::new([Net.IPAddress]::Loopback, $Port)
try { $probe.Start() }
catch { throw "Cong $Port khong kha dung. Thu chay lai voi -Port 8181." }
finally { $probe.Stop() }

Write-Host "SneakerShop: $url"
Write-Host 'Script khong sua .env, khong tat IIS va khong chay migration.'
if ($Check) { return }

$previousUrl = $env:APP_URL
Push-Location -LiteralPath $root
try {
    $env:APP_URL = $url
    & $php $artisan serve '--host=127.0.0.1' "--port=$Port" '--tries=1'
    if ($LASTEXITCODE -ne 0) { throw "Laravel server ket thuc voi ma $LASTEXITCODE." }
}
finally {
    $env:APP_URL = $previousUrl
    Pop-Location
}