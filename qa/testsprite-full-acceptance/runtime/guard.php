<?php
$root = getenv('SNEAKER_QA_ROOT');
require_once $root.'/vendor/autoload.php';
$app = require $root.'/bootstrap/app.php';
$app->useStoragePath(getenv('SNEAKER_QA_STORAGE'));
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$config = $app['config'];
$db = $app['db']->connection();
$id = $db->selectOne('SELECT DATABASE() AS schema_name, @@port AS port, @@datadir AS datadir, VERSION() AS version');
$expected = getenv('DB_DATABASE');
$normalize = static fn ($path) => strtolower(rtrim(str_replace('\\', '/', $path), '/'));
if (!in_array($expected, ['sneakershop_upgrade_http','sneakershop_upgrade_phpunit'], true)
    || $id->schema_name !== $expected || (int) $id->port !== 3307
    || $normalize($id->datadir) !== $normalize(getenv('SNEAKER_QA_DATADIR'))
    || $normalize($app->storagePath()) !== $normalize(getenv('SNEAKER_QA_STORAGE'))
    || $config->get('mail.default') !== 'array'
    || !empty($config->get('services.gemini.key'))
    || $config->get('queue.default') !== 'sync') {
    throw new RuntimeException('QA isolation assertion failed');
}
if (PHP_SAPI === 'cli' && basename($_SERVER['SCRIPT_FILENAME']) === basename(__FILE__)) {
    $id->mail = $config->get('mail.default');
    $id->queue = $config->get('queue.default');
    $id->storage = $app->storagePath();
    echo json_encode($id, JSON_UNESCAPED_SLASHES).PHP_EOL;
}
