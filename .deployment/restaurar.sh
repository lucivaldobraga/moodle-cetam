#!/usr/bin/env bash
set -euo pipefail
umask 077
cd /srv/moodleead
if [[ -f .restaurado ]]; then
    echo 'Esta implantação já foi restaurada; nenhuma importação foi repetida.'
    exit 1
fi
pushd imports >/dev/null
sha256sum -c SHA256SUMS
popd >/dev/null
tar -xzf imports/piloto.tgz -C piloto
chmod 755 piloto
docker run --rm --entrypoint sh -v moodleead_code:/restore -v "$PWD/imports:/imports:ro" moodleead-app:8.3 -ec \
    'test ! -e /restore/public/version.php; tar -xzf /imports/code.tgz -C /restore; chown -R www-data:www-data /restore'
docker run --rm --entrypoint sh -v moodleead_data:/restore -v "$PWD/imports:/imports:ro" moodleead-app:8.3 -ec \
    'test ! -d /restore/filedir; tar -xzf /imports/data.tgz -C /restore; chown -R www-data:www-data /restore; chmod 2770 /restore'
docker compose up -d --wait banco correio
existing=$(docker compose exec -T banco psql -U moodle -d moodle -Atc "SELECT to_regclass('public.mdl_config')")
if [[ -n "$existing" ]]; then
    echo 'O banco já possui dados do Moodle; restauração interrompida.' >&2
    exit 1
fi
docker compose exec -T banco pg_restore --exit-on-error --single-transaction --no-owner --no-privileges -U moodle -d moodle < imports/database.dump
docker compose up -d moodle
docker compose exec -T -u www-data moodle php /var/www/html/public/admin/tool/replace/cli/replace.php \
    --search=http://localhost:8080 --replace=https://moodleead.com.br --shorten --non-interactive > backups/migracao-enderecos.log
docker compose exec -T -u www-data moodle php /opt/migrar-online.php
docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/maintenance.php --disable
docker compose up -d --wait moodle
touch .restaurado
echo 'Conteúdo restaurado. Valide o domínio e o HTTPS antes de liberar o uso.'
