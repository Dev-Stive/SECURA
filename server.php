<?php

// Router script for PHP built-in server and for `php artisan serve`.
// If the requested resource exists in the `public` folder, let the server serve it.
// Otherwise forward the request to `public/index.php` (Laravel front controller).

if (php_sapi_name() === 'cli-server') {
    $uri = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));

    $file = __DIR__ . '/public' . $uri;

    // If the requested resource exists, return false so the built-in server serves it
    if ($uri !== '/' && file_exists($file)) {
        return false;
    }
}

require_once __DIR__ . '/public/index.php';
