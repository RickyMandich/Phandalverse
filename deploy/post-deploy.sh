#!/bin/bash
# Eseguito dalla VM (~/scripts/deploy-image.sh) dopo "docker compose up", nella cartella del sito.
set -euo pipefail

docker compose exec -T app php artisan migrate --force
# docker/nginx/default.conf è montato come singolo file: dopo il git pull il container vede ancora
# quello vecchio finché non viene riavviato
docker compose restart nginx
