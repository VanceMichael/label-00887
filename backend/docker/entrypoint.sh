#!/bin/sh
set -e

echo "Waiting for MySQL..."
while ! nc -z mysql 3306; do
  sleep 1
done
echo "MySQL is ready!"

# 确保storage目录权限
chmod -R 777 /var/www/html/storage
chmod -R 777 /var/www/html/bootstrap/cache

php artisan key:generate --force --no-interaction 2>/dev/null || true
php artisan migrate --force
php artisan db:seed --force 2>/dev/null || true

# 启动时重置所有用户为离线状态（WebSocket连接后才设为online）
php artisan tinker --execute="DB::table('users')->update(['status' => 'offline']);" 2>/dev/null || true

exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
