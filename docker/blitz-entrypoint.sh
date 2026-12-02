#!/bin/bash
set -e

cd /var/www/html

PORT="${PORT:-8080}"

if [ ! -f .env ] && [ -n "${APP_KEY:-}" ]; then
  cat > .env <<EOF
APP_NAME="${APP_NAME:-System Cloud}"
APP_ENV="${APP_ENV:-production}"
APP_KEY="${APP_KEY}"
APP_DEBUG="${APP_DEBUG:-false}"
APP_URL="${APP_URL:-http://127.0.0.1}"
APP_LOCALE="${APP_LOCALE:-pt_BR}"
APP_FALLBACK_LOCALE="${APP_FALLBACK_LOCALE:-pt_BR}"
LOG_CHANNEL=stack
LOG_LEVEL="${LOG_LEVEL:-warning}"
DB_CONNECTION="${DB_CONNECTION:-mysql}"
EOF
fi

if [ ! -f .env ]; then
  cp .env.example .env
  if [ -n "${APP_KEY:-}" ]; then
    sed -i "s/^APP_KEY=.*/APP_KEY=${APP_KEY}/" .env
  else
    php artisan key:generate --ansi --force
  fi
fi

echo "Aguardando banco de dados..."
until php -r "
    \$url = getenv('DATABASE_URL') ?: getenv('DB_URL');
  if (\$url) {
        \$parts = parse_url(\$url);
        \$host = \$parts['host'] ?? '127.0.0.1';
        \$port = \$parts['port'] ?? 3306;
        \$user = urldecode(\$parts['user'] ?? 'root');
        \$pass = urldecode(\$parts['pass'] ?? '');
        \$db = ltrim(\$parts['path'] ?? '', '/');
        try {
            new PDO(\"mysql:host=\$host;port=\$port;dbname=\$db\", \$user, \$pass);
            exit(0);
        } catch (Throwable \$e) {
            exit(1);
        }
    }
    \$host = getenv('DB_HOST') ?: 'mysql';
    \$port = getenv('DB_PORT') ?: '3306';
    \$db = getenv('DB_DATABASE') ?: 'systemcloud';
    \$user = getenv('DB_USERNAME') ?: 'systemcloud';
    \$pass = getenv('DB_PASSWORD') ?: '';
    try {
        new PDO(\"mysql:host=\$host;port=\$port;dbname=\$db\", \$user, \$pass);
        exit(0);
    } catch (Throwable \$e) {
        exit(1);
    }
"; do
  sleep 2
done

php artisan migrate --force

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
php artisan view:clear --ansi >/dev/null 2>&1 || true
chmod -R ug+rwx storage bootstrap/cache 2>/dev/null || true

exec php artisan serve --host=0.0.0.0 --port="$PORT"