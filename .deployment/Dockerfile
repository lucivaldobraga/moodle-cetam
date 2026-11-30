FROM moodlehq/moodle-php-apache:8.3
RUN apt-get update \
    && apt-get install -y --no-install-recommends poppler-utils libreoffice-writer fonts-liberation python3-pypdf \
    && rm -rf /var/lib/apt/lists/*
COPY apache.conf /etc/apache2/sites-enabled/000-default.conf
COPY php.ini /usr/local/etc/php/conf.d/zz-moodleead.ini
