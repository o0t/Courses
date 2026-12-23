<div align="center">

<img src="public/images/logo.png" alt="Raqeeb" height="64">

# Raqeeb Courses

**A bilingual (Arabic / English) online learning platform built with Laravel 13.**

Teachers publish courses with video, file, text, quiz and code-exercise lessons. Students learn, track their progress, earn certificates and take part in discussions. Admins run the whole platform from one panel.

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3%2B-777BB4?logo=php&logoColor=white)
![Tests](https://img.shields.io/badge/tests-264%20passing-2fb344)
![License](https://img.shields.io/badge/license-MIT-blue)

</div>

![Home page](docs/screenshots/home.jpg)

## Highlights

- **Two languages, both directions.** Every page works in Arabic (right to left) and English, and teachers can write an Arabic version of each course.
- **Real learning flow.** Lessons complete themselves, a progress bar shows how far you are, and when a video ends a countdown opens the next lesson.
- **Interactive lessons.** Quizzes with instant scoring and code exercises that run tests in the browser.
- **Search everything.** One box finds courses, lessons, paths, articles and projects in both languages, with suggestions while typing.
- **Certificates.** Finishing a course issues a certificate with a public verification link and a PDF download.
- **Simulated payments.** Paid courses, checkout, coupons, invoices, refunds, platform revenue and teacher earnings, with no real payment gateway.
- **Public demo mode.** One-click demo accounts, uploads turned off, and all data reset on a schedule with a countdown banner.

## Screenshots

| Course catalog | Course page in Arabic |
|---|---|
| ![Course catalog](docs/screenshots/catalog.jpg) | ![Course page in Arabic](docs/screenshots/course-arabic.jpg) |
| **Lesson with progress** | **Countdown to the next lesson** |
| ![Lesson](docs/screenshots/lesson.jpg) | ![Next lesson countdown](docs/screenshots/next-lesson.jpg) |
| **Teacher lesson analytics** | **Admin panel** |
| ![Teacher analytics](docs/screenshots/teacher-analytics.jpg) | ![Admin panel](docs/screenshots/admin.jpg) |

![Certificate](docs/screenshots/certificate.jpg)

## Features

<details open>
<summary><strong>Students</strong></summary>

- Browse and filter courses by level, category, programming language and price
- Learning paths that order courses for one goal
- Video, PDF, text, quiz and code-exercise lessons
- Automatic lesson completion, course progress and a learning streak
- Comments with replies and likes, private notes, saved lessons
- Projects and articles to share with others
- "My activity" page with likes, replies and notes
- Certificates with a verification link and PDF download
- Support tickets, signed-in devices, invoices

</details>

<details>
<summary><strong>Teachers</strong></summary>

- Create courses with sections, reorder lessons, upload video and files
- Quiz and code-exercise builders
- Send a course for admin review before it goes live
- Course overview and lesson analytics: where students stop and how they score
- Arabic translations of the course and every lesson, side by side with the original
- Assistants, project reviews, pricing and earnings

</details>

<details>
<summary><strong>Admins</strong></summary>

- Dashboard, users (suspend, roles), courses and review queue
- Categories, learning paths, testimonials, site settings and announcements
- Revenue, refunds and coupons
- Support tickets and an activity log

</details>

## Tech stack

- **Back end:** Laravel 13, PHP 8.3+, MySQL, spatie/laravel-permission, spatie/laravel-tags, HTML Purifier
- **Front end:** Blade, [Tabler](https://tabler.io) (Bootstrap 5), Boxicons, TinyMCE, small vanilla JavaScript modules
- **Storage:** lesson files on the server, Amazon S3 or MinIO, chosen in `.env`
- **Tests:** PHPUnit, 264 unit and feature tests

## Getting started

Requirements: PHP 8.3+ (`pdo_mysql`, `fileinfo`, `gd`), Composer 2, Node 20+, MySQL 8 or MariaDB 10.6+.

```bash
git clone https://github.com/o0t/Courses.git
cd Courses
composer install
npm install && npm run build
cp .env.example .env
php artisan key:generate
# set DB_* in .env, then:
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

### Demo accounts

With `DEMO_ACCOUNTS=true` the sign-in page shows one button per role. Otherwise sign in with the email as the password:

| Role | Email |
|---|---|
| Student | `student@student.com` |
| Teacher | `test@test.com` |
| Assistant | `assistant@raqeeb.test` |
| Admin | `admin@admin.com` |

These accounts exist only in the seeded demo data.

## Configuration

| Setting | Values | What it does |
|---|---|---|
| `STORAGE_TYPE_DATA` | `SERVER`, `S3`, `MINIO` | Where lesson files and intro videos are stored. `S3` uses the `AWS_*` settings (add `AWS_ENDPOINT` for S3-compatible services); `MINIO` uses the `MINIO_*` settings. |
| `DEMO_ACCOUNTS` | `true`, `false` | Public demo mode: one-click sign-in, uploads turned off, data reset on a schedule. |
| `DEMO_RESET_HOURS` | `1, 2, 3, 4, 6, 8, 12, 24` | Hours between demo data resets. |

## Running it as a public demo

1. In `.env`: `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://your-domain`, `DEMO_ACCOUNTS=true`, `SESSION_DRIVER=database`, `SESSION_SECURE_COOKIE=true`.
2. Deploy:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci && npm run build
   php artisan migrate:fresh --seed --force
   php artisan storage:link
   php artisan optimize
   ```
3. Point the web root at `public/` and turn on HTTPS.
4. Add the scheduler so the demo resets itself:
   ```
   * * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
   ```
   You can also reset it by hand with `php artisan demo:reset`.

For a real (non-demo) site, set `DEMO_ACCOUNTS=false` and run `php artisan migrate --force` without seeding. Raise the PHP upload limits (`upload_max_filesize`, `post_max_size`) to match `CONTENT_MAX_VIDEO_KB`.

## Tests

```bash
php artisan test
```

## License

Raqeeb Courses is open-source software under the [MIT license](LICENSE).

## Credits

- Interface based on [Tabler](https://tabler.io) v1.0.0-beta19 (MIT), in `public/assets`
- Icons: [Boxicons](https://boxicons.com) (MIT)
- Rich text editor: [TinyMCE](https://www.tiny.cloud) (MIT, loaded from the Tabler CDN build)
- Built with [Laravel](https://laravel.com) (MIT)
- Technology names and logos in the demo course images belong to their owners and are used only to name each course's topic.
