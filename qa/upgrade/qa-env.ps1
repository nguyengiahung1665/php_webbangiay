param([ValidateSet('http','phpunit')][string]$Target = 'http')
$ErrorActionPreference = 'Stop'
. "$PSScriptRoot/../env.ps1"
$qaMySql = 'C:/laragon/bin/mysql/mysql-8.4.3-winx64/bin/mysql.exe'
$qaData = (Resolve-Path -LiteralPath "$PSScriptRoot/../mysql-data").Path
$qaPath = & $qaMySql --no-defaults --no-login-paths --protocol=TCP '--host=127.0.0.1' '--port=3307' '--user=root' -N -B -r '--execute=SELECT @@datadir'
if ($LASTEXITCODE -ne 0 -or $qaPath.TrimEnd('\','/').Replace('/','\') -ne $qaData) { throw 'MySQL QA datadir could not be verified' }
$env:DB_DATABASE = "sneakershop_upgrade_$Target"
$env:DB_URL = 'null'
$env:DATABASE_URL = 'null'
$env:DB_SOCKET = 'null'
$env:GEMINI_API_KEY = 'null'
$env:MAIL_URL = 'null'
$env:MAIL_USERNAME = 'null'
$env:MAIL_PASSWORD = 'null'
$env:SNEAKERSHOP_UPGRADE_QA = '1'
$env:APP_URL = 'http://127.0.0.1:8191'
$qaRuntime = "qa/upgrade/evidence/runtime/$Target"
New-Item -ItemType Directory -Path "$qaRuntime/views" -Force | Out-Null
$env:APP_CONFIG_CACHE = "$qaRuntime/config-unused.php"
$env:APP_ROUTES_CACHE = "$qaRuntime/routes-unused.php"
$env:APP_SERVICES_CACHE = "$qaRuntime/services.php"
$env:APP_PACKAGES_CACHE = "$qaRuntime/packages.php"
$env:VIEW_COMPILED_PATH = (Resolve-Path -LiteralPath "$qaRuntime/views").Path
$env:SESSION_COOKIE = 'sneakershop_upgrade_session'
$env:MAIL_PORT = '1126'
$env:REVERB_PORT = '8192'
$env:REVERB_SERVER_PORT = '8192'
$env:VITE_REVERB_PORT = '8192'
if (Test-Path -LiteralPath $env:APP_CONFIG_CACHE) { throw 'Unexpected QA configuration cache' }
