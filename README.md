# Hitty

Este pack combina el MMORPG con el juego clasico, sencillo de instalar y probar.

## Características

- Catálogo actualizado, Habbicons, Recompensas y Wired 2.0.
- Mundo abierto, combate, poderes, atuendos, monturas y compañeros.
- SnowStorm, Battle Ball y Lido Diving.

## Qué usa

Arcturus 3.5.4, Nitro, PHP y MySQL.

## Instalación

En Windows, prepara Java 21, MySQL 8 y PHP 8.2 o superior con PDO MySQL, Fileinfo, Sockets y cURL. Agrega PHP y MySQL al PATH. Abre PowerShell en la carpeta donde quieres instalar Hitty y ejecuta el comando siguiente.

```powershell
$instalador = Join-Path $env:TEMP 'instalar-hitty.ps1'; Invoke-WebRequest -UseBasicParsing -ErrorAction Stop 'https://github.com/blaxells-zlipper/hitty/releases/download/web-v2/instalar-hitty.ps1' -OutFile $instalador; powershell.exe -NoProfile -ExecutionPolicy Bypass -File $instalador
```

El instalador descarga el juego y sus recursos, crea la base inicial y arranca Hitty. Cuando termine, abre [Hitty](http://127.0.0.1:18120/).
