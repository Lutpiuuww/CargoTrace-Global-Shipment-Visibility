#!/usr/bin/env bash
set -Eeuo pipefail

expected_sha="${1:?Missing deployment commit}"
app_dir="$HOME/www/cargotrace"

if [[ ! "$expected_sha" =~ ^[0-9a-f]{40}$ ]]; then
    echo 'Invalid deployment commit' >&2
    exit 1
fi

cd "$app_dir"
test -f .env || { echo 'Server .env is missing' >&2; exit 1; }
test -d .git || { echo 'Server checkout is missing' >&2; exit 1; }
[[ "$(git branch --show-current)" == main ]] || { echo 'Server checkout must be on main' >&2; exit 1; }

if [[ -n "$(git status --porcelain --untracked-files=no)" ]]; then
    echo 'Server has uncommitted tracked changes; deployment stopped to protect them' >&2
    exit 1
fi

git fetch origin main
git cat-file -e "$expected_sha^{commit}"
git merge --ff-only "$expected_sha"
[[ "$(git rev-parse HEAD)" == "$expected_sha" ]] || { echo 'Server did not reach the requested commit' >&2; exit 1; }

composer install --no-dev --prefer-dist --no-interaction --optimize-autoloader
php artisan config:clear
php artisan migrate --force
php artisan db:seed --class=GlobalNetworkSeeder --force
php artisan db:seed --class=InternationalShowcaseSeeder --force
php artisan view:clear
php artisan route:clear
php artisan cargotrace:check-deploy --database --skip-admin

echo "Deployed $(git rev-parse --short HEAD) to CargoTrace"
