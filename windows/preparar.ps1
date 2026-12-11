# Prepara el descarregador a Windows: baixa yt-dlp.exe i ffmpeg.exe a la carpeta bin\
# Torna'l a executar de tant en tant per actualitzar yt-dlp (YouTube canvia sovint).

$ErrorActionPreference = 'Stop'
$ProgressPreference = 'SilentlyContinue'   # fa que les descàrregues vagin molt més ràpid
[Net.ServicePointManager]::SecurityProtocol = [Net.SecurityProtocolType]::Tls12

$root = Split-Path -Parent $PSScriptRoot
$bin  = Join-Path $root 'bin'
New-Item -ItemType Directory -Force -Path $bin | Out-Null

try {
    Write-Host ''
    Write-Host '[1/2] Descarregant la darrera versió de yt-dlp...' -ForegroundColor Cyan
    $ytdlp = Join-Path $bin 'yt-dlp.exe'
    Invoke-WebRequest 'https://github.com/yt-dlp/yt-dlp/releases/latest/download/yt-dlp.exe' -OutFile "$ytdlp.new"
    Move-Item "$ytdlp.new" $ytdlp -Force
    Write-Host ('      yt-dlp ' + (& $ytdlp --version)) -ForegroundColor Green

    $ffmpeg = Join-Path $bin 'ffmpeg.exe'
    if (Test-Path $ffmpeg) {
        Write-Host '[2/2] ffmpeg ja hi és, no cal baixar-lo.' -ForegroundColor Green
    } else {
        Write-Host '[2/2] Descarregant ffmpeg (uns 200 MB, pot trigar una mica)...' -ForegroundColor Cyan
        $zip = Join-Path $env:TEMP 'ytdl-ffmpeg.zip'
        $tmp = Join-Path $env:TEMP 'ytdl-ffmpeg'
        Invoke-WebRequest 'https://github.com/yt-dlp/FFmpeg-Builds/releases/download/latest/ffmpeg-master-latest-win64-gpl.zip' -OutFile $zip
        if (Test-Path $tmp) { Remove-Item $tmp -Recurse -Force }
        Expand-Archive $zip -DestinationPath $tmp
        Get-ChildItem $tmp -Recurse -Include 'ffmpeg.exe', 'ffprobe.exe' | Copy-Item -Destination $bin -Force
        Remove-Item $zip, $tmp -Recurse -Force
        Write-Host '      ffmpeg instal·lat.' -ForegroundColor Green
    }

    Write-Host ''
    Write-Host 'Tot a punt! Obre XAMPP, engega Apache i ves a http://localhost/' -NoNewline -ForegroundColor Green
    Write-Host (Split-Path -Leaf $root) -ForegroundColor Green
} catch {
    Write-Host ''
    Write-Host ('ERROR: ' + $_.Exception.Message) -ForegroundColor Red
    Write-Host 'Comprova la connexió a Internet i torna-ho a provar.' -ForegroundColor Red
    exit 1
}
