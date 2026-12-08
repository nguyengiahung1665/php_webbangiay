<?php
$publicPath = dirname(__DIR__).'/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file($publicPath.$path)) return false;
require $publicPath.'/index.php';
