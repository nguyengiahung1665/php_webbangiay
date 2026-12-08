<?php
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$root = getenv('SNEAKER_QA_ROOT');
if (str_starts_with($path, '/storage/')) {
    $base = realpath(getenv('SNEAKER_QA_STORAGE').'/app/public');
    $file = realpath($base.'/'.rawurldecode(substr($path, 9)));
    if (!$file || !str_starts_with(strtolower($file), strtolower($base.DIRECTORY_SEPARATOR)) || !is_file($file)) {
        http_response_code(404);
        return true;
    }
    $mime = mime_content_type($file);
    if (!in_array($mime, ['image/jpeg','image/png','image/webp','image/gif','image/avif'], true)) {
        http_response_code(404);
        return true;
    }
    header('Content-Type: '.$mime);
    readfile($file);
    return true;
}
if ($path !== '/' && is_file($root.'/public'.$path)) {
    return false;
}
try {
    require __DIR__.'/guard.php';
} catch (Throwable $error) {
    error_log('QA isolation check failed: '.$error::class);
    http_response_code(503);
    return true;
}
$app->handleRequest(\Illuminate\Http\Request::capture());
