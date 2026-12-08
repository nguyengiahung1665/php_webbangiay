$ErrorActionPreference='Stop'
. "$PSScriptRoot\env.ps1"
$qaRoot=(Resolve-Path "$PSScriptRoot\..").Path
$qaData=Join-Path $qaRoot 'qa\mysql-data'
$qaMySql='C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin'
if (-not [IO.Path]::GetFullPath($qaData).StartsWith($qaRoot+'\',[StringComparison]::OrdinalIgnoreCase)) { throw 'QA data outside workspace' }
New-Item -ItemType Directory -Path $qaData -Force | Out-Null
if (-not (Test-Path (Join-Path $qaData 'auto.cnf'))) {
    if (Get-ChildItem -LiteralPath $qaData -Force) { throw 'Nonempty uninitialized directory; inspect manually.' }
    $ErrorActionPreference='Continue'
    & "$qaMySql\mysqld.exe" '--no-defaults' '--initialize-insecure' '--basedir=C:/laragon/bin/mysql/mysql-8.4.3-winx64' "--datadir=$($qaData.Replace('\','/'))"
    if ($LASTEXITCODE -ne 0) { throw 'Initialization failed' }
    $ErrorActionPreference='Stop'
}
$ErrorActionPreference='Continue'
$qaOnline=& "$qaMySql\mysql.exe" '--user=root' '--host=127.0.0.1' '--port=3307' '--batch' '--raw' '--skip-column-names' '--execute=SELECT @@datadir;' 2>$null
if (-not $qaOnline) {
    Start-Process -FilePath "$qaMySql\mysqld.exe" -ArgumentList '--no-defaults','--basedir=C:/laragon/bin/mysql/mysql-8.4.3-winx64',"--datadir=$($qaData.Replace('\','/'))",'--port=3307','--bind-address=127.0.0.1','--mysqlx=OFF' -WindowStyle Hidden
    for ($qaAttempt=0;$qaAttempt -lt 20;$qaAttempt++) {
        Start-Sleep -Milliseconds 250
        $qaOnline=& "$qaMySql\mysql.exe" '--user=root' '--host=127.0.0.1' '--port=3307' '--batch' '--raw' '--skip-column-names' '--execute=SELECT @@datadir;' 2>$null
        if ($qaOnline) { break }
    }
}
if (-not $qaOnline -or $qaOnline.TrimEnd('\','/').Replace('/','\') -ne $qaData) { throw 'Port 3307 does not belong to this QA data directory.' }
$ErrorActionPreference='Stop'
& "$qaMySql\mysql.exe" '--user=root' '--host=127.0.0.1' '--port=3307' '--execute=CREATE DATABASE IF NOT EXISTS sneakershop_qa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;'
php artisan migrate --no-interaction
if ($LASTEXITCODE -ne 0) { throw 'Migration failed' }
php "$PSScriptRoot\seed.php"
