#!/bin/bash
# Eseguito dalla VM (~/scripts/deploy-image.sh) dopo il git pull e prima del pull dell'immagine.
set -euo pipefail

# nginx monta ./public in sola lettura e sopra ci monta il volume build_assets in public/build:
# la cartella (gitignored) deve esistere sull'host, altrimenti Docker non può crearla
mkdir -p public/build

# Il worker ha un IP diverso dall'app: l'utente del database va autorizzato per tutta la subnet interna.
# init.sql gira solo alla creazione del volume, quindi per i database esistenti lo si fa qui (ripetibile).
if [[ -n "$(docker compose ps --status running -q db)" ]]; then
    docker compose exec -T db mariadb -uroot <<'SQL'
CREATE USER IF NOT EXISTS 'phandalverse'@'172.21.0.%' IDENTIFIED BY '';
GRANT ALL PRIVILEGES ON my_phandalverse.* TO 'phandalverse'@'172.21.0.%';
FLUSH PRIVILEGES;
SQL
fi
