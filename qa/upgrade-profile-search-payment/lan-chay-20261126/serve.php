<?php

if (getenv('DB_DATABASE') !== 'sneakershop_upgrade_http' || getenv('DB_PORT') !== '3307') {
    http_response_code(503);
    exit('MySQL QA required.');
}

$root = dirname(__DIR__, 3);
$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$path = realpath($root.'/public'.$uri);
$public = realpath($root.'/public');
$media = realpath($root.'/storage/app/public');
if ($path && is_file($path) && (str_starts_with($path, $public.DIRECTORY_SEPARATOR)
    || ($media && str_starts_with($uri, '/storage/') && str_starts_with($path, $media.DIRECTORY_SEPARATOR)))) {
    return false;
}

define('LARAVEL_START', microtime(true));
require $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useEnvironmentPath($root.'/qa/upgrade/evidence/runtime/http');
$app->booted(fn () => \Illuminate\Support\Facades\Vite::useBuildDirectory('qa-feature-build'));
$app->handleRequest(\Illuminate\Http\Request::capture());
