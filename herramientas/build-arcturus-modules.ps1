param(
    [Parameter(Mandatory)][string]$ArcturusJar,
    [Parameter(Mandatory)][string]$OutputDirectory
)

$ErrorActionPreference = 'Stop'
$plugins = Join-Path $PSScriptRoot '../emulador/plugins'
$core = (Resolve-Path -LiteralPath $ArcturusJar).Path
$output = $ExecutionContext.SessionState.Path.GetUnresolvedProviderPathFromPSPath($OutputDirectory)

foreach ($game in 'lido','battle-ball') {
    & (Join-Path $plugins "$game/build.ps1") -ArcturusJar $core -OutputDirectory $output
}
$modules = [ordered]@{
    'chat-modulos' = 'HittyModuleChat'
    'recompensas' = 'HittyRewardTrack'
    'emoticonos' = 'HittyEmoticons'
    'wired-recompensas-emoticonos' = 'HittyVoltBridge'
}
foreach ($entry in $modules.GetEnumerator()) {
    $root = Join-Path $plugins $entry.Key
    $classes = Join-Path $output ('classes-' + [Guid]::NewGuid().ToString('N'))
    New-Item -ItemType Directory -Force $classes | Out-Null
    $sources = @(Get-ChildItem -LiteralPath (Join-Path $root 'src') -Filter '*.java' -Recurse -File | Select-Object -ExpandProperty FullName)
    & javac --release 17 -encoding UTF-8 -cp $core -d $classes @sources
    if ($LASTEXITCODE) { throw "Fallo al compilar $($entry.Value)." }
    $jar = Join-Path $output "$($entry.Value).jar"
    $resources = @()
    if (Test-Path -LiteralPath (Join-Path $root 'definitions.json')) {
        $resources = @('-C',$root,'definitions.json')
    }
    & jar cf $jar -C $classes . -C $root plugin.json @resources
    if ($LASTEXITCODE) { throw "Fallo al empacar $($entry.Value)." }
    Write-Output $jar
}
