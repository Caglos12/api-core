#!/bin/sh
# Punto de entrada de los contenedores app / worker / scheduler.
#   CONTAINER_ROLE  app | worker | scheduler   (default: app)
#   RUN_MIGRATIONS  true para correr migraciones al arrancar (solo role=app)
set -e

ROLE="${CONTAINER_ROLE:-app}"

# Desarrollo: primera vez sin vendor/ → instalar dependencias
if [ ! -f vendor/autoload.php ] && command -v composer >/dev/null 2>&1; then
    echo "[entrypoint] vendor/ no existe, ejecutando composer install..."
    composer install --no-interaction --prefer-dist
fi

if [ "${APP_ENV}" = "production" ]; then
    # Cachea config, rutas, eventos y vistas con las variables de entorno reales
    php artisan optimize --no-interaction
else
    php artisan optimize:clear --no-interaction >/dev/null 2>&1 || true
fi

if [ "${ROLE}" = "app" ] && [ "${RUN_MIGRATIONS:-false}" = "true" ]; then
    echo "[entrypoint] ejecutando migraciones..."
    php artisan migrate --force --no-interaction
fi

echo "[entrypoint] role=${ROLE} env=${APP_ENV:-?} → $*"
exec "$@"
