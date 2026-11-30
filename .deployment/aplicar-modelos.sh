#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stage=/srv/moodleead/modelos-atualizacao
docker compose cp "$stage" moodle:/tmp/modelos-atualizacao
for file in email_templates.php modelos.php settings.php dashboard.php hooks.php aplicar.php remover-logo-login.php; do
    docker compose exec -T moodle php -l /tmp/modelos-atualizacao/$file
done
backup=/srv/moodleead/backups/modelos-$(date -u +%Y%m%dT%H%M%SZ)
install -d -m 700 "$backup"
for file in dashboard.php settings.php styles.css classes/hooks.php; do
    cp piloto/local/cetambi/$file "$backup/$(basename "$file")"
done
cp piloto/aplicar.php "$backup/aplicar.php"
for file in dashboard.php settings.php styles.css modelos.php classes/hooks.php classes/email_templates.php; do
    cat "$stage/$(basename "$file")" > piloto/local/cetambi/$file
    docker compose exec -T moodle cp /opt/cetam-piloto/local/cetambi/$file /var/www/html/public/local/cetambi/$file
done
cat "$stage/aplicar.php" > piloto/aplicar.php
docker compose exec -T moodle cp /tmp/modelos-atualizacao/remover-logo-login.php /tmp/remover-logo-login.php
docker compose exec -T -u www-data moodle php /tmp/remover-logo-login.php
