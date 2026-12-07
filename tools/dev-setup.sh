#!/usr/bin/env bash
# Lokalne środowisko testowe WordPress + motyw Atelier (bez MySQL — baza SQLite).
#
# Użycie:   bash tools/dev-setup.sh <katalog-docelowy> [port]
# Przykład: bash tools/dev-setup.sh /tmp/wp-atelier 8080
#
# Wymaga: php 8.x (z pdo_sqlite, gd), composer, git, dostępu do packagist.org i github.com.
# Uwaga: wordpress.org bywa w tym środowisku zablokowany, dlatego rdzeń WordPressa pobierany jest
# z Composera (johnpbloch/wordpress-core), a WP-CLI z repozytorium wp-cli/builds na GitHubie.
# Dane logowania do kokpitu testowego: admin / admin (WYŁĄCZNIE lokalnie, nigdy na produkcji).
set -euo pipefail

TARGET="${1:?Podaj katalog docelowy, np. /tmp/wp-atelier}"
PORT="${2:-8080}"
PROJECT="$(cd "$(dirname "$0")/.." && pwd)"
THEME="$PROJECT"   # katalog główny repozytorium = katalog motywu

mkdir -p "$TARGET"
cd "$TARGET"
export COMPOSER_ALLOW_SUPERUSER=1

# 1. Rdzeń WordPressa (Composer) + integracja SQLite + WP-CLI
[ -d vendor/johnpbloch/wordpress-core ] || composer require --no-interaction --quiet johnpbloch/wordpress-core
[ -d sqlite ] || git clone --quiet --depth 1 https://github.com/WordPress/sqlite-database-integration.git sqlite
[ -f wp.phar ] || { git clone --quiet --depth 1 https://github.com/wp-cli/builds.git wpcli && cp wpcli/phar/wp-cli-release.phar wp.phar && rm -rf wpcli; }

# 2. Złożenie instalacji
rm -rf site
cp -r vendor/johnpbloch/wordpress-core site
P=site/wp-content/plugins/sqlite-database-integration
cp -r sqlite/packages/plugin-sqlite-database-integration "$P"
rm -rf "$P/wp-includes/database"
cp -r sqlite/packages/mysql-on-sqlite/src "$P/wp-includes/database"
cp "$P/db.copy" site/wp-content/db.php
sed -i "s#'{SQLITE_IMPLEMENTATION_FOLDER_PATH}'#__DIR__.'/plugins/sqlite-database-integration'#g; s#{SQLITE_PLUGIN}#sqlite-database-integration/load.php#g" site/wp-content/db.php
ln -sfn "$THEME" site/wp-content/themes/atelier

# 3. Router dla wbudowanego serwera PHP (przyjazne adresy URL)
cat > router.php <<PHP
<?php
\$root = '$TARGET/site';
\$path = parse_url(\$_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (\$path !== '/' && file_exists(\$root . \$path) && !is_dir(\$root . \$path)) { return false; }
if (is_dir(\$root . \$path) && file_exists(\$root . rtrim(\$path, '/') . '/index.php')) { chdir(\$root . rtrim(\$path, '/')); require \$root . rtrim(\$path, '/') . '/index.php'; return; }
chdir(\$root); require \$root . '/index.php';
PHP

# 4. Instalacja i aktywacja motywu
WP="php $TARGET/wp.phar --allow-root --path=$TARGET/site"
$WP config create --dbname=wp --dbuser=x --dbpass=x --skip-check --quiet
$WP config set WP_DEBUG true --raw --quiet
$WP config set WP_DEBUG_LOG true --raw --quiet
$WP config set WP_DEBUG_DISPLAY false --raw --quiet
$WP core install --url="http://localhost:$PORT" --title="Atelier (test)" --admin_user=admin --admin_password=admin --admin_email=test@example.com --skip-email --quiet
# WP-CLI uruchomione z --path spoza katalogu zapisuje adres z dopiskiem „/site” — ustaw go jawnie.
$WP option update home "http://localhost:$PORT" --quiet
$WP option update siteurl "http://localhost:$PORT" --quiet
$WP theme activate atelier --quiet
$WP eval 'do_action( "after_switch_theme" );'
$WP rewrite structure '/%postname%/' --quiet
$WP rewrite flush --quiet

echo
echo "Gotowe. Opcjonalnie treści demo (ok. 25 s):"
echo "  $WP eval 'wp_set_current_user(1); atelier_demo_import();'"
echo "Uruchomienie serwera:"
echo "  php -S 127.0.0.1:$PORT -t $TARGET/site $TARGET/router.php"
echo "Strona: http://localhost:$PORT   Kokpit: http://localhost:$PORT/wp-admin (admin/admin)"
echo "Log błędów: $TARGET/site/wp-content/debug.log"
