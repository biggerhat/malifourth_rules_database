# Forge > Site > Deployments > Deploy Script
cd $FORGE_SITE_PATH

git pull origin $FORGE_SITE_BRANCH

$FORGE_COMPOSER install --no-dev --no-interaction --prefer-dist --optimize-autoloader

( flock -w 10 9 || exit 1
    echo 'Restarting FPM...'; sudo -S service $FORGE_PHP_FPM reload ) 9>/tmp/fpmlock

if [ -f artisan ]; then
    $FORGE_PHP artisan migrate --force

    npm ci
    rm -rf bootstrap/ssr  # stale chunks from an earlier build break SSR (ERR_MODULE_NOT_FOUND)
    npm run build:ssr     # builds public/build AND bootstrap/ssr/ssr.js

    $FORGE_PHP artisan optimize:clear
    $FORGE_PHP artisan config:cache
    $FORGE_PHP artisan route:cache
    $FORGE_PHP artisan view:cache
    $FORGE_PHP artisan event:cache

    # Reload the SSR renderer so it serves the new bundle (daemon: see inertia-ssr.supervisor.conf).
    $FORGE_PHP artisan inertia:stop-ssr || true
    $FORGE_PHP artisan queue:restart
fi
