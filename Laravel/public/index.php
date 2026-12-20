<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// ASP.NET MVC routes were case-insensitive (/account/login == /Account/Login): old links, bookmarks and JS keep working
require __DIR__.'/../app/Support/RouteCase.php';
\App\Support\RouteCase::normalize();

if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

require __DIR__.'/../vendor/autoload.php';

/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());
