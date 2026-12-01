<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// PHP 8.5 : la config interne de Laravel 11 (vendor) utilise encore PDO::MYSQL_ATTR_SSL_CA,
// dépréciée. On masque les avis de dépréciation pendant le démarrage ; Laravel reprend ensuite
// la main (HandleExceptions) et les envoie vers le canal de log LOG_DEPRECATIONS_CHANNEL.
error_reporting(E_ALL & ~E_DEPRECATED);

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
(require_once __DIR__.'/../bootstrap/app.php')
    ->handleRequest(Request::capture());
