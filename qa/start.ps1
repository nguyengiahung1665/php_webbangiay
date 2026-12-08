$ErrorActionPreference='Stop'
. "$PSScriptRoot\env.ps1"
if ($env:DB_DATABASE -ne 'sneakershop_qa' -or $env:DB_PORT -ne '3307') { throw 'Unsafe QA database' }
switch ($args[0]) {
    'build' { node "$PSScriptRoot\build.mjs"; exit $LASTEXITCODE }
    'seed' { php "$PSScriptRoot\seed.php"; exit $LASTEXITCODE }
    'serve' {
        $php = (Get-Command php).Source
        $workers = @(
            @{name='http'; arguments=@('-S','127.0.0.1:8091','-t','public','qa/router.php')},
            @{name='http2'; arguments=@('-S','127.0.0.1:8093','-t','public','qa/router.php')},
            @{name='reverb'; arguments=@('artisan','reverb:start','--host=127.0.0.1','--port=8092')}
        )
        foreach ($worker in $workers) {
            $process = Start-Process -FilePath $php -ArgumentList $worker.arguments -WindowStyle Hidden -PassThru -RedirectStandardOutput "$PSScriptRoot\evidence\$($worker.name).log" -RedirectStandardError "$PSScriptRoot\evidence\$($worker.name)-error.log"
            $process.Id | Set-Content "$PSScriptRoot\$($worker.name).pid"
        }
        $process = Start-Process -FilePath 'C:\laragon\bin\mailpit\1.22.3\mailpit.exe' -ArgumentList '--listen=127.0.0.1:8026','--smtp=127.0.0.1:1026','--database=qa/mailpit.db' -WindowStyle Hidden -PassThru -RedirectStandardOutput "$PSScriptRoot\evidence\mailpit.log" -RedirectStandardError "$PSScriptRoot\evidence\mailpit-error.log"
        $process.Id | Set-Content "$PSScriptRoot\mailpit.pid"
        Write-Output 'QA HTTP 8091/8093; Reverb 8092; Mailpit 8026/1026 started. Queue worker intentionally stopped.'
    }
    'queue' { php artisan queue:work --stop-when-empty --tries=1 --timeout=30; exit $LASTEXITCODE }
    default { throw 'Use build, seed, serve or queue' }
}
