<?php

declare(strict_types=1);

if (getenv('DB_DATABASE') !== 'sneakershop_upgrade_http' || getenv('DB_PORT') !== '3307') {
    http_response_code(503);
    exit('Yêu cầu cấu hình MySQL QA.');
}

$uri = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
if (str_starts_with($uri, '/storage/')) {
    $mediaRoot = realpath(__DIR__.'/../../storage/app/public');
    $file = $mediaRoot ? realpath($mediaRoot.'/'.substr($uri, strlen('/storage/'))) : false;
    $mediaTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'svg' => 'image/svg+xml'];
    if ($file && str_starts_with($file, $mediaRoot.DIRECTORY_SEPARATOR) && is_file($file)) {
        $type = $mediaTypes[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
        if ($type) {
            header('Content-Type: '.$type);
            header('Content-Length: '.filesize($file));
            header('X-Content-Type-Options: nosniff');
            if ($_SERVER['REQUEST_METHOD'] !== 'HEAD') {
                readfile($file);
            }
            return true;
        }
    }
    http_response_code(404);
    return true;
}

return require __DIR__.'/../upgrade/serve.php';
