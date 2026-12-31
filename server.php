<?php

/**
 * Router for PHP's built-in web server (php -S) used by Wasmer Edge.
 *
 * Existing static files are served directly; every other request is handed to
 * Laravel's front controller so forum routes and pretty URLs work.
 */
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$decoded = rawurldecode($path);

if (str_contains($decoded, '..')) {
    http_response_code(404);
    exit;
}

if ($decoded !== '/' && is_file(__DIR__.'/public'.$decoded)) {
    return false;
}

require __DIR__.'/public/index.php';
