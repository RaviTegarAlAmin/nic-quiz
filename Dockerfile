# Nic-Quiz container image.
#
# Target `dev`: the development image used by compose.yaml (see docs/dev-container.md).
# The checkout is bind-mounted at /app, so nothing from the repository is copied in here.
# A `prod` target belongs to milestone o1 and is deliberately not written yet.

FROM composer:2 AS composer

FROM node:22-bookworm-slim AS node

FROM dunglas/frankenphp:1-php8.4-bookworm AS dev

RUN apt-get update \
    && apt-get install -y --no-install-recommends curl git unzip \
    && rm -rf /var/lib/apt/lists/*

RUN install-php-extensions pdo_mysql redis intl gd zip bcmath pcntl opcache

COPY --from=composer /usr/bin/composer /usr/local/bin/composer

COPY --from=node /usr/local/bin/node /usr/local/bin/node
COPY --from=node /usr/local/lib/node_modules /usr/local/lib/node_modules
RUN ln -s ../lib/node_modules/npm/bin/npm-cli.js /usr/local/bin/npm \
    && ln -s ../lib/node_modules/npm/bin/npx-cli.js /usr/local/bin/npx

ENV COMPOSER_ALLOW_SUPERUSER=1 \
    COMPOSER_MEMORY_LIMIT=-1 \
    SERVER_NAME=:80

# Development PHP settings: show errors, and let opcache see every edit on the next request.
COPY <<'EOF' /usr/local/etc/php/conf.d/zz-nicquiz-dev.ini
memory_limit = 512M
display_errors = On
error_reporting = E_ALL
upload_max_filesize = 32M
post_max_size = 32M
opcache.enable_cli = 0
opcache.validate_timestamps = 1
opcache.revalidate_freq = 0
auto_prepend_file = /usr/local/etc/nicquiz/prepend.php
EOF

# Runs before every PHP script in the dev container only.
# 1. Web requests: public/hot holds http://0.0.0.0:<vite port> (Vite listens on all addresses in
#    its container). Rewrite that host to the host the browser used (localhost, LAN or Tailscale
#    address), so the page loads Vite from the same machine it was opened from.
# 2. PHPUnit: the container environment (MySQL, Redis, APP_ENV=local) would win over the
#    defaults in phpunit.xml and point the tests at the development database. Drop exactly the
#    variables phpunit.xml sets, so the tests run on in-memory SQLite as they do on the host.
#    With TEST_DB_DATABASE set (for example `-e TEST_DB_DATABASE=nicquiz_test`), the MySQL
#    connection is kept and pointed at that database instead, so the tests run on MySQL
#    without touching the development data.
COPY <<'EOF' /usr/local/etc/nicquiz/prepend.php
<?php

if (PHP_SAPI === 'frankenphp') {
    ob_start(static function (string $buffer): string {
        $host = preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? ''));

        if (! preg_match('/^([A-Za-z0-9.-]+|\[[0-9A-Fa-f:.]+\])$/', $host)) {
            return $buffer;
        }

        return preg_replace('#http://0\.0\.0\.0:(\d+)#', 'http://'.$host.':$1', $buffer);
    });
} elseif (PHP_SAPI === 'cli' && str_ends_with((string) ($_SERVER['argv'][0] ?? ''), 'phpunit')) {
    $phpunitConfig = @simplexml_load_file(getcwd().'/phpunit.xml');

    $testDatabase = (string) getenv('TEST_DB_DATABASE');

    if ($phpunitConfig !== false && isset($phpunitConfig->php->env)) {
        foreach ($phpunitConfig->php->env as $env) {
            $name = (string) $env['name'];

            if ($testDatabase !== '' && in_array($name, ['DB_CONNECTION', 'DB_DATABASE'], true)) {
                continue;
            }

            unset($_SERVER[$name], $_ENV[$name]);
            putenv($name);
        }
    }

    if ($testDatabase !== '') {
        $_SERVER['DB_DATABASE'] = $_ENV['DB_DATABASE'] = $testDatabase;
        putenv('DB_DATABASE='.$testDatabase);
    }
}
EOF

# Vite in the container: the project's vite.config.js plus container-only server settings.
# origin '' keeps asset URLs inside CSS relative to the Vite server, so fonts load from whatever
# address the page was opened with.
# allowedHosts: IP addresses and localhost are always allowed by Vite; Tailscale names (*.ts.net)
# and the names in VITE_ALLOWED_HOSTS (comma-separated) are added.
# cors: only pages of this app (port APP_PORT) opened by localhost, a private LAN address, a
# Tailscale address or one of the allowed names may load modules from Vite.
# fs.deny: Vite's defaults plus files of this project that the browser never needs.
COPY <<'EOF' /usr/local/share/nicquiz/vite.config.mjs
import { isIP } from 'node:net';
import { mergeConfig } from '/app/node_modules/vite/dist/node/index.js';
import projectConfig from '/app/vite.config.js';

const appPort = String(process.env.APP_PORT || 8080);

const allowedNames = ['.ts.net', ...String(process.env.VITE_ALLOWED_HOSTS || '')
    .split(',').map((name) => name.trim().toLowerCase()).filter(Boolean)];

const isAllowedName = (hostname) => allowedNames.some((name) => name.startsWith('.')
    ? hostname === name.slice(1) || hostname.endsWith(name)
    : hostname === name);

const isPrivateAddress = (hostname) => {
    if (hostname === '[::1]') {
        return true;
    }

    if (isIP(hostname) !== 4) {
        return false;
    }

    const [a, b] = hostname.split('.').map(Number);

    return a === 127 || a === 10 || (a === 172 && b >= 16 && b <= 31)
        || (a === 192 && b === 168) || (a === 100 && b >= 64 && b <= 127);
};

const isAllowedOrigin = (origin) => {
    try {
        const url = new URL(origin);
        const port = url.port || (url.protocol === 'https:' ? '443' : '80');
        const hostname = url.hostname.toLowerCase();

        return port === appPort
            && (hostname === 'localhost' || isPrivateAddress(hostname) || isAllowedName(hostname));
    } catch {
        return false;
    }
};

export default mergeConfig(projectConfig, {
    server: {
        host: '0.0.0.0',
        port: Number(process.env.VITE_PORT || 5173),
        strictPort: true,
        origin: '',
        cors: {
            origin: (origin, callback) => callback(null, origin !== undefined && isAllowedOrigin(origin)),
        },
        allowedHosts: allowedNames,
        fs: {
            deny: [
                '.env', '.env.*', '*.{crt,pem}', '**/.git/**',
                '/app/storage/**', 'compose.yaml', 'phpunit.xml',
            ],
        },
    },
});
EOF

# First-start preparation for the app container. Idempotent: composer install, package
# discovery (without the composer scripts, so the _ide_helper*.php files are not regenerated),
# storage link, migrations. Seeds only when the database has not been seeded completely yet.
# `nicquiz-prepare --fresh` wipes the container database and seeds it again.
COPY --chmod=755 <<'EOF' /usr/local/bin/nicquiz-prepare
#!/bin/sh
set -eu
cd /app

composer install --no-interaction --prefer-dist --no-scripts --no-progress
php artisan package:discover --ansi

if [ ! -L public/storage ]; then
    php artisan storage:link
fi

php artisan migrate --force

# The admin1 account is created by the last seeder, so it only exists after a complete seeding.
# Without it (new database, or a first start that failed half-way) the database is rebuilt.
seeded() {
    php -r 'require "vendor/autoload.php"; $app = require "bootstrap/app.php";
        $app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
        exit(Illuminate\Support\Facades\DB::table("users")->where("email", "admin1@demo.test")->exists() ? 0 : 1);'
}

if [ "${1:-}" = "--fresh" ] || ! seeded; then
    php artisan migrate:fresh --force
    php artisan db:seed --force
    php artisan db:seed --class=AdminTestSeeder --force
    echo "nicquiz-prepare: database seeded"
else
    echo "nicquiz-prepare: database already prepared, not seeding again"
fi
EOF

COPY --chmod=755 <<'EOF' /usr/local/bin/nicquiz-vite
#!/bin/sh
set -eu
cd /app

if [ ! -f node_modules/.package-lock.json ] || [ package-lock.json -nt node_modules/.package-lock.json ]; then
    npm ci --no-audit --no-fund
fi

exec node_modules/.bin/vite --config /usr/local/share/nicquiz/vite.config.mjs --configLoader native
EOF

WORKDIR /app
