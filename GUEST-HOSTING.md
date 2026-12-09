# Hosting: sudan-customs.apps.itcasd.com

This repo is deployed to **https://sudan-customs.apps.itcasd.com** automatically. Read this file before changing the build or
deploy, and follow it exactly. The host does not deploy or debug for you: everything you need is here and on the
status page.

## How a deploy works
1. You push to `main`.
2. GitHub Actions (`.github/workflows/deploy.yml`) builds the `Dockerfile` and publishes `ghcr.io/mester2001/sudan-customs:latest`.
3. Within ~2 minutes the server pulls the new image, starts it, and checks `http://<container>:8080/`.
   Any HTTP answer under 500 within 60 s = healthy.
4. Healthy: it serves. Not healthy: the **previous version keeps serving** and the failure is on the status page.
   The same failed image is not retried; push a fix.

## The contract (the server enforces it; break it and the deploy fails)
- The app listens on **port 8080** inside the container (not 80).
- Persistent data only in **`/data`** (env `DATA_DIR=/data`). Everything else is lost on each deploy.
  Use **SQLite** in `/data` (e.g. `/data/app.sqlite`). There is no MySQL/Postgres server.
- Memory **256m**, half a CPU core. No outbound mail (ports 25/465/587 are blocked): use an HTTP mail API if needed.
- Request bodies up to 10 MB. HTTPS is handled in front of you; the app sees plain HTTP.
- The image must be **public** on GitHub Packages (see setup step 3), the server pulls it without credentials.
- No secrets in the image or the repo, and **never commit `.env`** (keep it in `.gitignore`; commit `.env.example`).
  If the app needs a secret, ask the host. Laravel's `APP_KEY` is not one: the entrypoint below makes it in `/data`.
- Hosting ends on **2027-03-08** unless the host extends it.

## Status page (for you and your agent)
`https://sudan-customs.apps.itcasd.com/_deploy/` (user `sudan-customs`, password from the host, never commit it)
- `status.txt`: state (`running`, `rolled back`, `failed`, `waiting for first image`, `expired`), running image, message.
- `logs.txt`: last 200 lines of the app's stdout/stderr (refreshed every ~2 min).
- `failed-deploy-logs.txt`: logs of the last image that failed its health check.
- `history.txt`: deploys and rollbacks.

```bash
curl -su sudan-customs:"$STATUS_PASSWORD" https://sudan-customs.apps.itcasd.com/_deploy/status.txt
curl -su sudan-customs:"$STATUS_PASSWORD" https://sudan-customs.apps.itcasd.com/_deploy/logs.txt
```
After a push: wait for the Actions run to go green, then ~2 min, then read `status.txt`.

## Setup (once)
1. Add the two files below to the repo (adapt the Dockerfile to the app; keep port 8080 and `/data`).
2. Push to `main`; check the Actions run is green.
3. GitHub → your profile → Packages → this package → Package settings → Change visibility → **Public**.
4. Read `status.txt` until it says `running`.

### `Dockerfile` (PHP + Apache; for another stack keep the same contract)
```dockerfile
FROM php:8.3-apache
# Apache on 8080, not 80.
RUN sed -i 's/^Listen 80$/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/<VirtualHost \*:80>/<VirtualHost *:8080>/' /etc/apache2/sites-available/000-default.conf \
 && a2enmod rewrite
# pdo_sqlite is built in. Add extensions if the app needs them, e.g.:
# RUN docker-php-ext-install mysqli
# Composer dependencies, if there is a composer.json:
# COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
# COPY composer.json composer.lock /var/www/html/
# RUN composer install --no-dev --no-interaction --prefer-dist --working-dir=/var/www/html
COPY . /var/www/html/
RUN mkdir -p /data && chown -R www-data:www-data /data
EXPOSE 8080
```

### `.github/workflows/deploy.yml`
```yaml
name: deploy
on:
  push:
    branches: [main]
permissions:
  contents: read
  packages: write
jobs:
  image:
    runs-on: ubuntu-latest
    steps:
      - uses: actions/checkout@v4
      - id: name
        run: echo "image=ghcr.io/${GITHUB_REPOSITORY,,}:latest" >> "$GITHUB_OUTPUT"
      - uses: docker/login-action@v3
        with:
          registry: ghcr.io
          username: ${{ github.actor }}
          password: ${{ secrets.GITHUB_TOKEN }}
      - uses: docker/build-push-action@v6
        with:
          context: .
          push: true
          tags: ${{ steps.name.outputs.image }}
```
The published image must be exactly `ghcr.io/mester2001/sudan-customs:latest`. If the repo is renamed, tell the host.

### Laravel (instead of the plain PHP `Dockerfile` above)
Push the whole project with git (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/`,
`storage/`); a web upload of loose files is not a project. Same workflow file.

```dockerfile
FROM node:22-alpine AS assets
WORKDIR /app
COPY package*.json ./
RUN npm ci
COPY . .
RUN npm run build

FROM php:8.3-apache
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:8080>/; s#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
 && a2enmod rewrite
COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .
COPY --from=assets /app/public/build public/build
RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/* \
 && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
 && rm -rf storage && ln -s /data/storage storage && rm -f .env \
 && chown -R www-data:www-data bootstrap/cache
ENV APP_ENV=production APP_DEBUG=false LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync \
    APP_URL=https://sudan-customs.apps.itcasd.com
COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
```

`docker-entrypoint.sh` (keeps storage, the SQLite file and `APP_KEY` in `/data`, so they survive deploys):
```sh
#!/bin/sh
set -e
mkdir -p /data/storage/app/public /data/storage/framework/cache /data/storage/framework/sessions \
         /data/storage/framework/views /data/storage/logs
[ -s /data/app.key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app.key
export APP_KEY="$(cat /data/app.key)"
[ -e /data/database.sqlite ] || touch /data/database.sqlite
chown -R www-data:www-data /data
su -s /bin/sh www-data -c 'php artisan migrate --force'   # a failed migration fails the deploy (old version keeps serving)
su -s /bin/sh www-data -c 'php artisan config:cache && php artisan view:cache' || true
exec "$@"
```
Add `php artisan storage:link` to the entrypoint if the app serves uploaded files.

## Common failures
| status.txt says | Cause | Fix |
|---|---|---|
| `waiting for first image` + `denied` / `unauthorized` | package still private | setup step 3 |
| `waiting for first image` + `not found` | Actions did not publish, or another image name | check the Actions run and the tag |
| `failed` / `rolled back`, logs show nothing listening | app not on 8080 | Dockerfile `Listen 8080` |
| `failed` / `rolled back`, `No application encryption key` | entrypoint not used | Laravel section above |
| `failed` / `rolled back`, logs show 500s | PHP error on `/` | read `failed-deploy-logs.txt`, fix, push |
| data gone after a deploy | written outside `/data` | write under `DATA_DIR` |
| container restarts, `Killed` in logs | over 256m memory | use less memory |
