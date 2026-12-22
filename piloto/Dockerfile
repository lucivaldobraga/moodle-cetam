FROM moodlehq/moodle-php-apache:8.3

RUN apt-get update \
    && apt-get install -y --no-install-recommends poppler-utils libreoffice-writer fonts-liberation python3-pypdf python3-reportlab \
    && rm -rf /var/lib/apt/lists/*

RUN a2enmod rewrite
