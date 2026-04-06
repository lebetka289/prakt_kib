@echo off
chcp 65001 >nul
cd /d "%~dp0"

echo.
echo === KiberOne Laravel — Docker ===
echo.

where docker >nul 2>&1
if errorlevel 1 (
    echo [Ошибка] Установите Docker Desktop и дождитесь статуса «Running».
    pause
    exit /b 1
)

docker compose version >nul 2>&1
if errorlevel 1 (
    echo [Ошибка] Нужен Docker Compose v2.
    pause
    exit /b 1
)

echo Запуск контейнеров (без ожидания health — терминал не висит минутами^)...
docker compose up -d --build
if errorlevel 1 (
    echo.
    echo [Ошибка] docker compose up. Смотрите лог выше.
    pause
    exit /b 1
)

echo.
echo Контейнеры подняты. Сайт обычно готов через 15-40 с; при первом запуске — +сид БД один раз.
echo Если белый экран — подождите и обновите страницу. Логи: docker compose logs -f app
echo.
echo   URL:     http://localhost:8080
echo   Демо:   +79990000001 / password (после первого сида; иначе: docker compose exec app php artisan db:seed --force)
echo   Стоп:   stop.bat
echo.

start "" "http://localhost:8080"
pause
