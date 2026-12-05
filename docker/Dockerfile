# PHP 8.3 + Apache + pilote Microsoft pour SQL Server (pdo_sqlsrv)
FROM php:8.3-apache-bookworm

RUN apt-get update \
 && apt-get install -y --no-install-recommends gnupg2 curl ca-certificates unixodbc-dev unzip libicu-dev \
 && curl -fsSL https://packages.microsoft.com/keys/microsoft.asc | gpg --dearmor -o /usr/share/keyrings/microsoft-prod.gpg \
 && curl -fsSL https://packages.microsoft.com/config/debian/12/prod.list -o /etc/apt/sources.list.d/mssql-release.list \
 && apt-get update \
 && ACCEPT_EULA=Y apt-get install -y --no-install-recommends msodbcsql18 \
 && pecl install sqlsrv pdo_sqlsrv \
 && docker-php-ext-enable sqlsrv pdo_sqlsrv \
 && docker-php-ext-install intl \
 && rm -rf /var/lib/apt/lists/* /tmp/pear

# Racine web = public/ ; toute URL inconnue passe par le contrôleur frontal
ENV APACHE_DOCUMENT_ROOT=/var/www/html/public
RUN sed -ri 's!/var/www/html!${APACHE_DOCUMENT_ROOT}!g' /etc/apache2/sites-available/*.conf \
 && printf '<Directory /var/www/html/public>\n    FallbackResource /index.php\n</Directory>\nServerTokens Prod\nServerSignature Off\n' \
      > /etc/apache2/conf-available/sagepilot.conf \
 && a2enconf sagepilot

COPY docker/php.ini /usr/local/etc/php/conf.d/sagepilot.ini

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY composer.json composer.lock* ./
RUN composer install --no-interaction --no-progress --prefer-dist --no-autoloader
COPY . .
RUN composer dump-autoload --optimize \
 && mkdir -p var/rapports var/sessions && chown -R www-data:www-data var

# Au démarrage : initialisation applicative (comptes de démo, wiki), puis Apache
ENTRYPOINT ["docker/entrypoint.sh"]
CMD ["apache2-foreground"]
