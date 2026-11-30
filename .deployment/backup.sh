#!/usr/bin/env bash
set -euo pipefail
umask 077
cd /srv/moodleead
exec 9>/run/lock/moodleead-backup.lock
flock -n 9 || exit 0
destination="/srv/moodleead/backups/$(date -u +%Y%m%dT%H%M%SZ)"
mkdir -p "$destination"
maintenance=0
cron_stopped=0
restore_service() {
    if [[ "$maintenance" == 1 ]]; then
        docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/maintenance.php --disable
    fi
    if [[ "$cron_stopped" == 1 ]]; then
        docker compose start tarefas
    fi
}
trap restore_service EXIT
docker compose exec -T -u www-data moodle php /var/www/html/admin/cli/maintenance.php --enable
maintenance=1
docker compose stop tarefas
cron_stopped=1
docker compose exec -T banco pg_dump -U moodle -d moodle -Fc > "$destination/database.dump"
docker compose exec -T moodle tar --exclude=./cache --exclude=./localcache --exclude=./sessions --exclude=./temp \
    --exclude=./trashdir --exclude=./climaintenance.html -czf - -C /var/www/moodledata . > "$destination/data.tgz"
docker compose exec -T moodle tar --exclude=./config.php -czf - -C /var/www/html . > "$destination/code.tgz"
tar -czf "$destination/deployment.tgz" .env config.php compose.yaml Dockerfile apache.conf php.ini Caddyfile \
    migrar-online.php piloto
pushd "$destination" >/dev/null
sha256sum database.dump data.tgz code.tgz deployment.tgz > SHA256SUMS
popd >/dev/null
touch "$destination/COMPLETE"
echo "Cópia consistente concluída: $destination"
for previous in /srv/moodleead/backups/20*T*Z; do
    [[ -d "$previous" && -f "$previous/COMPLETE" ]] || continue
    [[ "$(realpath -- "$previous")" == /srv/moodleead/backups/20*T*Z ]] || exit 1
    if [[ -n "$(find "$previous/COMPLETE" -mtime +7 -print)" ]]; then
        rm -rf -- "$previous"
    fi
done
