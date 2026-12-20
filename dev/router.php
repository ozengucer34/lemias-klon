<?php

declare(strict_types=1);

$path = explode('?', $_SERVER['REQUEST_URI'] ?? '/', 2)[0];
if (($path === '/favicon.ico' || preg_match('~\A/assets/(?:[a-z0-9-]+/)*[a-z0-9-]+\.(?:css|webp|png|woff2|js)\z~', $path))
    && is_file(dirname(__DIR__) . '/public' . $path)) {
    return false;
}
require dirname(__DIR__) . '/public/index.php';
