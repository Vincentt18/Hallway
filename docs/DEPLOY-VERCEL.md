# Deploying Hallway on Vercel

This guide puts Hallway on [Vercel](https://vercel.com). Vercel runs the PHP code, but it
keeps no files and no database of its own, so you connect three outside services:

| What | Why | Suggested (free tiers exist) |
|---|---|---|
| **MySQL database** | Accounts, posts, chats… | TiDB Cloud Serverless, Aiven for MySQL |
| **S3-compatible storage**, two buckets | Uploaded photos and files | Cloudflare R2 (no download fees), AWS S3, Backblaze B2 |
| **Email (SMTP)** | Email verification and password resets | Brevo, Mailgun, Postmark, Amazon SES, your school's Google Workspace / Microsoft 365 |

Plan for about an hour. If you'd rather run everything on one server instead, use
[DEPLOYMENT.md](DEPLOYMENT.md) (VPS guide).

Throughout, replace these placeholders with your own values:

| Placeholder | Meaning |
|---|---|
| `hallway.example.edu` | The web address students will use (or the `….vercel.app` address Vercel gives you) |
| `ACCOUNT_ID` | Your Cloudflare account ID |

---

## How Hallway runs on Vercel

You don't need to change any code: the repository already contains what Vercel needs.

- **`vercel.json`** sends every request to `api/index.php` (which starts Laravel), serves
  the built CSS, JavaScript and icons directly, sets the settings that are the same for
  every Vercel install, and runs the nightly clean-up at 03:00 Manila time (19:00 UTC).
- **`api/php.ini`** sets PHP's upload size.
- **`.vercelignore`** stops your `.env`, local database and uploads from ever being sent to
  Vercel.

Things that work differently from a normal server:

| On a normal server | On Vercel |
|---|---|
| Uploads are saved on the server's disk | Uploads go to your buckets. Private files (chat pictures, photos in private and group posts, group files) are handed out through links that stop working after 5 minutes, and only after Hallway has checked the person may see them. |
| Group files up to 10 MB | **Up to 4 MB**, and everything uploaded at once (such as the photos of one post) must add up to less than 4 MB. Vercel refuses bigger requests. People see a friendly message before anything is sent. |
| Photos are redrawn, which removes location data and scales them down | Vercel's PHP has no image library, so location data, camera details and comments are **cut out of the file** instead. Photos keep their size (at most 2 MB each). |
| A cron job runs the nightly clean-up | Vercel Cron calls `/cron/maintenance` with a secret. |
| Logs are written to `storage/logs` | Logs appear in Vercel under **Logs**. |

**Cost:** Vercel's free *Hobby* plan is for personal, non-commercial projects; check
whether your school's use needs the *Pro* plan. Every open Hallway tab asks the server for
new messages and notifications every few seconds, and each of those counts as a request.

---

## 1. Create the database

**TiDB Cloud Serverless** (MySQL-compatible) as an example:

1. Sign up at <https://tidbcloud.com> and create a **Serverless** cluster in the region
   nearest your school (for the Philippines, Singapore).
2. Click **Connect**, choose **General** as the connection type, and create a password.
3. Note the **host**, **port** (4000), **user** (it looks like `xxxx.root`) and password.
4. Open **SQL Editor** and run `CREATE DATABASE hallway;`

Any other hosted MySQL 8 works the same way. These services only accept encrypted
connections, which is what `MYSQL_ATTR_SSL_CA` in step 4 is for.

## 2. Create the storage buckets

**Cloudflare R2** as an example. You need **two** buckets: one anyone can read (profile
pictures, public post photos, event covers, Lost & found photos, the logo) and one nobody
can read directly (everything private).

1. In the Cloudflare dashboard open **R2 Object Storage** and create a bucket called
   `hallway-public`, then one called `hallway-private`.
2. Open `hallway-public` → **Settings** → **Public access**. Either connect a custom
   domain such as `media.hallway.example.edu` (best), or allow the `r2.dev` address.
   Copy the public address: this is `AWS_URL`.
3. **Leave `hallway-private` without public access.**
4. Back on the R2 page, click **Manage API tokens** → **Create API token**: permission
   **Object Read & Write**, applied to **only these two buckets**. Copy the
   **Access Key ID** and **Secret Access Key** (the secret is only shown once) and the
   endpoint, `https://ACCOUNT_ID.r2.cloudflarestorage.com`.

You don't need any CORS settings: files are uploaded through Hallway, not straight from the
browser.

**Using AWS S3 instead?** Create the two buckets in one region, keep *Block Public Access*
on for the private one, and on the public one turn it off and add a bucket policy that
allows `s3:GetObject` for everyone. Create an IAM user with read and write access to both
buckets only. Leave `AWS_ENDPOINT` empty, set `AWS_USE_PATH_STYLE_ENDPOINT=false`, and set
`AWS_URL` to `https://hallway-public.s3.REGION.amazonaws.com`.

## 3. Create the tables and the first administrator (from your computer)

Vercel has no command line, so run these once from your own computer, pointed at the new
database. In the project folder create a file called **`.env.production`** (git and Vercel
both ignore it) by copying `.env.example`, and change these lines:

```dotenv
APP_ENV=production
DB_CONNECTION=mysql
DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=hallway
DB_USERNAME=xxxx.root
DB_PASSWORD="your database password"
MYSQL_ATTR_SSL_CA=
```

For `MYSQL_ATTR_SSL_CA` on your computer, point it at a CA bundle. On Windows with XAMPP:
download <https://curl.se/ca/cacert.pem> and use its full path, such as
`C:/xampp/php/extras/ssl/cacert.pem`.

Then:

```bash
php artisan migrate --env=production --force
php artisan app:create-admin --env=production
```

`app:create-admin` asks for a name, email and password (at least 12 characters) and marks
the account as verified, so you can sign in even before email works.

Never run `php artisan db:seed` against this database: it creates demo accounts whose
password is `password`.

Keep `.env.production`: you'll use it again whenever an update adds a migration.

## 4. Import the project into Vercel

1. Push the code to GitHub (or GitLab / Bitbucket).
2. In Vercel click **Add New → Project** and import the repository.
3. **Framework Preset:** *Other*. Leave the build and output settings alone:
   `vercel.json` sets them.
4. Open **Environment Variables** and add the values below, before the first deploy.

```dotenv
APP_NAME=Hallway
APP_KEY=base64:...                     # see below
APP_URL=https://hallway.example.edu
APP_TIMEZONE=Asia/Manila

DB_CONNECTION=mysql
DB_HOST=gateway01.ap-southeast-1.prod.aws.tidbcloud.com
DB_PORT=4000
DB_DATABASE=hallway
DB_USERNAME=xxxx.root
DB_PASSWORD=your-database-password
MYSQL_ATTR_SSL_CA=/etc/pki/tls/certs/ca-bundle.crt

AWS_ACCESS_KEY_ID=your-access-key-id
AWS_SECRET_ACCESS_KEY=your-secret-access-key
AWS_DEFAULT_REGION=auto
AWS_BUCKET=hallway-public
AWS_PRIVATE_BUCKET=hallway-private
AWS_URL=https://media.hallway.example.edu
AWS_ENDPOINT=https://ACCOUNT_ID.r2.cloudflarestorage.com
AWS_USE_PATH_STYLE_ENDPOINT=true

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.your-provider.example
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD=your-smtp-password
MAIL_FROM_ADDRESS=no-reply@hallway.example.edu
MAIL_DAILY_LIMIT=300                   # your email plan's daily limit (Brevo free: 300)

SESSION_ENCRYPT=true
CRON_SECRET=a-long-random-string       # see below
```

- **`APP_KEY`:** run `php artisan key:generate --show` on your computer and paste the
  result. Keep a copy somewhere safe: changing it later signs everyone out and makes
  encrypted data unreadable.
- **`CRON_SECRET`:** any long random string, for example from
  `php -r "echo bin2hex(random_bytes(32));"`. Vercel sends it to `/cron/maintenance`
  automatically; without it the nightly clean-up does nothing.
- **`MAIL_DAILY_LIMIT`:** how many emails your email service sends a day. The admin
  dashboard counts every email Hallway sends and warns at 80%. Once the limit is reached,
  new students are told their verification email will come tomorrow (they tap *Resend*)
  instead of signing-up failing. Open registration one class or grade at a time to spread
  sign-ups out.
- **`MYSQL_ATTR_SSL_CA`:** the path above is the CA bundle inside Vercel's servers. Use it
  exactly as written.
- **Don't add `APP_DEBUG=true`.** An error page would then show your settings, including
  passwords, to anyone.

The rest (`MEDIA_PUBLIC_DISK=s3`, `MEDIA_PRIVATE_DISK=s3-private`, the 4 MB upload limit,
`QUEUE_CONNECTION=sync`, logs to Vercel, `TRUSTED_PROXIES=*`…) is already in `vercel.json`.
`TRUSTED_PROXIES=*` is safe here because visitors can only reach Hallway through Vercel; on
a normal server, follow the VPS guide instead.

5. Click **Deploy**. The first build takes a few minutes: Vercel installs the PHP packages,
   builds the CSS and JavaScript, and starts the site.

## 5. Use your own web address

In the project's **Settings → Domains**, add `hallway.example.edu` and create the DNS
record Vercel shows you. HTTPS is set up automatically. Then make sure `APP_URL` matches the
address exactly (with `https://`) and redeploy: **Deployments → … → Redeploy**.

## 6. Check everything works

1. Open the site and sign in as the administrator.
2. Register a test student account with an address you can read, and confirm the
   verification email arrives.
3. Upload a profile picture: it should show at once, and appear in the `hallway-public`
   bucket.
4. Send a picture in a chat: it should show for both people, and appear in
   `hallway-private`.
5. In Vercel open **Settings → Cron Jobs** and click **Run** next to `/cron/maintenance`. The
   log should show `{"ok":true,…}`.

Then set up the school as in step 11 of [DEPLOYMENT.md](DEPLOYMENT.md#11-set-up-the-school):
school name and logo, the student roster, teachers and banned words. Delete your test
account afterwards.

---

## Updating the site later

Push to the branch Vercel watches (usually `main` or `master`); Vercel builds and switches
over by itself. If the update added a migration (a new file in `database/migrations`),
run it from your computer **before** pushing:

```bash
php artisan migrate --env=production --force
```

Adding a column or table first is harmless to the running version; pushing first would
leave the new code looking for something that isn't there yet.

If something goes wrong, **Deployments → (an older deployment) → … → Promote** puts the
previous version back straight away.

## Moving an existing Hallway from a server

1. Export the server's database (`mysqldump`) and import it into the new database.
2. Copy the files: everything in `storage/app/public` goes into `hallway-public`, and
   everything in `storage/app/private` goes into `hallway-private`, keeping the folder
   names (`avatars/…`, `messages/…`). With [rclone](https://rclone.org), for example:
   `rclone copy storage/app/public r2:hallway-public` and
   `rclone copy storage/app/private r2:hallway-private`.
3. Use the server's `APP_KEY` on Vercel, so everyone stays signed in and encrypted data
   stays readable.

---

## Troubleshooting

| Problem | What to check |
|---|---|
| Any error page | Vercel → **Logs**. The full error is there. |
| "No application encryption key" | `APP_KEY` is missing. Add it and redeploy. |
| Database connection errors | The `DB_*` values, and that `MYSQL_ATTR_SSL_CA` is set exactly as above. |
| "419 Page expired" when signing in | `APP_URL` doesn't match the address in the browser (including `https://`). |
| Uploads fail with an error | The `AWS_*` values, and that the API token can write to both buckets. |
| Public pictures don't load | `AWS_URL` must be the bucket's public address, and public access must be on for `hallway-public`. |
| Private pictures or group files don't load | `AWS_PRIVATE_BUCKET` and the API token's access to `hallway-private`. |
| "Vite manifest not found" | The `vercel` script in `composer.json` builds the CSS and JavaScript for the PHP code; check the build log for npm errors. |
| No emails | The `MAIL_*` values. Some providers need the sender address or domain verified first. |
| Nightly clean-up doesn't run | `CRON_SECRET` is set, and the cron job shows in **Settings → Cron Jobs**. |
