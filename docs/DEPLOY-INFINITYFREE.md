# Putting Hallway on InfinityFree

InfinityFree's free plan is a simple PHP host. It has PHP 8.4, MySQL and HTTPS. It has no SSH, Composer, cron, email service or symbolic links. The `dist` package is built for those limits:

- **Everything is installed already.** The PHP packages (`vendor/`) and the built styles and scripts come with the package.
- **One file sets up the database.** You import `hallway.sql` in phpMyAdmin instead of running migrations.
- **Photos work without symbolic links.** The `.htaccess` rules serve uploaded photos straight from `storage/app/public`.
- **The nightly clean-up runs without cron.** The first visit of each day runs it.
- **Sign-up works without email.** New accounts skip the "confirm your email" step until you connect an email service.

## 1. Build the package (on your computer)

You need XAMPP with **MySQL started**, Composer and Node.js. Then run this in the project folder:

```
composer build:infinityfree
```

To choose the first admin's email address instead, run this:

```
php scripts/build-infinityfree.php --admin-email=you@your-school.edu
```

It creates the `dist` folder:

| In `dist` | What it is |
| --- | --- |
| `htdocs/` | The website. Upload the **contents** of this folder into InfinityFree's `htdocs`. |
| `hallway.sql` | The database. Import it in phpMyAdmin. |
| `ADMIN-LOGIN.txt` | The first administrator's email and password. Keep it private. |
| `hallway-infinityfree.zip` | The same files as `htdocs/`, in one file, for moving or backing up. |

Every build makes a new secret key, a new admin password and a fresh database file, so use files from the same build together.

## 2. Create the site and the database (InfinityFree control panel)

1. Create a hosting account, with a free subdomain such as `your-site.infinityfreeapp.com`.
2. Open **MySQL Databases** and create a database, for example `hallway`. Write down these five things: the **MySQL host name** (like `sql123.infinityfree.com`, *not* `localhost`), the **database name** (like `if0_12345678_hallway`), the **user name** (like `if0_12345678`), the **password** (your vPanel password, shown under "Account details") and the port (`3306`).
3. Click **phpMyAdmin** next to the database. Open the **Import** tab, choose `dist/hallway.sql` and click **Import**. You should see about 40 tables.

## 3. Fill in `.env`

Open `dist/htdocs/.env` in a text editor (Notepad works). Change the lines marked `<- change`:

```
APP_URL=https://your-site.infinityfreeapp.com
APP_TIMEZONE=Asia/Manila
DB_HOST=sql123.infinityfree.com
DB_DATABASE=if0_12345678_hallway
DB_USERNAME=if0_12345678
DB_PASSWORD=your-vpanel-password
```

Leave `APP_KEY` as it is. It must match the build that made `hallway.sql`.

## 4. Upload the files

Use **FileZilla**. The online File Manager is slow with thousands of files, and it limits uploads to 10 MB.

1. In the control panel, open **FTP Details** for the host name, user name and password. Connect with FileZilla on port 21.
2. Open the `htdocs` folder on the server. Delete InfinityFree's sample files, `index2.html` and similar.
3. Upload **everything inside** `dist/htdocs` into `htdocs`, including `.env` and `.htaccess`. If FileZilla hides files starting with a dot, choose **Server > Force showing hidden files**.

When it's done, `htdocs` should contain `app/`, `bootstrap/`, `config/`, `public/`, `storage/`, `vendor/`, `.env`, `.htaccess` and the rest. `public/` should **not** be the only folder there.

The upload takes a while: about 10,000 files. If FileZilla reports failed transfers at the end, choose **Transfer > Process queue** again until none are left.

## 5. Sign in

1. Open your site. New sites can take up to 72 hours to appear everywhere, but usually it's a few minutes.
2. Sign in with the email and password from `ADMIN-LOGIN.txt`.
3. Go to **Settings** and change the email to your real address and the password to one only you know. Then delete `ADMIN-LOGIN.txt`.
4. In **Admin > Settings**, set the school name and logo.

Students can now create accounts. Accounts without a matching student ID in the roster wait for an admin to approve them (**Admin > Users**).

## Email (optional, but recommended)

InfinityFree has no email service, so out of the box:

- New accounts don't need to confirm their email.
- **"Forgot password" emails are not sent.** They're only written to `storage/logs/laravel.log`.

To send real email, use an outside SMTP service on port **587**, the only email port InfinityFree allows. Brevo is a good choice: its free plan sends 300 emails a day. Gmail with an app password also works. In `htdocs/.env`, replace the email lines:

```
EMAIL_VERIFICATION=true
MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp-relay.brevo.com
MAIL_PORT=587
MAIL_USERNAME=your-brevo-login
MAIL_PASSWORD=your-brevo-smtp-key
MAIL_FROM_ADDRESS=an-address-you-verified-in-brevo@your-school.edu
```

## Updating the site later

1. Build again with `composer build:infinityfree`.
2. Copy the database and URL lines **and the `APP_KEY`** from the old `.env` on the server into the new `dist/htdocs/.env`. A different key signs everyone out, and that's all it does.
3. Upload `app/`, `bootstrap/`, `config/`, `database/`, `public/`, `resources/`, `routes/` and `vendor/` again. **Don't** upload `storage/`, because it holds everyone's photos and files.
4. If the update has new database migrations, you can't run them on InfinityFree. Either make the same change in phpMyAdmin, or export your data, then import a fresh `hallway.sql` and re-import the data. **Don't** import a fresh `hallway.sql` over a live site: it replaces every table.

## When something goes wrong

| What you see | What to do |
| --- | --- |
| **500 error** on every page | Check `.env` arrived (FileZilla: force showing hidden files) and the database lines are right. Turn on `APP_DEBUG=true` for a minute to see the error, then turn it off again. |
| **"No such file or directory … vendor/autoload.php"** | `vendor/` didn't finish uploading. Upload it again. |
| A page with **no styling** | `APP_URL` must be your real address, with `https://`. |
| **419 "Page expired"** right after signing in | Open the site with `https://`, and use the same address as `APP_URL`. |
| **Photos don't show** | Check `htdocs/.htaccess` is there, unchanged. |
| The InfinityFree **"Website not found"** page | The domain is still being set up. Wait, or clear your browser cache. |

## What doesn't work on the free plan

- **Real-time features:** chat still works, but by checking for new messages every few seconds, as it does everywhere.
- **Heavy use:** the free plan limits how much a site can do per day and per minute. That's fine for a demo or a capstone defense. A whole school using it every day may hit the limits, and then InfinityFree briefly suspends the site. For real daily use, choose a paid host or Vercel (see `docs/DEPLOY-VERCEL.md`).
