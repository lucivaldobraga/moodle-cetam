#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stamp=$(date -u +%Y%m%dT%H%M%SZ)
mkdir -p -m 700 backups/refino-${stamp}
docker compose exec -T banco pg_dump -U moodle -d moodle -Fc > backups/refino-${stamp}/database.dump
tar -czf backups/refino-${stamp}/piloto.tgz piloto
tar -xzf /srv/moodleead/cetam-refino.tgz -C /srv/moodleead/piloto
for file in blocks/cetamquicklinks/block_cetamquicklinks.php blocks/cetambanners/block_cetambanners.php local/cetambi/dashboard.php local/cetambi/classes/view.php local/cetambi/classes/hooks.php local/cetambi/styles.css local/cetamprogress/classes/hooks.php; do
    docker compose exec -T moodle cp /opt/cetam-piloto/$file /var/www/html/public/$file
done
docker compose restart moodle
docker compose exec -T -u www-data moodle php /opt/cetam-piloto/refinar-online.php
