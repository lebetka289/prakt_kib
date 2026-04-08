#!/usr/bin/env sh
set -e
echo "Waiting for PHP-FPM on 127.0.0.1:9000..."
i=0
while [ "$i" -lt 120 ]; do
  if php -r 'exit(@fsockopen("127.0.0.1",9000)?0:1);'; then
    exec nginx -g "daemon off;"
  fi
  i=$((i + 1))
  sleep 1
done
echo "ERROR: PHP-FPM не открыл порт 9000 за 120 с"
exit 1
