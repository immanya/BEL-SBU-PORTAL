#!/usr/bin/env bash
set -euo pipefail

cd /var/www/html

# Ensure writable Laravel runtime directories exist
mkdir -p \
    storage/app/private \
    storage/framework/cache/data \
    storage/framework/sessions \
    storage/framework/views \
    storage/logs \
    bootstrap/cache
chown -R www-data:www-data storage bootstrap/cache
chmod -R ug+rwX storage bootstrap/cache

# Support custom PORT if provided by platform (defaults to 80)
PORT="${PORT:-80}"
if [ "$PORT" != "80" ]; then
    sed -i "s/Listen 80/Listen ${PORT}/" /etc/apache2/ports.conf
    sed -i "s/<VirtualHost \*:80>/<VirtualHost *:${PORT}>/" /etc/apache2/sites-available/000-default.conf
fi

# Ensure fresh uncached config so MIGRATE_URL override takes effect during migrations
php artisan config:clear --no-interaction || true
php artisan route:clear --no-interaction || true
php artisan view:clear --no-interaction || true

# Run PostgreSQL-advisory-locked migrations & one-time demo seed on cold boot (unpooled URL)
if [ -n "${DATABASE_URL_UNPOOLED:-${DB_URL:-${DATABASE_URL:-}}}" ]; then
    MIGRATE_URL="${DATABASE_URL_UNPOOLED:-${DB_URL:-${DATABASE_URL:-}}}"
    DB_URL="$MIGRATE_URL" php -r '
        $url = getenv("DB_URL");
        $parts = parse_url($url);
        if (!$parts || empty($parts["host"])) { exit(0); }
        $port = $parts["port"] ?? 5432;
        $db   = ltrim($parts["path"] ?? "/neondb", "/");
        $user = urldecode($parts["user"] ?? "");
        $pass = urldecode($parts["pass"] ?? "");
        parse_str($parts["query"] ?? "", $query);
        $ssl = $query["sslmode"] ?? "require";
        $dsn = "pgsql:host={$parts["host"]};port={$port};dbname={$db};sslmode={$ssl}";
        $pdo = null;
        for ($i = 1; $i <= 5; $i++) {
            try {
                $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
                break;
            } catch (Throwable $e) {
                fwrite(STDERR, "DB wake attempt {$i} failed: {$e->getMessage()}\n");
                sleep(2);
            }
        }
        if (!$pdo) { exit(1); }
        $pdo->exec("SELECT pg_advisory_lock(789456123)");
        try {
            $rc = 0;
            passthru("php artisan migrate --force --no-interaction", $rc);
            if ($rc !== 0) { exit($rc); }
            $stmt = $pdo->query("SELECT COUNT(*) FROM users");
            $userCount = (int) $stmt->fetchColumn();
            if ($userCount === 0) {
                fwrite(STDOUT, "Empty users table detected; running DatabaseSeeder...\n");
                passthru("php artisan db:seed --force --no-interaction", $rc);
                if ($rc !== 0) { exit($rc); }
            }
        } finally {
            $pdo->exec("SELECT pg_advisory_unlock(789456123)");
        }
    ' || fwrite_warn=1
fi

if [ "${fwrite_warn:-0}" = "1" ]; then
    echo "WARNING: Startup migrate/seed returned non-zero; continuing to boot Apache so /up and logs are reachable." >&2
fi

# Build runtime caches using live Vercel env vars (pooled DATABASE_URL)
php artisan config:cache --no-interaction
php artisan route:cache --no-interaction
php artisan view:cache --no-interaction

# Verify cache store increment() works cleanly on Postgres (used by login throttle)
php -r '
    require "vendor/autoload.php";
    $app = require "bootstrap/app.php";
    $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
    $kernel->bootstrap();
    try {
        $store = $app->make("cache")->store();
        $store->forget("__bel_boot_probe");
        $store->add("__bel_boot_probe", 0, 60);
        $val = $store->increment("__bel_boot_probe");
        $store->forget("__bel_boot_probe");
        fwrite(STDOUT, "CACHE_PROBE_OK val={$val}\n");
    } catch (Throwable $e) {
        fwrite(STDERR, "CACHE_PROBE_FAIL: {$e->getMessage()}\n");
    }
' || true

exec apache2-foreground
