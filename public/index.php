<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

if (isset($_GET['debug'])) {
    var_dump(
        $_SERVER['REQUEST_URI'],
        $_SERVER['SCRIPT_NAME'],
        $_SERVER['SCRIPT_FILENAME'],
        $_SERVER['PATH_INFO'] ?? null
    );
    exit;
}

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
