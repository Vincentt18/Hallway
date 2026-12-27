# Deploying Hallway on a VPS

This guide puts Hallway on one Linux server, from an empty machine to a live site with
HTTPS, nightly backups and a repeatable way to ship updates. It assumes you are
comfortable typing commands over SSH, but not that you have run a server before.

You will end up with:

- **Ubuntu 24.04** running **Nginx**, **PHP 8.4 (FPM)** and **MySQL 8**
- the app in `/var/www/hallway`, run by a user called `deploy`
- HTTPS from Let's Encrypt, renewed automatically
- the scheduler (nightly clean-up) and a nightly backup, both run by cron

Throughout, replace these placeholders with your own values:

| Placeholder | Meaning |
|---|---|
| `hallway.example.edu` | The web address students will use |
| `203.0.113.10` | Your server's public IP address |
| `YOUR-ACCOUNT` | Your GitHub (or GitLab) account name |

Plan for about two hours the first time.

---

## Before you start

**Things you need**

1. **A VPS.** Any provider works (DigitalOcean, Hetzner, Vultr, Linode, AWS Lightsail…).
   Choose Ubuntu 24.04 LTS. For one school, **2 GB of RAM and 1–2 CPUs** is plenty;
   1 GB works if you add swap (step 2).
2. **A domain name** you can add DNS records to.
3. **An email-sending service** (SMTP), such as Brevo, Mailgun, Postmark, Amazon SES or
   your school's Google Workspace / Microsoft 365. **This is not optional:** new accounts
   must verify their email address before they can use Hallway, and password resets are
   sent by email. Without working SMTP, nobody except the admin you create can sign in.
4. **Your school's timezone**, for example `Asia/Manila`. It controls what "Today" means on
   the calendar and in chat. Set it before launch; changing it later shifts the times of
   everything already posted.

**Two facts that trip people up**

- Hallway needs **PHP 8.4.1 or newer**: some of the libraries it ships with require it.
  Ubuntu 24.04's own PHP is 8.3, so this guide installs PHP 8.4 from a well-known extra
  package source.
- PHP only accepts **2 MB uploads** out of the box, but group files can be up to 10 MB.
  Step 5 raises the limit; if you skip it, larger uploads fail with a confusing error.

---

## 1. Put the code somewhere the server can fetch it

The project has no remote repository yet. The easiest way to deploy and update is a
**private** repository on GitHub (or GitLab).

On your own computer, in the project folder:

```bash
# Create an empty PRIVATE repository called "hallway" on GitHub first, then:
git remote add origin git@github.com:YOUR-ACCOUNT/hallway.git
git push -u origin master
```

`.env`, `vendor/`, `node_modules/`, the local SQLite database and uploaded files are
excluded by `.gitignore`, so no secrets, demo data or demo uploads are pushed. Check with
`git status` that `.env` is not listed before you push. `package-lock.json` *is* committed,
so the server installs exactly the JavaScript packages you tested with.

> **No Git hosting?** You can copy a snapshot instead:
> `git archive --format=tar.gz -o hallway.tar.gz master`, then
> `scp hallway.tar.gz deploy@203.0.113.10:~` and unpack it into `/var/www/hallway` in step 7.
> Updates are then manual copies, so Git is strongly recommended.

---

## 2. Prepare the server

**Point your domain at the server.** In your DNS settings, add an `A` record for
`hallway.example.edu` with the value `203.0.113.10`. It can take a few minutes to an hour
to work; carry on meanwhile.

**Log in and update the system.** Your provider gives you a root password or lets you add
an SSH key when creating the server.

```bash
ssh root@203.0.113.10
apt update && apt upgrade -y
timedatectl set-timezone Asia/Manila          # your school's timezone
```

**Create the `deploy` user** that will own and run the app:

```bash
adduser deploy                                # choose a strong password
usermod -aG sudo deploy
# If you log in to root with an SSH key, let deploy use the same key:
[ -d ~/.ssh ] && rsync --archive --chown=deploy:deploy ~/.ssh /home/deploy
```

**Turn on the firewall** (allow SSH, HTTP and HTTPS only):

```bash
ufw allow OpenSSH
ufw allow 'Nginx Full' 2>/dev/null || { ufw allow 80; ufw allow 443; }
ufw --force enable
```

**Install security updates automatically:**

```bash
apt install -y unattended-upgrades
dpkg-reconfigure -plow unattended-upgrades    # answer "Yes"
```

**Only on a 1 GB server:** add 2 GB of swap so building the assets doesn't run out of memory.

```bash
fallocate -l 2G /swapfile && chmod 600 /swapfile && mkswap /swapfile && swapon /swapfile
echo '/swapfile none swap sw 0 0' >> /etc/fstab
```

From now on, log in as `deploy`, not root:

```bash
exit
ssh deploy@203.0.113.10
```

> **Optional hardening:** once `ssh deploy@…` works with your key, set
> `PasswordAuthentication no` and `PermitRootLogin no` in `/etc/ssh/sshd_config`, then
> `sudo systemctl restart ssh`. Keep your current session open until you've confirmed you
> can still log in from a second window.

---

## 3. Install Nginx, PHP 8.4, MySQL, Composer and Node.js

```bash
# PHP 8.4 from the ondrej/php package source
sudo apt install -y software-properties-common
sudo add-apt-repository -y ppa:ondrej/php
sudo apt update

sudo apt install -y nginx mysql-server git unzip \
  php8.4-fpm php8.4-cli php8.4-mysql php8.4-gd php8.4-mbstring php8.4-xml \
  php8.4-curl php8.4-zip php8.4-intl php8.4-bcmath

# Composer
curl -sS https://getcomposer.org/installer | php
sudo mv composer.phar /usr/local/bin/composer

# Node.js 22 (needed only to build the CSS and JavaScript)
curl -fsSL https://deb.nodesource.com/setup_22.x | sudo -E bash -
sudo apt install -y nodejs
```

Check the versions:

```bash
php -v          # PHP 8.4.x
php -m | grep -Ei '^(gd|exif|pdo_mysql|mbstring|curl)$'   # all five should be listed
composer -V
node -v         # v22.x
```

`exif` and `gd` matter: Hallway uses them to remove the location data that phones store in
photos. If either is missing, photo uploads fail.

---

## 4. Create the database

```bash
sudo mysql
```

In the MySQL prompt (pick your own long password, e.g. from `openssl rand -base64 24`):

```sql
CREATE DATABASE hallway CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'hallway'@'localhost' IDENTIFIED BY 'PUT-A-LONG-RANDOM-PASSWORD-HERE';
GRANT ALL PRIVILEGES ON hallway.* TO 'hallway'@'localhost';
FLUSH PRIVILEGES;
EXIT;
```

MySQL only listens on the server itself by default, so it is not reachable from the
internet. Keep it that way.

---

## 5. Configure PHP

**Run PHP as the `deploy` user.** This way the website and the commands you run share the
same file permissions, so you never fight "permission denied" on `storage/`.

```bash
sudo sed -i 's/^user = www-data/user = deploy/; s/^group = www-data/group = deploy/' /etc/php/8.4/fpm/pool.d/www.conf
grep -E '^(user|group|listen.owner|listen.group) =' /etc/php/8.4/fpm/pool.d/www.conf
```

You should see `user = deploy`, `group = deploy`, and `listen.owner`/`listen.group` still
`www-data` (that lets Nginx talk to PHP).

**Raise the upload limits and hide the PHP version:**

```bash
sudo tee /etc/php/8.4/fpm/conf.d/99-hallway.ini > /dev/null <<'EOF'
; Group files can be up to 10 MB; leave room for the rest of the form.
upload_max_filesize = 12M
post_max_size = 14M
; Re-saving large phone photos without their metadata needs some memory.
memory_limit = 256M
max_execution_time = 60
expose_php = Off
EOF

sudo systemctl restart php8.4-fpm
```

---

## 6. Configure Nginx

```bash
sudo tee /etc/nginx/sites-available/hallway > /dev/null <<'EOF'
server {
    listen 80;
    listen [::]:80;
    server_name hallway.example.edu;
    root /var/www/hallway/public;
    index index.php;
    charset utf-8;

    # Matches PHP's post_max_size (step 5).
    client_max_body_size 14m;
    server_tokens off;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    # Built CSS/JS have a content hash in their names, so they can be cached for a year.
    location /build/ {
        expires 1y;
        add_header Cache-Control "public, immutable";
        access_log off;
        try_files $uri =404;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    # Only Laravel's front controller is ever run as PHP, so an uploaded file can never execute.
    location ~ ^/index\.php(/|$) {
        fastcgi_pass unix:/run/php/php8.4-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
        fastcgi_hide_header X-Powered-By;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
EOF

sudo ln -s /etc/nginx/sites-available/hallway /etc/nginx/sites-enabled/hallway
sudo rm -f /etc/nginx/sites-enabled/default
sudo nginx -t && sudo systemctl reload nginx
```

Don't add a `Content-Security-Policy` header in Nginx: Hallway sends its own strict one,
and two policies would combine and block parts of the app.

---

## 7. Install the app

**Fetch the code.** Give the server read-only access to your private repository with a
*deploy key*:

```bash
ssh-keygen -t ed25519 -C "hallway-server" -f ~/.ssh/id_ed25519 -N ""
cat ~/.ssh/id_ed25519.pub
```

Copy the line that's printed. On GitHub open the repository → **Settings → Deploy keys →
Add deploy key**, paste it, leave "Allow write access" **unticked**, and save. Then:

```bash
sudo mkdir -p /var/www/hallway
sudo chown deploy:deploy /var/www/hallway
git clone git@github.com:YOUR-ACCOUNT/hallway.git /var/www/hallway
cd /var/www/hallway
```

**Install PHP dependencies** (without the testing tools):

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

**Create the production settings file:**

```bash
cp .env.example .env
chmod 600 .env
nano .env
```

Set these values (leave the rest as they are):

```dotenv
APP_NAME=Hallway
APP_ENV=production
APP_DEBUG=false
APP_TIMEZONE=Asia/Manila
APP_URL=https://hallway.example.edu

LOG_STACK=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=hallway
DB_USERNAME=hallway
DB_PASSWORD="the password from step 4"

SESSION_DRIVER=database
SESSION_ENCRYPT=true
SESSION_SECURE_COOKIE=true

MAIL_MAILER=smtp
MAIL_SCHEME=smtp
MAIL_HOST=smtp.your-provider.example
MAIL_PORT=587
MAIL_USERNAME=your-smtp-username
MAIL_PASSWORD="your-smtp-password"
MAIL_FROM_ADDRESS="no-reply@hallway.example.edu"
```

Notes:

- `APP_DEBUG` **must** be `false`. With `true`, an error page would show your settings,
  including passwords, to anyone.
- Leave `TRUSTED_PROXIES` unset when visitors reach Nginx directly. Only set it if you put
  a proxy in front, such as Cloudflare's orange-cloud mode, and then list that proxy's IP
  ranges, never `*`.
- Passwords chosen by users are checked against known data breaches in production. The
  server needs outbound HTTPS to `api.pwnedpasswords.com` for this; only the first five
  characters of a hash are sent. If the check can't connect, passwords are accepted.

**Generate the app key, create the tables, and link public uploads:**

```bash
php artisan key:generate
php artisan migrate --force
php artisan storage:link
```

Never run `php artisan db:seed` on the server: it creates demo accounts whose password is
`password`. (The seeder refuses to run in production anyway.)

**Build the CSS and JavaScript, then cache the configuration:**

```bash
npm ci
npm run build
php artisan optimize
```

`php artisan optimize` caches the settings, routes and pages so the site is fast. It also
means **edits to `.env` don't take effect until you run `php artisan optimize` again.**

**Create the first administrator:**

```bash
php artisan app:create-admin
```

It asks for a name, email and password (at least 12 characters) and marks the account as
verified, so you can sign in even before email is working.

---

## 8. Turn on HTTPS

Once `http://hallway.example.edu` shows the Hallway sign-in page:

```bash
sudo apt install -y certbot python3-certbot-nginx
sudo certbot --nginx -d hallway.example.edu --redirect
```

Certbot adds the certificate to the Nginx config, sends all HTTP traffic to HTTPS, and
renews the certificate automatically. Check renewal works with
`sudo certbot renew --dry-run`.

`SESSION_SECURE_COOKIE=true` from step 7 means sign-in only works over HTTPS, so finish
this step before testing logins.

---

## 9. Schedule the nightly jobs and backups

### The scheduler

Hallway cleans up old notifications, old activity logs, expired password-reset links and
old failed jobs every night (see `routes/console.php`). That only happens if cron runs
Laravel's scheduler every minute.

### Backups

Everything that matters lives in two places: the **MySQL database** and **`storage/app`**
(profile photos, post photos, chat pictures and private group files). Back up both.

Save the database login for the backup script:

```bash
cat > ~/.my.cnf <<'EOF'
[client]
user=hallway
password="the password from step 4"
EOF
chmod 600 ~/.my.cnf
```

Create the backup script:

```bash
mkdir -p ~/backups
cat > ~/backup-hallway.sh <<'EOF'
#!/usr/bin/env bash
# Nightly backup of Hallway's database and uploaded files. Keeps 14 days on the server.
set -euo pipefail
stamp=$(date +%F-%H%M)
dest="$HOME/backups"

# --no-tablespaces: the hallway MySQL user doesn't need (and shouldn't have) the PROCESS privilege.
mysqldump --single-transaction --quick --no-tablespaces hallway | gzip > "$dest/db-$stamp.sql.gz"
tar -czf "$dest/files-$stamp.tar.gz" -C /var/www/hallway storage/app

find "$dest" -name '*.gz' -mtime +14 -delete

# Copy tonight's backups off the server (see "Off-site copies" below), e.g.:
# rclone copy "$dest" offsite:hallway-backups --max-age 25h
EOF
chmod 700 ~/backup-hallway.sh
~/backup-hallway.sh && ls -lh ~/backups
```

### Add both to cron

```bash
crontab -e
```

Add these two lines at the bottom:

```cron
* * * * * cd /var/www/hallway && php artisan schedule:run >> /dev/null 2>&1
30 2 * * * $HOME/backup-hallway.sh >> $HOME/backups/backup.log 2>&1
```

### Off-site copies

A backup that only lives on the same server disappears with it. Pick at least one:

- **Your provider's snapshots or automatic backups** (a few dollars a month; one click).
- **rclone** to a cloud bucket such as Backblaze B2, Cloudflare R2, Amazon S3 or Google
  Drive: `sudo apt install -y rclone`, then `rclone config` to add a remote named
  `offsite`, and uncomment the `rclone copy` line in the script.

### Test a restore once, before launch

On a spare server or a local MySQL:

```bash
gunzip < db-YYYY-MM-DD-HHMM.sql.gz | mysql hallway_restore_test
tar -xzf files-YYYY-MM-DD-HHMM.tar.gz      # recreates storage/app
```

If you have never restored a backup, you don't know that you have one.

### Queue worker (optional)

Hallway doesn't put any work in a queue today: notifications are saved straight away and
emails are sent during the request. You can skip this. If you later queue emails or jobs,
add a worker:

```bash
sudo tee /etc/systemd/system/hallway-queue.service > /dev/null <<'EOF'
[Unit]
Description=Hallway queue worker
After=network.target mysql.service

[Service]
User=deploy
WorkingDirectory=/var/www/hallway
ExecStart=/usr/bin/php artisan queue:work --sleep=3 --tries=3 --max-time=3600
Restart=always

[Install]
WantedBy=multi-user.target
EOF
sudo systemctl enable --now hallway-queue
```

---

## 10. Check everything works

Go through this list in a private browser window:

- [ ] `https://hallway.example.edu` loads with a padlock, and `http://…` redirects to it.
- [ ] `https://hallway.example.edu/up` shows a green "Application up" page.
- [ ] You can sign in as the administrator from step 7.
- [ ] **Email:** register a test account with an address you can read. The verification
      email arrives (check spam), and the link works. Also try "Forgot password".
- [ ] **Uploads:** change your profile photo, post a photo, and upload a 5–10 MB PDF to a
      group. All three work.
- [ ] Open a page that doesn't exist, e.g. `/nope`: you see Hallway's friendly 404 page,
      not a technical error.
- [ ] `php artisan app:prune --dry-run` runs and lists what the clean-up would remove.
- [ ] `php artisan media:clean-orphans --dry-run` runs and lists uploaded files that no longer
      belong to anything (after moving from an older version, this can be a lot; it deletes
      them every night).
- [ ] Tomorrow: `ls ~/backups` shows a new database and files backup.

If something fails, the log is in `storage/logs/laravel-YYYY-MM-DD.log`:

```bash
tail -n 50 /var/www/hallway/storage/logs/laravel-$(date +%F).log
```

---

## 11. Set up the school

Signed in as the administrator:

1. **Admin → Settings:** set the school's name and upload its logo.
2. **Admin → Users → Import CSV:** upload a roster of your students. Students who register
   with a student ID on the roster are approved straight away; everyone else waits in
   **Admin → Users** for you to approve them. The CSV needs a header row with these columns:

   ```csv
   student_id,name,grade,section
   2026-0001,Ana Santos,Grade 10,10-B
   ```

3. Create teacher accounts, or approve teachers when they register and change their role in
   **Admin → Users**.
4. Add banned and warned words in **Admin → Banned words** before students arrive.
5. Delete the test account you made in step 10.

---

## Updating the site later

When you have pushed new changes to `master`, update the server with one script. Create it
once:

```bash
cat > ~/deploy-hallway.sh <<'EOF'
#!/usr/bin/env bash
# Pulls the latest code and rebuilds Hallway. Students see a short maintenance page meanwhile.
set -euo pipefail
cd /var/www/hallway

php artisan down --retry=15
trap 'php artisan up' EXIT        # bring the site back even if a step fails

git pull --ff-only
composer install --no-dev --optimize-autoloader --no-interaction
npm ci
npm run build
php artisan migrate --force
php artisan optimize
php artisan queue:restart          # harmless if no worker is running
EOF
chmod 700 ~/deploy-hallway.sh
```

Then every update is:

```bash
ssh deploy@203.0.113.10
~/deploy-hallway.sh
```

Before a big update, run `~/backup-hallway.sh` first so you can roll back.

**Rolling back a bad update:** `git log --oneline` to find the last good version, then
`git checkout <that-commit>` and run the same steps as the script. If the update changed
the database, restore last night's backup instead.

---

## Keeping it healthy

| How often | What |
|---|---|
| Automatic | Security updates (step 2), certificate renewal (step 8), clean-up and backups (step 9) |
| Weekly | Check `~/backups/backup.log` and that new backups exist off the server |
| Monthly | `composer audit` and `npm audit` in `/var/www/hallway`; apply patch updates with the deploy script |
| Monthly | `df -h` to check disk space: photos and group files grow over time |
| Each term | Do a test restore of a recent backup |

**Get told when something breaks:**

- Point a free uptime checker (UptimeRobot, Better Stack, Uptime Kuma) at
  `https://hallway.example.edu/up`, so you hear about outages before students do.
- Send errors to a tracker such as Sentry or Flare. Both have Laravel packages and free
  tiers, so you see errors without reading log files.

---

## Troubleshooting

| Symptom | Likely cause and fix |
|---|---|
| `composer install` says your PHP version doesn't satisfy a requirement | PHP is older than 8.4.1. Install PHP 8.4 as in step 3, and check `php -v`. |
| **500 error** on every page | Read the newest file in `storage/logs/`. Most often a typo in `.env`: fix it, then run `php artisan optimize`. |
| Changes to `.env` do nothing | The settings are cached. Run `php artisan optimize`. |
| "419 Page expired" when signing in | You're on `http://` while `SESSION_SECURE_COOKIE=true`, or `APP_URL` doesn't match the address in the browser. |
| Group uploads over 2 MB fail | Step 5's PHP limits or Nginx's `client_max_body_size` weren't applied. Restart PHP and reload Nginx. |
| Profile photos show as broken images | `php artisan storage:link` wasn't run (step 7). |
| Nobody gets verification emails | Check the `MAIL_*` values with your provider. Many providers also need you to verify the sending domain (SPF/DKIM records in DNS). |
| Page looks unstyled | `npm run build` wasn't run, or failed. Run it again in `/var/www/hallway` and read the output. |
| "Permission denied" writing to `storage/` | PHP isn't running as `deploy` (step 5), or files were created as root. Fix with `sudo chown -R deploy:deploy /var/www/hallway`. |
