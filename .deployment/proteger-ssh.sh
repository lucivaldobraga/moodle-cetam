#!/usr/bin/env bash
set -euo pipefail
cat > /etc/ssh/sshd_config.d/00-moodleead.conf <<'CONFIG'
PasswordAuthentication no
KbdInteractiveAuthentication no
PermitRootLogin prohibit-password
CONFIG
/usr/sbin/sshd -t
systemctl reload ssh
/usr/sbin/sshd -T | grep -E '^(passwordauthentication|kbdinteractiveauthentication|permitrootlogin) '
