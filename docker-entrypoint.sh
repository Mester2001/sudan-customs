#!/bin/sh
# يحفظ التخزين وقاعدة SQLite ومفتاح التشفير في /data حتى تبقى بعد كل نشر
set -e
mkdir -p /data/storage/app/public /data/storage/framework/cache /data/storage/framework/sessions \
         /data/storage/framework/views /data/storage/logs
[ -s /data/app.key ] || php -r 'echo "base64:".base64_encode(random_bytes(32));' > /data/app.key
export APP_KEY="$(cat /data/app.key)"

FIRST_RUN=0
[ -e /data/database.sqlite ] || { touch /data/database.sqlite; FIRST_RUN=1; }
chown -R www-data:www-data /data

# فشل الترحيل يُفشل النشر (وتبقى النسخة السابقة تعمل)
su -s /bin/sh www-data -c 'php artisan migrate --force'

# أول تشغيل فقط: تعبئة البيانات التجريبية بكلمة مرور عشوائية للمدير
# (الموقع عام، فلا نستخدم كلمة المرور المعروفة "password")
if [ "$FIRST_RUN" = "1" ]; then
  ADMIN_PASSWORD="$(php -r 'echo bin2hex(random_bytes(8));')"
  su -s /bin/sh www-data -c "ADMIN_PASSWORD='$ADMIN_PASSWORD' php artisan db:seed --force"
  echo "$ADMIN_PASSWORD" > /data/admin-password.txt
  chmod 600 /data/admin-password.txt
  echo "=== FIRST RUN: admin login admin@customs.test / password: $ADMIN_PASSWORD ==="
fi

su -s /bin/sh www-data -c 'php artisan config:cache && php artisan view:cache' || true
exec "$@"
