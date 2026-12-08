$ErrorActionPreference='Stop'
$qaRoot=(Resolve-Path "$PSScriptRoot\..").Path
$qaPublic=Join-Path $qaRoot 'public\storage'
$qaStorage=(Resolve-Path (Join-Path $qaRoot 'storage\app\public')).Path
$qaBackup=Join-Path $qaRoot 'qa\baseline\public-storage'
if ((Get-Item -LiteralPath $qaPublic -Force).LinkType) { Write-Output 'Public storage is already linked.'; exit }
foreach ($qaTarget in @($qaPublic,$qaStorage,$qaBackup)) {
    if (-not [IO.Path]::GetFullPath($qaTarget).StartsWith($qaRoot+'\',[StringComparison]::OrdinalIgnoreCase)) { throw 'Target outside workspace' }
}
if (Test-Path -LiteralPath $qaBackup) { throw 'Backup already exists; inspect before retrying.' }
$qaInventory=@()
foreach ($qaFile in Get-ChildItem -LiteralPath $qaPublic -Recurse -File) {
    $qaRelative=$qaFile.FullName.Substring($qaPublic.Length+1)
    $qaDestination=Join-Path $qaStorage $qaRelative
    $qaHash=(Get-FileHash -LiteralPath $qaFile.FullName -Algorithm SHA256).Hash
    if (Test-Path -LiteralPath $qaDestination) {
        if ((Get-FileHash -LiteralPath $qaDestination -Algorithm SHA256).Hash -ne $qaHash) { throw "Conflicting file: $qaRelative" }
    } else {
        New-Item -ItemType Directory -Path (Split-Path $qaDestination -Parent) -Force | Out-Null
        Copy-Item -LiteralPath $qaFile.FullName -Destination $qaDestination
    }
    $qaInventory+=@{path=$qaRelative;sha256=$qaHash}
}
$qaInventory | ConvertTo-Json | Set-Content -Encoding UTF8 "$PSScriptRoot\evidence\public-storage-before.json"
# All resolved targets verified above; preserve the complete original directory.
Move-Item -LiteralPath $qaPublic -Destination $qaBackup
New-Item -ItemType Junction -Path $qaPublic -Target $qaStorage | Out-Null
Write-Output "Preserved $($qaInventory.Count) files and linked public/storage to storage/app/public."
