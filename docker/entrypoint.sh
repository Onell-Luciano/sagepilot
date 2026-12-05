#!/bin/bash
set -e
mkdir -p /var/www/html/var/rapports /var/www/html/var/sessions
chown -R www-data:www-data /var/www/html/var
# Uniquement pour le conteneur web (pas pour le planificateur)
if [ "$1" = "apache2-foreground" ]; then
  php /var/www/html/bin/sagepilot init || echo "Initialisation applicative en échec (voir ci-dessus)"
fi
exec docker-php-entrypoint "$@"
