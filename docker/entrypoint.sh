#!/usr/bin/env sh
set -eu

if [ ! -f /var/www/html/data/customers.sqlite3 ]; then
  php /var/www/html/import_customers.php
fi

exec "$@"
