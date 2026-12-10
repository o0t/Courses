# Raqeeb Courses

An online courses platform built on Laravel 13: teachers publish courses with sections and video, file or text lessons; students subscribe, comment, take notes, and post projects and articles; admins manage users, courses, categories and reports.

## Requirements

- PHP 8.3+ with `pdo_mysql`, `fileinfo`, `gd`
- Composer 2, Node 20+
- MySQL 8 (or MariaDB 10.6+)

## Local setup

```bash
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Seeded accounts (password equals the email): `admin@admin.com` (admin), `test@test.com` (teacher).

## Production

1. In `.env` set:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`
   - `LOG_LEVEL=warning`, `SESSION_SECURE_COOKIE=true`, `SESSION_ENCRYPT=true`
   - database credentials
   - `STORAGE_TYPE_DATA=SERVER` to keep lesson files on the server, or `S3` plus the `MINIO_*` values for MinIO/S3
2. Deploy:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan optimize
   ```
3. Do not run the seeders in production: they create demo accounts.
4. Raise PHP upload limits for videos (`upload_max_filesize`, `post_max_size`) and the web server body size (e.g. nginx `client_max_body_size`) to match `CONTENT_MAX_VIDEO_KB`.
5. Point the web root at `public/`. Lesson files live in `storage/app/private` and are only streamed to the course owner and subscribers.

## Tests

```bash
php artisan test
```

## License

Raqeeb Courses is open-source software under the [MIT license](LICENSE).

## Credits

- Interface based on [Tabler](https://tabler.io) v1.0.0-beta19 (MIT), in `public/assets`
- Icons: [Boxicons](https://boxicons.com) (MIT)
- Alerts: [SweetAlert2](https://sweetalert2.github.io) (MIT)
- Built with [Laravel](https://laravel.com) (MIT)
- Technology names and logos in the demo course images belong to their owners and are used only to name each course's topic.
