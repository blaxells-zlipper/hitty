param([switch]$IncludeWiredCore)
$ErrorActionPreference = 'Stop'
$root = Split-Path $PSScriptRoot -Parent
$plugin = Join-Path $root 'emulator-volt-bridge'
$core = Join-Path $root 'Pack Habboworld/Arcturus EMU 3.5.4 FR 2025/Habbo-3.5.4-jar-with-dependencies.jar'
$output = Join-Path $root '.local-hotel/build/volt-bridge'
$classes = Join-Path $output ([Guid]::NewGuid().ToString('N'))
New-Item -ItemType Directory -Path $classes -Force | Out-Null
$sources = @(Get-ChildItem -LiteralPath (Join-Path $plugin 'src/com/hitty/volt') -Filter '*.java' | ForEach-Object FullName)
& javac --release 17 -encoding UTF-8 -cp $core -d $classes @sources
if ($LASTEXITCODE) { throw 'Falló la compilación del puente de Volt.' }
$target = Join-Path $output 'HittyVoltBridge.jar'
& jar cf $target -C $classes . -C $plugin plugin.json -C $plugin definitions.json
if ($LASTEXITCODE) { throw 'Falló el empaquetado del puente de Volt.' }
Write-Output $target
if ($IncludeWiredCore) {
    $native = Join-Path $plugin 'native/com/hitty/wired/OrderedWired.java'
    $patch = Join-Path $PSScriptRoot 'PatchWiredOrder.java'
    $package = Join-Path $output 'HittyWiredCore.jar'
    $asm = 'java.base/jdk.internal.org.objectweb.asm=ALL-UNNAMED'
    & javac --release 17 -encoding UTF-8 -cp $core -d $classes $native
    if ($LASTEXITCODE) { throw 'Falló la compilación de la cola WIRED.' }
    & javac --add-exports $asm -encoding UTF-8 -d $classes $patch
    if ($LASTEXITCODE) { throw 'Falló la compilación de la adaptación WIRED.' }
    & java --add-exports $asm -cp "$classes;$core" PatchWiredOrder $core $package $classes
    if ($LASTEXITCODE) { throw 'Falló el empaquetado del emulador con la cola WIRED.' }
    Write-Output $package
}
