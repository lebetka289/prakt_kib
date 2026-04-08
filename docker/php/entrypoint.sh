#!/usr/bin/env sh
set -e

if [ -z "${APP_KEY}" ]; then
  echo "APP_KEY is empty, generating..."
  php artisan key:generate --force
fi

# Кэш пакетов уже собран при сборке образа; не удаляем и не делаем package:discover — это экономит 5–20 с на каждом старте.
# Если меняли vendor вручную: SKIP_PACKAGE_DISCOVER=0 и раскомментируйте блок ниже.
if [ "${SKIP_PACKAGE_DISCOVER:-1}" != "1" ]; then
  rm -f bootstrap/cache/packages.php bootstrap/cache/services.php
  php artisan package:discover --ansi --no-interaction
fi

mkdir -p storage/framework/views storage/framework/cache storage/framework/sessions storage/logs storage/app bootstrap/cache
mkdir -p /var/lib/nginx/tmp/client_body /var/log/nginx /run/nginx

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Ожидание БД через PDO (тот же драйвер и DSN, что у Laravel). Клиент mysql/fsockopen в Docker часто врут.
echo "Ожидание MySQL (PDO) ${DB_HOST}:${DB_PORT:-3306}, база ${DB_DATABASE}..."
mysql_ok=0
i=0
max_mysql=90
while [ "$i" -lt "$max_mysql" ]; do
  if php -r '
    $h = getenv("DB_HOST") ?: "db";
    $p = getenv("DB_PORT") ?: "3306";
    $db = getenv("DB_DATABASE") ?: "kiberone";
    $u = getenv("DB_USERNAME") ?: "kiberone";
    $w = getenv("DB_PASSWORD");
    try {
      $dsn = "mysql:host={$h};port={$p};dbname={$db};charset=utf8mb4";
      $pdo = new PDO($dsn, $u, $w, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
      $pdo->query("SELECT 1");
      exit(0);
    } catch (Throwable $e) {
      exit(1);
    }
  ' 2>/dev/null; then
    mysql_ok=1
    break
  fi
  i=$((i + 1))
  if [ "$((i % 10))" -eq 0 ]; then
    echo "  ... ждём MySQL, попытка $i/$max_mysql (${DB_USERNAME}@${DB_HOST}:${DB_PORT:-3306}/${DB_DATABASE})"
  fi
  sleep 1
done
if [ "$mysql_ok" != 1 ]; then
  echo "ERROR: PDO не подключился за ${max_mysql} с."
  php -r '
    $h = getenv("DB_HOST") ?: "db";
    $dbn = getenv("DB_DATABASE") ?: "kiberone";
    echo "gethostbyname($h) = ".gethostbyname($h)."\n";
    try {
      $dsn = "mysql:host=$h;port=".(getenv("DB_PORT") ?: "3306").";dbname=$dbn;charset=utf8mb4";
      new PDO($dsn, getenv("DB_USERNAME"), getenv("DB_PASSWORD"));
    } catch (Throwable $e) {
      echo "PDO: ".$e->getMessage()."\n";
    }
  ' 2>&1 || true
  echo "Проверьте: docker compose ps   docker network inspect kiberone_backend   docker compose logs db"
  exit 1
fi
echo "MySQL готова (PDO)."

sleep 1

if [ "${RUN_MIGRATE_FRESH:-false}" = "true" ]; then
  echo "Running migrate:fresh..."
  php artisan migrate:fresh --force
else
  echo "Running migrations..."
  php artisan migrate --force
fi

if [ "${SKIP_DEMO_SEED:-0}" = "1" ]; then
  echo "SKIP_DEMO_SEED=1 — сид не выполняется."
elif [ ! -f storage/app/.kiberone_demo_ready ]; then
  echo "Первый запуск тома storage: демо-данные (один раз, дальше мгновенно)..."
  php artisan db:seed --force && touch storage/app/.kiberone_demo_ready || echo "WARN: db:seed не удался — docker compose exec app php artisan db:seed --force"
elif [ "${RUN_SEED:-false}" = "true" ]; then
  echo "RUN_SEED=true: повторный сид..."
  php artisan db:seed --force || true
fi

if [ "${APP_ENV:-local}" = "production" ]; then
  php artisan config:cache
  php artisan route:cache
  php artisan view:cache
fi
# local: не гоняем config:clear/route:clear/view:clear — лишние секунды на старте

chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

nginx -t
php-fpm -t || true

exec "$@"
