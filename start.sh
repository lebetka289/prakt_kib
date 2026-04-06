#!/usr/bin/env sh
# macOS / Linux / Git Bash: chmod +x start.sh && ./start.sh
set -e
cd "$(dirname "$0")"

echo ""
echo "=== KiberOne Laravel — Docker ==="
echo ""

command -v docker >/dev/null 2>&1 || { echo "Установите Docker"; exit 1; }

docker compose up -d --build

echo ""
echo "Готово: http://localhost:8080"
echo "Демо: родитель +79990000001 / password"
echo ""
