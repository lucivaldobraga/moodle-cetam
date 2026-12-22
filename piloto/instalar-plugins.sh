#!/bin/sh
set -eu

source=/opt/portal-ead
public=/var/www/html/public

for plugin in blocks/cetambanners blocks/cetamcerts blocks/cetamquicklinks \
    local/cetambi local/cetamprogress mod/cetamstudies mod/cetamtutor course/format/portal; do
    sourcepath=$plugin
    if [ "$plugin" = course/format/portal ]; then
        sourcepath=format/portal
    fi
    mkdir -p "$public/$plugin"
    cp -R "$source/$sourcepath/." "$public/$plugin/"
done

if [ -f "$public/mod/youtubewpt/version.php" ]; then
    cp -R "$source/youtubewpt/." "$public/mod/youtubewpt/"
fi
