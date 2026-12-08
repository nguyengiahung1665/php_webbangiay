<?php

if (getenv('DB_DATABASE') !== 'sneakershop_upgrade_http' || getenv('DB_PORT') !== '3307') {
    http_response_code(503);
    exit('QA configuration required.');
}

$root = dirname(__DIR__, 2);
$public = $root.'/public';
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$staticFile = realpath($public.$uri);
if ($staticFile && is_file($staticFile) && str_starts_with($staticFile, realpath($public).DIRECTORY_SEPARATOR)) {
    return false;
}

define('LARAVEL_START', microtime(true));
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath(__DIR__.'/evidence/runtime/http');
$app->handleRequest(Illuminate\Http\Request::capture());
