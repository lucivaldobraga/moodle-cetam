#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stage=/srv/moodleead/refino-geral-atualizacao
docker compose cp "$stage" moodle:/tmp/refino-geral-atualizacao
for file in certificados.php tutor.php; do
    docker compose exec -T moodle php -l /tmp/refino-geral-atualizacao/$file
done
backup=/srv/moodleead/backups/refino-geral-$(date -u +%Y%m%dT%H%M%SZ)
install -d -m 700 "$backup"
cp piloto/refino.scss piloto/tutor.php piloto/certificados.php "$backup/"
for file in refino.scss tutor.php certificados.php; do
    cat "$stage/$file" > piloto/$file
done
docker compose exec -T -u www-data moodle php /tmp/atualizar-tema.php
