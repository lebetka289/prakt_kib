@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo Останавливаю контейнеры KiberOne...
docker compose down

if errorlevel 1 (
    echo [Ошибка] Проверьте, что Docker запущен.
    pause
    exit /b 1
)

echo Готово.
pause
