$ErrorActionPreference='Stop'
. "$PSScriptRoot\env.ps1"
$qaPhp=(Get-Command php).Source
$qaProcess=Start-Process -FilePath $qaPhp -ArgumentList 'artisan','reverb:start','--host=127.0.0.1','--port=8092' -WindowStyle Hidden -PassThru -RedirectStandardOutput "$PSScriptRoot\evidence\reverb.log" -RedirectStandardError "$PSScriptRoot\evidence\reverb-error.log"
$qaProcess.Id | Set-Content "$PSScriptRoot\reverb.pid"
Write-Output 'Started isolated Reverb server on port 8092.'
