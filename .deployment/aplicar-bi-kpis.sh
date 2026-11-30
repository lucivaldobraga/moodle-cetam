#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stage=/srv/moodleead/bi-kpis-atualizacao
docker compose cp "$stage" moodle:/tmp/bi-kpis-atualizacao
for file in dashboard.php hooks.php view.php tabs.php analytics.php; do
    docker compose exec -T moodle php -l /tmp/bi-kpis-atualizacao/$file
done
backup=/srv/moodleead/backups/bi-kpis-$(date -u +%Y%m%dT%H%M%SZ)
install -d -m 700 "$backup"
for file in dashboard.php styles.css classes/hooks.php classes/view.php classes/tabs.php classes/analytics.php; do
    cp piloto/local/cetambi/$file "$backup/$(basename "$file")"
    cat "$stage/$(basename "$file")" > piloto/local/cetambi/$file
    docker compose exec -T moodle cp /opt/cetam-piloto/local/cetambi/$file /var/www/html/public/local/cetambi/$file
done
docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/purge_caches.php
