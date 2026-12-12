#!/bin/sh
# First run: install dependencies, create .env, build assets, set up the
# database with demo data. Later runs only apply new migrations.
set -e
cd /var/www/html

[ -f .env ] || { cp .env.example .env; php -r '$e=file_get_contents(".env"); foreach (["DB_HOST"=>"mysql","DB_PASSWORD"=>"secret","APP_URL"=>"http://localhost:8000"] as $k=>$v) { $e=preg_replace("/^$k=.*/m","$k=$v",$e); } file_put_contents(".env",$e);'; }
[ -d vendor ] || composer install --no-interaction --prefer-dist
grep -q '^APP_KEY=base64' .env || php artisan key:generate --force
[ -f public/build/manifest.json ] || { npm ci && npm run build; }

until php -r 'try { new PDO("mysql:host=".getenv("DB_HOST").";dbname=".getenv("DB_DATABASE"), getenv("DB_USERNAME"), getenv("DB_PASSWORD")); } catch (Throwable $e) { exit(1); }'; do
    echo "Waiting for MySQL…"; sleep 2
done

if [ "$(php artisan migrate:status 2>/dev/null | grep -c Ran)" = "0" ]; then
    php artisan migrate --seed --force
else
    php artisan migrate --force
    php artisan db:seed --class=AccessSeeder --force
fi

exec php artisan serve --host=0.0.0.0 --port=8000
