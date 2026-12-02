#!/bin/bash
set -e

cd /var/www/html

if [ ! -f vendor/autoload.php ]; then
  composer install --no-interaction --prefer-dist
fi

if [ ! -d node_modules ]; then
  npm install
fi

if [ ! -f public/build/manifest.json ]; then
  npm run build
fi

if [ ! -f .env ]; then
  cp .env.example .env
  php artisan key:generate --ansi --force
fi

echo "Aguardando MySQL..."
until php -r "
    \$host = getenv('DB_HOST') ?: 'mysql';
    \$port = getenv('DB_PORT') ?: '3306';
    \$db = getenv('DB_DATABASE') ?: 'systemcloud';
    \$user = getenv('DB_USERNAME') ?: 'systemcloud';
    \$pass = getenv('DB_PASSWORD') ?: 'secret';
    try {
        new PDO('mysql:host=' . \$host . ';port=' . \$port . ';dbname=' . \$db, \$user, \$pass);
        exit(0);
    } catch (Throwable \$e) {
        exit(1);
    }
"; do
  sleep 2
done

php artisan migrate --force

# Nunca apaga clientes importados — seed só na 1ª subida ou com AUTO_DB_SEED=1
USER_COUNT=$(php -r "
require 'vendor/autoload.php';
\$app = require 'bootstrap/app.php';
\$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
echo (int) Illuminate\Support\Facades\Schema::hasTable('users')
    ? Illuminate\Support\Facades\DB::table('users')->count()
    : 0;
" 2>/dev/null || echo "0")

if [ "${AUTO_DB_SEED:-0}" = "1" ] || [ "$USER_COUNT" = "0" ]; then
  echo "Executando seed (banco novo ou AUTO_DB_SEED=1)…"
  php artisan db:seed --force
else
  echo "Seed ignorado — banco já possui usuários (dados preservados)."
fi

php artisan storage:link --force >/dev/null 2>&1 || true

chown -R www-data:www-data storage bootstrap/cache 2>/dev/null || true
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

exec php-fpm -F