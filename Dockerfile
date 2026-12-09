# صورة الإنتاج لاستضافة sudan-customs.apps.itcasd.com (راجع GUEST-HOSTING.md)
# - PHP 8.4 لأن الحزم المقفلة في composer.lock (Symfony 8) تتطلبها
# - لا توجد مرحلة npm/Vite: التصميم ملف CSS جاهز في public/css
FROM php:8.4-apache

# Apache على المنفذ 8080، وجذر الموقع هو مجلد public في Laravel
RUN sed -i 's/Listen 80/Listen 8080/' /etc/apache2/ports.conf \
 && sed -i 's/:80>/:8080>/; s#/var/www/html#/var/www/html/public#' /etc/apache2/sites-available/000-default.conf \
 && a2enmod rewrite

COPY --from=composer:2 /usr/bin/composer /usr/bin/composer
WORKDIR /var/www/html
COPY . .

RUN apt-get update && apt-get install -y --no-install-recommends unzip && rm -rf /var/lib/apt/lists/* \
 && composer install --no-dev --no-interaction --prefer-dist --optimize-autoloader \
 && rm -rf storage && ln -s /data/storage storage && rm -f .env \
 && chown -R www-data:www-data bootstrap/cache

ENV APP_ENV=production APP_DEBUG=false APP_LOCALE=ar LOG_CHANNEL=stderr \
    DB_CONNECTION=sqlite DB_DATABASE=/data/database.sqlite \
    SESSION_DRIVER=file CACHE_STORE=file QUEUE_CONNECTION=sync \
    APP_URL=https://sudan-customs.apps.itcasd.com

COPY docker-entrypoint.sh /usr/local/bin/
RUN chmod +x /usr/local/bin/docker-entrypoint.sh
EXPOSE 8080
ENTRYPOINT ["docker-entrypoint.sh"]
CMD ["apache2-foreground"]
