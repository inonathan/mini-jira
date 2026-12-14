#!/bin/sh
# Prépare le projet à chaque démarrage.
set -e
[ -f .env ] || cp .env.example .env
composer install --no-interaction
# Pilote S3 de Flysystem (MinIO en développement, AWS en production) : ajouté une fois, composer.lock est mis à jour.
composer show league/flysystem-aws-s3-v3 >/dev/null 2>&1 || composer require league/flysystem-aws-s3-v3:^3.0 --no-interaction
grep -q '^APP_KEY=base64' .env || php artisan key:generate
php artisan migrate --force
npm install
