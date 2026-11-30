#!/bin/sh
set -eu
cd /var/www/html

# Fail before touching databases if the deployment configuration is unsafe.
php -r '
$key = getenv("APP_KEY") ?: "";
$raw = str_starts_with($key, "base64:") ? base64_decode(substr($key, 7), true) : $key;
if (!is_string($raw) || strlen($raw) !== 32) {
    fwrite(STDERR, "APP_KEY debe ser una clave persistente de 32 bytes. Consulte README.md.\n"); exit(1);
}
if ((getenv("DB_CONNECTION") ?: "sqlite") !== "sqlite") {
    fwrite(STDERR, "El almacenamiento interno debe ser SQLite.\n"); exit(1);
}
if (filter_var(getenv("APP_DEBUG"), FILTER_VALIDATE_BOOLEAN)) {
    fwrite(STDERR, "APP_DEBUG debe permanecer desactivado en producción.\n"); exit(1);
}
$path = getenv("DB_DATABASE") ?: "/var/www/html/storage/database.sqlite";
if (!str_starts_with($path, "/var/www/html/storage/") || str_contains($path, "..")) {
    fwrite(STDERR, "DB_DATABASE debe estar dentro del volumen storage.\n"); exit(1);
}
'
mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs storage/app/private bootstrap/cache
database_path="${DB_DATABASE:-/var/www/html/storage/database.sqlite}"
mkdir -p "$(dirname "$database_path")"
if [ ! -f "$database_path" ]; then touch "$database_path"; fi
chown -R www-data:www-data storage bootstrap/cache
chmod -R u+rwX,g+rwX,o-rwx storage bootstrap/cache
if [ -d storage/app/private/ssh ]; then
    # OpenSSH refuses private keys readable by the group. Preserve strict
    # permissions after the general storage permissions above, on every start.
    find storage/app/private/ssh -type d -exec chmod 700 {} +
    find storage/app/private/ssh -type f -exec chmod 600 {} +
fi

# Explicit SQLite connection: never run migrations or index creation on Overleaf.
su -s /bin/sh www-data -c 'php artisan config:clear && php artisan package:discover --ansi && php artisan migrate --database=sqlite --force && php artisan config:cache && php artisan view:cache'
exec docker-php-entrypoint "$@"
