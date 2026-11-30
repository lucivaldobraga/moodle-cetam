#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stage=/srv/moodleead/bi-grupos-atualizacao
docker compose cp "$stage" moodle:/tmp/bi-grupos-atualizacao
for file in dashboard.php report.php suporte.php verificar-bi-grupos.php; do
    docker compose exec -T moodle php -l /tmp/bi-grupos-atualizacao/$file
done
backup=/srv/moodleead/backups/bi-grupos-$(date -u +%Y%m%dT%H%M%SZ)
install -d -m 700 "$backup"
cp piloto/local/cetambi/dashboard.php "$backup/dashboard.php"
cp piloto/local/cetambi/classes/report.php "$backup/report.php"
cp piloto/suporte.php piloto/refino.scss piloto/assets/servicos.css "$backup/"
# Preserve inodes for the pages mounted as individual Docker files.
cat "$stage/dashboard.php" > piloto/local/cetambi/dashboard.php
cat "$stage/report.php" > piloto/local/cetambi/classes/report.php
cat "$stage/suporte.php" > piloto/suporte.php
cat "$stage/refino.scss" > piloto/refino.scss
cat "$stage/servicos.css" > piloto/assets/servicos.css
docker compose exec -T moodle cp /opt/cetam-piloto/local/cetambi/dashboard.php /var/www/html/public/local/cetambi/dashboard.php
docker compose exec -T moodle cp /opt/cetam-piloto/local/cetambi/classes/report.php /var/www/html/public/local/cetambi/classes/report.php
docker compose exec -T -u www-data moodle php /tmp/atualizar-tema.php
docker compose exec -T moodle cp /tmp/bi-grupos-atualizacao/verificar-bi-grupos.php /tmp/verificar-bi-grupos.php
docker compose exec -T -u www-data moodle php /tmp/verificar-bi-grupos.php
