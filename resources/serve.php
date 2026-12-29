<?php

// The router script of `touch-console serve`: PHP's web server runs it on every request.

declare(strict_types=1);

$public = (string) realpath($_SERVER['DOCUMENT_ROOT']);
$path = rawurldecode(explode('?', $_SERVER['REQUEST_URI'], 2)[0]);

// A file that exists in public/ is served as it is. realpath() resolves "..", so nothing outside passes.
$file = str_contains($path, "\0") ? false : realpath($public . $path);
if ($file !== false && is_file($file) && str_starts_with($file, $public . DIRECTORY_SEPARATOR)) {
    return false;
}

// Everything else goes to the application, which sees what it would see behind a web server with a front controller
$_SERVER['SCRIPT_NAME'] = $_SERVER['PHP_SELF'] = '/index.php';
$_SERVER['SCRIPT_FILENAME'] = $public . '/index.php';
chdir($public);

require $public . '/index.php';
