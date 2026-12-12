-- The test database, so "docker compose exec app php artisan test" works.
CREATE DATABASE IF NOT EXISTS nataye_lms_test CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
GRANT ALL PRIVILEGES ON nataye_lms_test.* TO 'nataye'@'%';
