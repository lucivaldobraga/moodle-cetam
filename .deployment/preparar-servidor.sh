#!/usr/bin/env bash
set -euo pipefail
umask 077
cd /srv/moodleead
if [[ ! -f .env ]]; then
    database_password=$(openssl rand -hex 32)
    printf 'MOODLE_DOMAIN=moodleead.com.br\nPOSTGRES_PASSWORD=%s\n' "$database_password" > .env
    unset database_password
fi
chmod 600 .env
mkdir -p imports backups piloto
chmod 700 imports backups
docker compose config --quiet
docker compose build moodle
docker compose pull banco correio caddy
docker volume create moodleead_code >/dev/null
docker volume create moodleead_data >/dev/null
echo 'Servidor preparado; credenciais mantidas no arquivo privado .env.'
