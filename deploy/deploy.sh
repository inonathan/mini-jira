#!/usr/bin/env bash
# Déploie une version sur le serveur. Usage : ./deploy.sh <image> <étiquette>
# Exemple : ./deploy.sh ghcr.io/moncompte/mini-jira 3f9c2ab
set -euo pipefail

if [ "$#" -ne 2 ]; then
    echo "Usage : $0 <image> <étiquette>" >&2
    exit 1
fi

cd "$(dirname "$0")"
export IMAGE="$1"
export IMAGE_TAG="$2"
COMPOSE="docker compose -f compose.prod.yaml"

echo "→ Téléchargement de ${IMAGE}:${IMAGE_TAG}"
$COMPOSE pull app queue

# Les migrations passent avant le changement de version : elles doivent rester compatibles
# avec la version encore en ligne (ajouter avant de retirer, jamais renommer d'un coup).
echo "→ Migrations"
$COMPOSE run --rm --no-deps app php artisan migrate --force

echo "→ Démarrage"
$COMPOSE up -d --remove-orphans

# Garde l'étiquette déployée pour un redémarrage manuel ou un retour arrière.
echo "${IMAGE_TAG}" > .deployed-tag

docker image prune -f >/dev/null
echo "✔ Version ${IMAGE_TAG} en ligne"
