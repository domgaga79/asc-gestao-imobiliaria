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
# Verify the release archive, including empty Laravel runtime directories.
unzip -tq "$asc_build/release.zip"
asc_entries="$(unzip -Z1 "$asc_build/release.zip")"
for asc_dir in bootstrap/cache storage/app/private storage/app/public storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs; do
    if ! grep -Fxq "$asc_dir/" <<< "$asc_entries"; then
        printf 'Missing runtime directory in package: %s\n' "$asc_dir" >&2
        exit 1
    fi
done
if grep -Eq '^(\.env$|storage/.*[^/]$|bootstrap/cache/.*[^/]$)' <<< "$asc_entries"; then
    printf 'Unexpected environment or runtime file in package\n' >&2
    exit 1
fi
mv "$asc_build/release.zip" "$asc_dest"
printf '%s\n' "$asc_dest"
