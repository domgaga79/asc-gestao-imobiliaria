#!/usr/bin/env bash
set -euo pipefail
cd "$(dirname "$0")"
test -f vendor/autoload.php
mkdir -p dist
asc_dest="$(pwd)/dist/${ASC_PACKAGE_NAME:-ASC-Gestao-Imobiliaria-cPanel}.zip"
asc_build="$(mktemp -d)"
trap 'rm -rf "$asc_build"' EXIT
cp -R app bootstrap config database public resources routes storage tests vendor "$asc_build/"
cp artisan composer.json composer.lock .env.example .gitignore README.md package.sh "$asc_build/"
mkdir -p "$asc_build/.github/workflows"
cp .github/workflows/ci.yml "$asc_build/.github/workflows/"
find "$asc_build/storage" -type f -delete
find "$asc_build/bootstrap/cache" -type f -delete
find "$asc_build/database" -maxdepth 1 -type f -delete
find "$asc_build/tests" -type f -name "*.pyc" -delete
(cd "$asc_build" && zip -qr "$asc_build/release.zip" . -x release.zip)
mv "$asc_build/release.zip" "$asc_dest"
printf '%s\n' "$asc_dest"
