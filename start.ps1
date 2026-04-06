# Запуск стека KiberOne в Docker (аналог start.bat)
# При необходимости: Set-ExecutionPolicy -Scope CurrentUser RemoteSigned
param(
    [switch]$NoBrowser
)

$ErrorActionPreference = 'Stop'
Set-Location $PSScriptRoot

Write-Host ''
Write-Host '=== KiberOne Laravel — Docker ===' -ForegroundColor Cyan
Write-Host ''

if (-not (Get-Command docker -ErrorAction SilentlyContinue)) {
    Write-Host '[Ошибка] Docker не найден. Установите Docker Desktop.' -ForegroundColor Red
    exit 1
}

docker compose up -d --build

Write-Host ''
Write-Host 'Готово: http://localhost:8080' -ForegroundColor Green
Write-Host 'Демо: родитель +79990000001 / password' -ForegroundColor Gray
Write-Host 'Остановка: .\stop.bat или docker compose down' -ForegroundColor Gray
Write-Host ''

if (-not $NoBrowser) {
    Start-Process 'http://localhost:8080'
}
