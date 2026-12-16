<?php

if (PHP_VERSION_ID < 80500) {
    exit(0);
}

$file = dirname(__DIR__).'/vendor/laravel/framework/config/database.php';
if (! is_file($file)) {
    exit(0);
}

$config = file_get_contents($file);
if (! is_string($config)) {
    throw new RuntimeException('Unable to read Laravel database configuration.');
}

$updated = str_replace(
    'PDO::MYSQL_ATTR_SSL_CA',
    '(PHP_VERSION_ID >= 80500 ? Pdo\\Mysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA)',
    $config,
);

if ($updated !== $config && file_put_contents($file, $updated) === false) {
    throw new RuntimeException('Unable to update Laravel database configuration for PHP 8.5.');
}
