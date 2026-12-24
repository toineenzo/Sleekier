# Throwaway YOURLS install used by tests/smoke.sh. Not for production.
ARG PHP_VERSION=8.6
FROM php:${PHP_VERSION}-apache
ARG YOURLS_VERSION=1.10.6
RUN docker-php-ext-install pdo_mysql && a2enmod rewrite
# Installed in a subdirectory on purpose: root-relative URLs break there first.
RUN mkdir /var/www/html/s \
 && curl -fsSL "https://github.com/YOURLS/YOURLS/archive/refs/tags/${YOURLS_VERSION}.tar.gz" \
  | tar xz --strip-components=1 -C /var/www/html/s
COPY tests/yourls-config.php /var/www/html/s/user/config.php
COPY tests/htaccess /var/www/html/s/.htaccess
COPY index.php /var/www/html/s/index.php
COPY user/plugins/sleekier/ /var/www/html/s/user/plugins/sleekier/
RUN chown -R www-data:www-data /var/www/html \
 && printf 'display_errors=On\nerror_reporting=E_ALL\n' > /usr/local/etc/php/conf.d/dev.ini
