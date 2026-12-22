<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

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

// Cached routes drop the folder slash on a subdirectory home URL, so "/" stops matching.
$requestUri = $_SERVER['REQUEST_URI'] ?? '/';
$requestPath = parse_url($requestUri, PHP_URL_PATH) ?: '/';
$scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
$scriptDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
$appBase = str_ends_with($scriptDir, '/public') ? substr($scriptDir, 0, -strlen('/public')) : $scriptDir;

if ($appBase !== '' && $appBase !== '/' && ($requestPath === $appBase || $requestPath === $appBase.'/')) {
    $query = parse_url($requestUri, PHP_URL_QUERY);
    $_SERVER['REQUEST_URI'] = $scriptName.($query ? '?'.$query : '');
}

$app->handleRequest(Request::capture());
