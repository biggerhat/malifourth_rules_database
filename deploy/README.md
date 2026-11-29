# Production setup (Laravel Forge + nginx)

1. **SSR (most important for SEO/link previews).** Forge > Server > Daemons > New Daemon:
   `php /home/forge/<site>/artisan inertia:start-ssr`, directory `/home/forge/<site>`, user `forge`.
   Forge's supervisor restarts it automatically after `inertia:stop-ssr` in the deploy script.
   Verify: `curl -s https://<site>/rules | grep -E 'og:title|rel="canonical"'` should print tags.
2. **Deploy script:** copy `forge-deploy.sh` (adds `build:ssr`, `migrate`, cache warmup, SSR reload).
3. **nginx:** paste `forge-nginx.conf` into the site's nginx configuration (static asset caching + compression).
4. **Redis** (Forge: Server > Database > Redis is installed by default). In the site `.env`:
   ```
   CACHE_STORE=redis
   SESSION_DRIVER=redis
   QUEUE_CONNECTION=redis
   REDIS_CLIENT=phpredis
   ```
   Sessions will be reset once on switch (admins log in again). Run `php artisan queue:restart` afterwards.
5. **CSP:** the header is `Content-Security-Policy-Report-Only`. After a clean browsing pass with the dev console
   open, rename it to `Content-Security-Policy` in `app/Http/Middleware/SecurityHeaders.php`.
6. `APP_ENV=production`, `APP_DEBUG=false`.
