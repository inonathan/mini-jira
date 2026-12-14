#!/bin/sh
# Prépare l'application au démarrage du conteneur (variables d'environnement connues à ce moment-là).
set -e

# Caches de configuration, de routes, de vues et d'événements.
php artisan optimize

exec "$@"
