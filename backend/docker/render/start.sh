#!/bin/sh
# Démarrage sur Render : met le schéma de la base à jour, puis lance le serveur HTTP sur $PORT.
set -e

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Sans worker séparé (MESSENGER_TRANSPORT_DSN=sync://), les e-mails et PDF sont traités pendant la requête.
case "${MESSENGER_TRANSPORT_DSN:-}" in
  doctrine://*) php bin/console messenger:setup-transports --no-interaction ;;
esac

exec frankenphp run --config /app/docker/render/Caddyfile
