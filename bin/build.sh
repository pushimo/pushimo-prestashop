#!/usr/bin/env bash
# Builds build/pushimo.zip, the file that shop owners install.
set -euo pipefail
cd "$(dirname "$0")/.."
rm -rf build
mkdir -p build/pushimo
cp -R pushimo.php index.php logo.png .htaccess LICENSE.md README.md CHANGELOG.md composer.json composer.lock src controllers views translations build/pushimo/
composer install --working-dir=build/pushimo --no-dev --prefer-dist --classmap-authoritative --no-interaction --no-progress --quiet
rm -rf build/pushimo/composer.lock build/pushimo/vendor/bin
# Only the code of the SDK is needed.
find build/pushimo/vendor/pushimo/pushimo-php -mindepth 1 -maxdepth 1 ! -name src ! -name composer.json ! -name LICENSE -exec rm -rf {} +
# PrestaShop asks for an index.php in every folder.
find build/pushimo -type d -exec cp index.php {}/index.php \;
(cd build && zip -qrX pushimo.zip pushimo)
echo "build/pushimo.zip ($(du -k build/pushimo.zip | cut -f1) KB)"
