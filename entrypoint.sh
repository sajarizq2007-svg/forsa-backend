#!/bin/bash
set -e

# إنشاء رابط ملفات التخزين لصور الـ Avatars
php artisan storage:link || true

# تشغيل التهجير تلقائياً مع السيرفر
php artisan migrate --force

# تشغيل الـ Caches لتحسين الأداء
php artisan config:cache
php artisan route:cache
php artisan view:cache

# تشغيل خادم أباتشي
exec apache2-foreground