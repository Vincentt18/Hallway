<?php

/**
 * Builds dist/: everything needed to put Hallway on InfinityFree's free hosting, which has
 * no SSH, Composer, cron, email service or symbolic links.
 *
 *     composer build:infinityfree
 *     php scripts/build-infinityfree.php [--admin-email=you@school.edu] [--skip-assets]
 *
 * Output:
 *     dist/htdocs/                    upload the CONTENTS of this folder into htdocs
 *     dist/hallway.sql                import this in phpMyAdmin
 *     dist/ADMIN-LOGIN.txt            the first administrator's sign-in
 *     dist/README-INFINITYFREE.md     the steps (a copy of docs/DEPLOY-INFINITYFREE.md)
 *     dist/hallway-infinityfree.zip   dist/htdocs as one file, for moving or backing up
 *
 * The SQL file is made by running the real migrations on a local MySQL server (XAMPP's),
 * set with BUILD_DB_HOST, BUILD_DB_PORT, BUILD_DB_USERNAME and BUILD_DB_PASSWORD
 * (default 127.0.0.1, 3306, root and no password).
 */
const MAX_PHP_FILE_BYTES = 1_000_000;   // InfinityFree silently drops bigger PHP files
const INODE_WARNING = 25_000;           // the free plan's file limit is around 30,000

$root = dirname(__DIR__);
$dist = $root.'/dist';
$site = $dist.'/htdocs';
$options = getopt('', ['admin-email:', 'admin-name:', 'skip-assets']);
$adminEmail = strtolower(trim($options['admin-email'] ?? 'admin@hallway.test'));
$adminName = trim($options['admin-name'] ?? 'School Administrator');

step('Checking what the build needs');
if (! filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
    fail("--admin-email is not an email address: {$adminEmail}");
}
foreach (['pdo_mysql', 'zip'] as $extension) {
    extension_loaded($extension) || fail("The PHP extension {$extension} is needed to build. Enable it in php.ini.");
}
$mysqldump = findMysqldump();
$buildDb = [
    'host' => getenv('BUILD_DB_HOST') ?: '127.0.0.1',
    'port' => getenv('BUILD_DB_PORT') ?: '3306',
    'username' => getenv('BUILD_DB_USERNAME') ?: 'root',
    'password' => getenv('BUILD_DB_PASSWORD') ?: '',
    'database' => 'hallway_dist_build_'.date('His'),
];
try {
    $pdo = new PDO("mysql:host={$buildDb['host']};port={$buildDb['port']}", $buildDb['username'], $buildDb['password'], [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
} catch (PDOException $e) {
    fail("Can't reach the local MySQL server ({$buildDb['host']}:{$buildDb['port']}). Start MySQL in the XAMPP Control Panel.\n".$e->getMessage());
}

if (! isset($options['skip-assets'])) {
    step('Building the styles and scripts (npm run build)');
    run('npm run build', $root);
}
is_file($root.'/public/build/manifest.json') || fail('public/build is missing: run "npm run build" first.');

step('Copying the app into dist/htdocs');
if (is_dir($dist)) {
    removeTree($dist);
}
mkdir($site, 0777, true);
foreach (['app', 'bootstrap', 'config', 'database', 'public', 'resources/views', 'routes'] as $folder) {
    copyTree("{$root}/{$folder}", "{$site}/{$folder}");
}
foreach (['artisan', 'composer.json', 'composer.lock'] as $file) {
    copy("{$root}/{$file}", "{$site}/{$file}");
}
// Leftovers from this computer: cached package lists (with development tools in them),
// the storage symbolic link, Vite's dev-server marker and local SQLite databases.
array_map('unlink', glob($site.'/bootstrap/cache/*.php'));
foreach (["{$site}/public/storage", "{$site}/public/hot"] as $path) {
    if (is_link($path) || is_file($path)) {
        unlink($path);
    } elseif (is_dir($path)) {
        removeTree($path);
    }
}
array_map('unlink', glob($site.'/database/*.sqlite*'));

// Laravel's writable folders, empty.
foreach (['storage/app/public', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs'] as $folder) {
    mkdir("{$site}/{$folder}", 0777, true);
    file_put_contents("{$site}/{$folder}/.gitignore", "*\n!.gitignore\n");
}
file_put_contents($site.'/bootstrap/cache/.gitignore', "*\n!.gitignore\n");

step('Installing the PHP packages without development tools');
// No platform check: Composer would refuse to start the site over a missing extension
// (such as exif) that Hallway works without.
run('composer config platform-check false', $site);
// Not optimized: the optimized class list (vendor/composer/autoload_classmap.php) can pass 1 MB.
run('composer config optimize-autoloader false', $site);
run('composer install --no-dev --no-interaction --no-progress --no-scripts --prefer-dist', $site);
// The Amazon S3 package is only for Vercel, where uploads live in a bucket. Here they stay on
// the site, and the AWS SDK would be 100 MB and thousands of files, some over 1 MB.
run('composer remove league/flysystem-aws-s3-v3 --update-no-dev --no-interaction --no-progress --no-scripts', $site);
run('composer dump-autoload --no-dev --no-scripts', $site);
is_dir($site.'/vendor/aws') && fail('The AWS SDK is still in vendor/.');

step('Writing .htaccess and .env');
writeHtaccess($site);
$appKey = 'base64:'.base64_encode(random_bytes(32));
file_put_contents($site.'/.env', envFile($appKey));
run('php artisan package:discover', $site);

step('Making the database file (hallway.sql) from the migrations');
$adminPassword = password(16);
$pdo->exec("CREATE DATABASE `{$buildDb['database']}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
// Removed however the build ends: fail() exits, which skips "finally".
$dropBuildDatabase = function () use ($pdo, $buildDb, $site) {
    $pdo->exec("DROP DATABASE IF EXISTS `{$buildDb['database']}`");
    @unlink($site.'/.env.build');
};
register_shutdown_function($dropBuildDatabase);
try {
    // A temporary settings file pointing at the local build database ("--env=build" reads
    // .env.build). Environment variables can't carry an empty password on Windows.
    $quote = fn (string $value) => '"'.addcslashes($value, '"\\$').'"';
    file_put_contents($site.'/.env.build', implode("\n", [
        "APP_KEY={$appKey}", 'APP_ENV=build', 'APP_DEBUG=false', 'LOG_CHANNEL=stderr', 'CACHE_STORE=array', 'SESSION_DRIVER=array',
        'DB_CONNECTION=mysql', "DB_HOST={$buildDb['host']}", "DB_PORT={$buildDb['port']}",
        "DB_DATABASE={$buildDb['database']}", 'DB_USERNAME='.$quote($buildDb['username']), 'DB_PASSWORD='.$quote($buildDb['password']),
        'HALLWAY_ADMIN_EMAIL='.$quote($adminEmail), 'HALLWAY_ADMIN_NAME='.$quote($adminName), 'HALLWAY_ADMIN_PASSWORD='.$quote($adminPassword),
    ])."\n");
    run('php artisan migrate --env=build --force --no-interaction', $site);
    run('php artisan db:seed --env=build --class=FirstAdminSeeder --force --no-interaction', $site);
    // Nothing a visitor left behind should ship (there were no visitors, but be sure).
    foreach (['sessions', 'cache', 'cache_locks', 'jobs', 'failed_jobs'] as $table) {
        $pdo->exec("DELETE FROM `{$buildDb['database']}`.`{$table}`");
    }
    $dumpFile = $dist.'/hallway.sql';
    run(implode(' ', [
        escapeshellarg($mysqldump),
        '--host='.escapeshellarg($buildDb['host']), '--port='.escapeshellarg($buildDb['port']),
        '--user='.escapeshellarg($buildDb['username']),
        $buildDb['password'] !== '' ? '--password='.escapeshellarg($buildDb['password']) : '',
        '--default-character-set=utf8mb4', '--single-transaction', '--skip-comments', '--no-tablespaces',
        '--skip-triggers', '--add-drop-table', '--result-file='.escapeshellarg($dumpFile),
        escapeshellarg($buildDb['database']),
    ]), $root);
} finally {
    $dropBuildDatabase();
}
cleanDump($dumpFile);
// The build left a log or compiled views behind; the server makes its own.
foreach (['storage/logs', 'storage/framework/views', 'storage/framework/cache/data', 'storage/framework/sessions'] as $folder) {
    foreach (glob("{$site}/{$folder}/*") as $leftover) {
        is_dir($leftover) ? removeTree($leftover) : unlink($leftover);
    }
}

step('Checking the package against InfinityFree\'s limits');
[$files, $tooBig] = scan($site);
if ($tooBig) {
    fail("These PHP files are over 1 MB, and InfinityFree would silently drop them:\n  ".implode("\n  ", $tooBig));
}
foreach (['vendor/autoload.php', 'public/index.php', 'public/build/manifest.json', '.env', '.htaccess', 'public/.htaccess', 'bootstrap/cache/packages.php'] as $needed) {
    is_file("{$site}/{$needed}") || fail("The package is missing {$needed}.");
}
str_contains(file_get_contents($site.'/bootstrap/cache/packages.php'), 'pail') && fail('Development packages ended up in the package list.');
echo "  {$files} files".($files > INODE_WARNING ? ' (close to the free plan\'s file limit!)' : ', well under the free plan\'s file limit')."\n";

step('Writing the instructions and the zip file');
copy($root.'/docs/DEPLOY-INFINITYFREE.md', $dist.'/README-INFINITYFREE.md');
file_put_contents($dist.'/ADMIN-LOGIN.txt', implode("\n", [
    'Hallway: the first administrator account (in hallway.sql)',
    '',
    "Email:    {$adminEmail}",
    "Password: {$adminPassword}",
    '',
    'Sign in, then change the email (Settings) and the password straight away.',
    'Keep this file private, and delete it once you have changed the password.',
    '',
]));
zipTree($site, $dist.'/hallway-infinityfree.zip');

step('Done');
echo "  dist/htdocs                   upload its contents into htdocs (FileZilla)\n";
echo "  dist/hallway.sql              import it in phpMyAdmin\n";
echo "  dist/ADMIN-LOGIN.txt          email {$adminEmail}, password in the file\n";
echo "  dist/README-INFINITYFREE.md   the steps\n";
echo "  dist/hallway-infinityfree.zip the same files as dist/htdocs, in one file\n";
echo "\nBefore uploading, fill in the database lines and APP_URL in dist/htdocs/.env.\n";

// ---------------------------------------------------------------------------------------

function step(string $message): void
{
    echo "\n== {$message}\n";
}

function fail(string $message): never
{
    fwrite(STDERR, "\nBuild stopped: {$message}\n");
    exit(1);
}

/** Runs a command in $cwd, with extra environment variables, and stops the build if it fails. */
function run(string $command, string $cwd, array $env = []): void
{
    $process = proc_open($command, [0 => ['pipe', 'r'], 1 => STDOUT, 2 => STDERR], $pipes, $cwd, $env ? array_merge(getenv(), $env) : null);
    $process === false && fail("Couldn't start: {$command}");
    fclose($pipes[0]);
    $code = proc_close($process);
    $code === 0 || fail("This command failed (exit code {$code}): {$command}");
}

function findMysqldump(): string
{
    $candidates = array_filter([getenv('MYSQLDUMP'), 'C:/xampp/mysql/bin/mysqldump.exe', '/Applications/XAMPP/xamppfiles/bin/mysqldump', '/opt/lampp/bin/mysqldump']);
    foreach ($candidates as $candidate) {
        if (is_file($candidate)) {
            return $candidate;
        }
    }
    $found = trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where mysqldump 2>NUL' : 'command -v mysqldump 2>/dev/null'));
    $found !== '' || fail('mysqldump was not found. Install XAMPP (with MySQL), or set MYSQLDUMP to its path.');

    return strtok($found, "\r\n");
}

function copyTree(string $from, string $to): void
{
    is_dir($from) || fail("Missing folder: {$from}");
    mkdir($to, 0777, true);
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
        $target = $to.'/'.substr($item->getPathname(), strlen($from) + 1);
        // The public/storage link (php artisan storage:link) can't work on InfinityFree; on
        // Windows PHP doesn't always see it as a link, so it is skipped by name as well.
        if ($item->isLink() || is_link($item->getPathname()) || str_replace('\\', '/', $item->getPathname()) === str_replace('\\', '/', dirname(__DIR__)).'/public/storage') {
            continue;
        }
        is_dir($item->getPathname()) ? @mkdir($target, 0777, true) : copy($item->getPathname(), $target);
    }
}

function removeTree(string $path): void
{
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST);
    foreach ($items as $item) {
        if ($item->isLink() || ! $item->isDir()) {
            @unlink($item->getPathname()) || @rmdir($item->getPathname());
        } else {
            rmdir($item->getPathname());
        }
    }
    rmdir($path);
}

/** @return array{0: int, 1: list<string>} the number of files and folders, and PHP files over the limit */
function scan(string $site): array
{
    $count = 0;
    $tooBig = [];
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($site, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
        $count++;
        if ($item->isFile() && str_ends_with($item->getFilename(), '.php') && $item->getSize() > MAX_PHP_FILE_BYTES) {
            $tooBig[] = substr($item->getPathname(), strlen($site) + 1).' ('.round($item->getSize() / 1_048_576, 1).' MB)';
        }
    }

    return [$count, $tooBig];
}

function zipTree(string $site, string $zipFile): void
{
    $zip = new ZipArchive;
    $zip->open($zipFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || fail("Can't create {$zipFile}");
    $items = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($site, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::SELF_FIRST);
    foreach ($items as $item) {
        $name = str_replace('\\', '/', substr($item->getPathname(), strlen($site) + 1));
        $item->isDir() ? $zip->addEmptyDir($name) : $zip->addFile($item->getPathname(), $name);
    }
    $zip->close() || fail("Can't write {$zipFile}");
}

/** Removes what a MySQL server other than the build's might refuse. */
function cleanDump(string $file): void
{
    $sql = file_get_contents($file);
    $sql = preg_replace('~^/\*M!999999.*\R~m', '', $sql);          // MariaDB-only sandbox line
    $sql = preg_replace('~/\*!50013 DEFINER=[^*]*\*/~', '', $sql);  // DEFINER needs privileges shared hosting lacks
    $sql = preg_replace('~\s*COLLATE=?\s*utf8mb4_uca1400_ai_ci~', '', $sql);
    $header = "-- Hallway database for InfinityFree: import this file in phpMyAdmin (Import tab).\n"
        .'-- Made by scripts/build-infinityfree.php on '.date('Y-m-d H:i').". It replaces any Hallway tables already there.\n\n";
    file_put_contents($file, $header.$sql);
    str_contains($sql, 'CREATE TABLE `users`') || fail('hallway.sql has no users table: the dump went wrong.');
}

function password(int $length): string
{
    $characters = 'abcdefghjkmnpqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
    $password = '';
    for ($i = 0; $i < $length; $i++) {
        $password .= $characters[random_int(0, strlen($characters) - 1)];
    }

    return $password;
}

function writeHtaccess(string $site): void
{
    // The rules InfinityFree's own Laravel guide gives: htdocs can't point at public/, so
    // every request is sent there instead. Uploaded photos are served from storage/app/public,
    // because symbolic links (php artisan storage:link) aren't allowed. [END] stops that rule
    // from being sent on to public/ as well.
    file_put_contents($site.'/.htaccess', <<<'HTACCESS'
# Hallway on InfinityFree. Visitors only ever reach public/ and uploaded photos;
# .env, vendor/, storage/ and the rest of the app can't be opened from the web.
RewriteEngine On
RewriteRule ^storage/(.*)$ /storage/app/public/$1 [END]
RewriteRule (.*) /public/$1 [L]

HTACCESS);

    // A second lock on folders that must never be served, in case the rules above are lost.
    // Not on storage/ or storage/app/: photos in storage/app/public are served through them.
    $deny = "# Never served to visitors.\n<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n";
    foreach (['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'vendor', 'storage/app/private', 'storage/framework', 'storage/logs'] as $folder) {
        file_put_contents("{$site}/{$folder}/.htaccess", $deny);
    }
}

function envFile(string $appKey): string
{
    return <<<ENV
# Hallway settings for InfinityFree. Fill in the lines marked "<- change" before uploading
# (or edit this file afterwards in the InfinityFree File Manager).

APP_NAME=Hallway
APP_ENV=production
APP_KEY={$appKey}
APP_DEBUG=false
# Your site's address, with https:// and no slash at the end   <- change
APP_URL=https://your-site.infinityfreeapp.com
# The school's time zone, for event times (for example Asia/Manila)   <- change
APP_TIMEZONE=UTC

# From the control panel: MySQL Databases                      <- change all five
DB_CONNECTION=mysql
DB_HOST=sqlXXX.infinityfree.com
DB_PORT=3306
DB_DATABASE=if0_00000000_hallway
DB_USERNAME=if0_00000000
DB_PASSWORD=your-vpanel-password

# InfinityFree serves HTTPS in front of PHP, so tell Laravel to build https:// links.
# Set to false only if your address has no https:// (a custom domain without SSL).
FORCE_HTTPS=true

# No cron on InfinityFree: the nightly clean-up runs from the first visit of each day.
MAINTENANCE_ON_VISITS=true

SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=true
CACHE_STORE=database
QUEUE_CONNECTION=sync
FILESYSTEM_DISK=local
MEDIA_PUBLIC_DISK=public
MEDIA_PRIVATE_DISK=local
BROADCAST_CONNECTION=log

LOG_CHANNEL=single
LOG_DEPRECATIONS_CHANNEL=null
LOG_LEVEL=warning

# InfinityFree has no email service, so new accounts skip the "confirm your email" step and
# emails are only written to the log. To send real email (password resets, confirmations),
# use an outside SMTP service on port 587 (the only email port InfinityFree allows), for
# example Brevo (free, 300 a day) or Gmail with an app password, then set
# EMAIL_VERIFICATION=true:
#   MAIL_MAILER=smtp
#   MAIL_HOST=smtp-relay.brevo.com
#   MAIL_PORT=587
#   MAIL_USERNAME=your-brevo-login
#   MAIL_PASSWORD=your-brevo-smtp-key
#   MAIL_SCHEME=smtp
EMAIL_VERIFICATION=false
MAIL_MAILER=log
MAIL_FROM_ADDRESS=hallway@example.com
MAIL_FROM_NAME="\${APP_NAME}"
MAIL_DAILY_LIMIT=300

# Uploads: InfinityFree accepts files up to 10 MB.
UPLOAD_GROUP_FILE_KB=10240
# "Download my data": photos past this many MB are listed instead of included (memory is tight).
EXPORT_PHOTOS_MB=20

ENV;
}
