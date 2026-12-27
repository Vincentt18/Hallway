# Hallway

Hallway is a school-only social networking system built with Laravel 12, Blade, Tailwind CSS, Alpine.js, vanilla JavaScript, and GSAP.

## Requirements

- PHP 8.4.1+ with the GD extension (JPEG, PNG and WebP support) and the EXIF extension
  (several bundled Symfony 8 libraries need PHP 8.4.1)
- Composer
- MySQL 8+ or SQLite for local development
- Node.js 20+
- npm

## Installation

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
```

For local development, configure `.env`, create the database, then run:

```bash
php artisan migrate
php artisan db:seed
php artisan storage:link
npm run dev
php artisan serve
```

`db:seed` creates demo-only users with the shared password `password` and sample
content. It is for local development only. The seeder refuses to run when
`APP_ENV=production`.

## Production deployment

For a full walkthrough on a single Ubuntu server (Nginx, PHP 8.4, MySQL, HTTPS, cron,
backups and an update script), follow [docs/DEPLOYMENT.md](docs/DEPLOYMENT.md). The
checklist below is the short version. To host on Vercel with an outside database and
S3-compatible storage instead, follow [docs/DEPLOY-VERCEL.md](docs/DEPLOY-VERCEL.md).

1. Create a production `.env` on the server. Do not copy a developer's `.env` or
   `APP_KEY`. Set `APP_ENV=production`, `APP_DEBUG=false`, `APP_NAME=Hallway`,
   `APP_URL=https://your-domain.example`, and `LOG_LEVEL=warning`.
2. Configure MySQL using production-only database credentials:
   `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`,
   and `DB_PASSWORD`.
3. Configure a real SMTP provider using `MAIL_MAILER=smtp`, `MAIL_SCHEME=smtp`,
   `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, and
   `MAIL_FROM_ADDRESS`. Verification and password-reset emails cannot be
   delivered by the local `log` mailer.
4. Require HTTPS and set `SESSION_SECURE_COOKIE=true`. Keep
   `SESSION_ENCRYPT=true` for session data. Set `TRUSTED_PROXIES` to the exact
   proxy/load-balancer IPs or CIDRs, comma-separated; do not trust arbitrary
   clients.
   New passwords must be at least 10 characters (12 for `app:create-admin`).
   In production they are also checked against known data breaches using the
   Have I Been Pwned range API: only the first five characters of the password's
   SHA-1 hash leave the server. The server needs outbound HTTPS to
   `api.pwnedpasswords.com`; if it can't connect, passwords are accepted. Set
   `PASSWORD_BREACH_CHECK=false` to turn the check off.
5. On the server, generate a unique key and migrate without demo data:

   ```bash
   php artisan key:generate
   php artisan migrate --force
   php artisan app:create-admin
   ```

   The interactive admin command marks the new administrator as verified, so you
   can sign in even before SMTP is working. Do not run `php artisan db:seed` or
   `php artisan migrate --seed` in production.
6. Build assets and cache configuration on the server after setting its
   environment:

   ```bash
   npm ci
   npm run build
   php artisan config:cache
   php artisan route:cache
   ```

7. Keep these running and protected after launch:

   - **Queue worker (optional today).** Nothing is queued yet: notifications are saved
     immediately and mail is sent during the request. If you later queue mail or jobs,
     `QUEUE_CONNECTION=database` needs a worker kept alive by Supervisor or systemd.
     Example Supervisor program:

     ```ini
     [program:hallway-worker]
     command=php /var/www/hallway/artisan queue:work --sleep=3 --tries=3 --max-time=3600
     user=www-data
     autostart=true
     autorestart=true
     stopwaitsecs=3600
     ```

     Run `php artisan queue:restart` after every deploy so workers load the new code.
   - **Scheduler.** Old notifications, activity logs, expired password reset
     links and failed jobs are cleaned up daily (see `routes/console.php`). This
     only runs if cron calls the scheduler every minute:

     ```cron
     * * * * * cd /var/www/hallway && php artisan schedule:run >> /dev/null 2>&1
     ```

     Preview what the clean-up would delete with `php artisan app:prune --dry-run`, and
     which unused uploaded files it would remove with `php artisan media:clean-orphans --dry-run`.
   - **Backups.** Back up the MySQL database and `storage/app` (private group files,
     chat images and private post images live there) at least daily, keep copies
     off the server, and test a restore once before launch.
   - **Monitoring.** Point an uptime checker at `/up`, and send errors to a
     tracker such as Sentry or Flare so failures are seen without reading logs.
   - **Dependencies.** Run `composer audit` and `npm audit` regularly and apply
     patch updates promptly.

For email verification outside local development, set `MAIL_HOST`, `MAIL_PORT`,
`MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_SCHEME`, and `MAIL_FROM_ADDRESS` to the
values provided by your SMTP service. The `.env.example` values are placeholders;
verification emails will not be delivered until replaced with real provider settings.

After deploying the private-media changes to an existing installation, preview and
move legacy private post images, chat images, and group files with:

```bash
php artisan media:secure-private --dry-run
php artisan media:secure-private
```

Uploaded photos are re-saved without metadata (such as the GPS location where a
phone photo was taken). To clean photos that were uploaded before this was added:

```bash
php artisan media:strip-metadata --dry-run
php artisan media:strip-metadata
```

For a production asset build:

```bash
npm run build
php artisan optimize
```

## Demo accounts (local development only)

All accounts use the password `password`.
These accounts are created only by the non-production demo seeder and must never
be deployed.

| Role | Email |
|---|---|
| Admin | `admin@school.test` |
| Teacher | `teacher1@school.test` |
| Student | `student1@school.test` |

## Features

- Approved school accounts and role middleware
- Profiles, privacy settings, friends, and people suggestions
- Posts, images, comments, replies, likes, and pinned announcements
- Direct and group messaging with polling
- Groups, memberships, moderation roles, and file sharing
- Events, calendars, and RSVPs
- Polls, lost-and-found, and private suggestions with admin-visible sender identity
- Notifications and global search
- Content reports and admin moderation
- Bad-word filtering and activity logs
- CSV student roster import
- Responsive desktop/mobile layouts and dark mode

## Future improvements

- WebSocket-powered real-time chat
- Push notifications
- Full-text search
- Multi-school tenancy
- Image moderation and malware scanning
- Audit exports and stronger moderation queues
