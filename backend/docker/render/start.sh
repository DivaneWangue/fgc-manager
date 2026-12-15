#!/bin/sh
# Démarrage sur Render : met le schéma de la base à jour, puis lance le serveur HTTP sur $PORT.
set -e

php bin/console doctrine:migrations:migrate --no-interaction --allow-no-migration

# Sans worker séparé (MESSENGER_TRANSPORT_DSN=sync://), les e-mails et PDF sont traités pendant la requête.
case "${MESSENGER_TRANSPORT_DSN:-}" in
  doctrine://*) php bin/console messenger:setup-transports --no-interaction ;;
esac

# Premier administrateur, créé seulement s'il n'existe pas encore
# (Render gratuit n'a pas de terminal pour lancer la commande à la main).
if [ -n "${ADMIN_EMAIL:-}" ] && [ -n "${ADMIN_PASSWORD:-}" ]; then
  php bin/console app:create-admin "$ADMIN_EMAIL" "${ADMIN_FIRST_NAME:-Admin}" "${ADMIN_LAST_NAME:-FGC}" --if-missing --no-interaction \
    || echo "Administrateur non créé : voir le message ci-dessus." >&2
fi

exec frankenphp run --config /app/docker/render/Caddyfile
