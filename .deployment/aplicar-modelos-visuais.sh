#!/usr/bin/env bash
set -euo pipefail
cd /srv/moodleead
stage=/srv/moodleead/modelos-visuais-atualizacao
docker compose cp "$stage" moodle:/tmp/modelos-visuais-atualizacao
for file in email_templates.php modelos.php settings.php dashboard.php hooks.php gerar-icones-email.php; do
    docker compose exec -T moodle php -l /tmp/modelos-visuais-atualizacao/$file
done
backup=/srv/moodleead/backups/modelos-visuais-$(date -u +%Y%m%dT%H%M%SZ)
install -d -m 700 "$backup"
for file in dashboard.php settings.php styles.css modelos.php classes/hooks.php classes/email_templates.php; do
    cp piloto/local/cetambi/$file "$backup/$(basename "$file")"
done
docker compose exec -T moodle php /tmp/modelos-visuais-atualizacao/gerar-icones-email.php
docker compose cp moodle:/tmp/email-icons piloto/assets/
chmod 755 piloto/assets/email-icons
chmod 644 piloto/assets/email-icons/*.png
for file in dashboard.php settings.php styles.css modelos.php classes/hooks.php classes/email_templates.php; do
    cat "$stage/$(basename "$file")" > piloto/local/cetambi/$file
    docker compose exec -T moodle cp /opt/cetam-piloto/local/cetambi/$file /var/www/html/public/local/cetambi/$file
done
docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/purge_caches.php
