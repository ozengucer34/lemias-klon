<?php

declare(strict_types=1);

const ROOT = __DIR__ . '/..';
const SCHEMA_VERSION = 4;
const ADMIN_PATH = '/gizlipanel_oyeah';
const ADMIN_TOTP_PATH = ADMIN_PATH . '/iki-adimli';
const UPLOAD_BYTES = 4 * 1024 * 1024;
const REQUEST_BYTES = 5 * 1024 * 1024;

umask(0077);

require __DIR__ . '/settings.php';
require __DIR__ . '/http.php';
require __DIR__ . '/accounts.php';
require __DIR__ . '/cms.php';
require __DIR__ . '/admin-totp.php';
require __DIR__ . '/portal.php';
require __DIR__ . '/catalog.php';
require __DIR__ . '/community.php';
require __DIR__ . '/game-rounds.php';
require __DIR__ . '/telegram.php';
require __DIR__ . '/seo.php';

function development(): bool
{
    return getenv('YEAHMUR_ENV') === 'development';
}

function data_directory(): string
{
    $configured = getenv('YEAHMUR_DATA_DIR');
    $path = $configured !== false && $configured !== '' ? $configured : ROOT . '/var';
    if (!str_starts_with($path, '/')) {
        throw new RuntimeException('YEAHMUR_DATA_DIR must be absolute.');
    }
    $resolved = realpath($path);
    $public = realpath(ROOT . '/public');
    if ($resolved === false || !is_dir($resolved) || $public === false
        || $resolved === $public || str_starts_with($resolved . '/', $public . '/')) {
        throw new RuntimeException('Create a private data directory outside public/ and run bin/console init.');
    }
    return $resolved;
}

function db(): PDO
{
    static $connection;
    if ($connection instanceof PDO) {
        return $connection;
    }
    if (!extension_loaded('pdo_sqlite')) {
        throw new RuntimeException('pdo_sqlite is required.');
    }
    $connection = new PDO('sqlite:' . data_directory() . '/yeahmur.sqlite', null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_STRINGIFY_FETCHES => false,
    ]);
    $connection->exec('PRAGMA foreign_keys = ON');
    $connection->exec('PRAGMA busy_timeout = 5000');
    return $connection;
}

function query(string $sql, array $parameters = []): PDOStatement
{
    $statement = db()->prepare($sql);
    $statement->execute($parameters);
    return $statement;
}

function transaction(callable $work): mixed
{
    $connection = db();
    // Acquire the write lock before reading data used for later writes.
    $connection->exec('BEGIN IMMEDIATE');
    try {
        $result = $work();
        $connection->exec('COMMIT');
        return $result;
    } catch (Throwable $error) {
        $connection->exec('ROLLBACK');
        throw $error;
    }
}

function ensure_schema(): void
{
    if (!is_file(data_directory() . '/yeahmur.sqlite')
        || (int) db()->query('PRAGMA user_version')->fetchColumn() !== SCHEMA_VERSION) {
        abort_request(503, 'Site hazırlanıyor. Lütfen daha sonra tekrar deneyin.');
    }
}

function initialize(): void
{
    foreach (['pdo_sqlite', 'gd', 'mbstring', 'fileinfo', 'sodium', 'iconv', 'ctype'] as $extension) {
        if (!extension_loaded($extension)) {
            throw new RuntimeException('Missing PHP extension: ' . $extension);
        }
    }
    if (PHP_VERSION_ID < 80300 || !defined('PASSWORD_ARGON2ID') || !function_exists('imagewebp')) {
        throw new RuntimeException('PHP 8.3+ with Argon2id and GD WebP support is required.');
    }
    if (!is_file(ROOT . '/vendor/autoload.php')) {
        throw new RuntimeException('Run composer install before initializing the application.');
    }
    $directory = getenv('YEAHMUR_DATA_DIR') ?: ROOT . '/var';
    if (!str_starts_with($directory, '/')) {
        throw new RuntimeException('YEAHMUR_DATA_DIR must be absolute.');
    }
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Could not create the data directory.');
    }
    $directory = data_directory();
    foreach (['sessions', 'uploads'] as $subdirectory) {
        $path = $directory . '/' . $subdirectory;
        if (!is_dir($path) && !mkdir($path, 0700) && !is_dir($path)) {
            throw new RuntimeException('Could not create ' . $subdirectory . '.');
        }
    }
    db()->exec('PRAGMA journal_mode = WAL');
    transaction(static function (): void {
        $version = (int) db()->query('PRAGMA user_version')->fetchColumn();
        if ($version < 0 || $version > SCHEMA_VERSION) {
            throw new RuntimeException('Unsupported database schema version.');
        }
        if ($version === 0) {
            db()->exec(file_get_contents(ROOT . '/database/schema.sql'));
            foreach (setting_fields() as $name => $field) {
                query('INSERT INTO settings (name, value) VALUES (?, ?)', [$name, $field[2]]);
            }
            query('INSERT INTO settings (name, value) VALUES (?, ?)', ['dummy_hash', hash_password(bin2hex(random_bytes(32)))]);
            seed_content();
            $version = 1;
        }
        if ($version === 1) {
            db()->exec(file_get_contents(ROOT . '/database/002-admin-totp.sql'));
            $version = 2;
        }
        if ($version === 2) {
            db()->exec(file_get_contents(ROOT . '/database/003-community-portal.sql'));
            seed_portal();
            $version = 3;
        }
        if ($version === 3) {
            db()->exec(file_get_contents(ROOT . '/database/004-page-catalog.sql'));
            seed_catalog();
        }
        initialize_totp_key();
    });
}

function seed_content(): void
{
    query('INSERT INTO media (id, path, label) VALUES (?, ?, ?)', ['logo-noel', '/assets/logo-noel.webp', 'yeahmur Noel logosu']);
    query('INSERT INTO media (id, path, label) VALUES (?, ?, ?)', ['studio', '/assets/yayin-studyo.webp', 'yeahmur yayın stüdyosu']);
    foreach (glob(ROOT . '/public/assets/avatars/*.webp') ?: [] as $index => $file) {
        $basename = basename($file);
        $id = 'avatar-' . pathinfo($basename, PATHINFO_FILENAME);
        $label = 'Avatar ' . ($index + 1);
        query('INSERT INTO media (id, path, label) VALUES (?, ?, ?)', [$id, '/assets/avatars/' . $basename, $label]);
        query('INSERT INTO avatars (media_id, label, sort_order) VALUES (?, ?, ?)', [$id, $label, $index]);
    }
    $items = [
        ['menu', 'ana-sayfa', 'Ana Sayfa', '', '', '/', null, 10, 1],
        ['menu', 'yayincilar', 'Yayıncılar', '', '', '/yayincilar', null, 20, 1],
        ['menu', 'duyurular', 'Duyurular', '', '', '/duyurular', null, 30, 1],
        ['streamer', 'yeahmur', 'yeahmur', '@yeahm7r', 'Yayınları ve tekrarları Kick’te takip et.', 'https://kick.com/yeahm7r', 'studio', 10, 1],
        ['announcement', 'hos-geldiniz', 'Topluluğa hoş geldin', 'Topluluk', 'Yayıncı sayfasından Kick kanalına ulaşabilir, bir avatar seçerek topluluğa katılabilirsin.', '', null, 10, 1],
        ['page', 'gizlilik', 'Gizlilik', '', "Hesap açarken kullanıcı adın, seçtiğin avatar ve parola doğrulama özeti saklanır. Giriş durumunu korumak için oturum çerezi kullanılır.\n\nKick ve Instagram bağlantıları kendi hizmetlerinin gizlilik koşullarına tabidir.", '', null, 10, 1],
    ];
    foreach ($items as $item) {
        query(
            'INSERT INTO content (kind, slug, title, subtitle, body, url, media_id, sort_order, visible, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [...$item, time()]
        );
    }
}
