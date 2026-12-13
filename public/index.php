<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Sesuaikan SCRIPT_NAME saat diakses lewat subfolder /sopodata via rewrite .htaccess
if (
    isset($_SERVER['REQUEST_URI'], $_SERVER['SCRIPT_NAME'])
    && str_starts_with($_SERVER['REQUEST_URI'], '/sopodata')
    && str_contains($_SERVER['SCRIPT_NAME'], '/sopodata/public/index.php')
    && !str_starts_with($_SERVER['REQUEST_URI'], '/sopodata/public')
) {
    $_SERVER['SCRIPT_NAME'] = '/sopodata/index.php';
    $_SERVER['PHP_SELF'] = '/sopodata/index.php';
}

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
