FROM php:8.3-apache-bookworm

RUN docker-php-ext-install pdo_mysql \
    && a2enmod headers expires \
    && sed -ri 's!/var/www/html!/var/www/html/host!g' /etc/apache2/sites-available/000-default.conf

# PHP's default timezone is UTC unless set. No stored value depends on it (timestamps come from
# the DB or the device), but this keeps PHP-side date handling and logs in Japan time.
RUN echo 'date.timezone=Asia/Tokyo' > /usr/local/etc/php/conf.d/zz-safestep-timezone.ini

# Apache writes its logs to files (./logs/apache is mounted at /var/log/apache2), which would
# grow without limit. Rotate them with rotatelogs (apache2-utils, a dependency of the apache2
# package): 10 MB per file, 5 files per log - the oldest is overwritten - so each log stays
# under about 50 MB. Only one rotatelogs may write a given file, therefore:
#  - the main-server ErrorLog is set in a conf file (conf-enabled is read after apache2.conf) and
#    the virtual host's own ErrorLog line is removed so that it inherits it;
#  - the virtual host's CustomLog line is replaced.
# The build fails (and the running container is left alone) if any step does not take effect.
RUN printf '%s\n' 'ErrorLog "|/usr/bin/rotatelogs -n 5 /var/log/apache2/error.log 10M"' \
        > /etc/apache2/conf-available/safestep-logging.conf \
    && sed -ri '/^\s*ErrorLog /d; s!^\s*CustomLog \S+ combined!    CustomLog "|/usr/bin/rotatelogs -n 5 /var/log/apache2/access.log 10M" combined!' \
        /etc/apache2/sites-available/000-default.conf \
    && a2enconf safestep-logging \
    && grep -q 'rotatelogs.*access.log' /etc/apache2/sites-available/000-default.conf \
    && ! grep -qE '^\s*ErrorLog ' /etc/apache2/sites-available/000-default.conf \
    && test -x /usr/bin/rotatelogs \
    && echo selftest | /usr/bin/rotatelogs -n 2 /tmp/rotatelogs-selftest.log 1M \
    && test -s /tmp/rotatelogs-selftest.log \
    && rm -f /tmp/rotatelogs-selftest.log* \
    && apache2ctl -t

WORKDIR /var/www/html
COPY host/ /var/www/html/host/
RUN chown -R www-data:www-data /var/www/html/host \
    && find /var/www/html/host -type d -exec chmod 755 {} \; \
    && find /var/www/html/host -type f -exec chmod 644 {} \;

EXPOSE 80
HEALTHCHECK --interval=30s --timeout=5s --start-period=20s --retries=3 \
  CMD php -r '$s=@fsockopen("127.0.0.1",80); exit($s?0:1);'
