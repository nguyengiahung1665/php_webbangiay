<?php

require __DIR__.'/../../vendor/autoload.php';
$app = require __DIR__.'/../../bootstrap/app.php';
$target = $argv[1] ?? 'http';
if (! in_array($target, ['http', 'phpunit'], true)) {
    exit(1);
}
$app->useEnvironmentPath(__DIR__.'/evidence/runtime/'.$target);
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();
$connection = Illuminate\Support\Facades\DB::connection();
$config = $connection->getConfig();
if (($config['host'] ?? null) !== '127.0.0.1'
    || (int) ($config['port'] ?? 0) !== 3307
    || ! empty($config['url'])
    || $connection->getDatabaseName() !== 'sneakershop_upgrade_'.$target) {
    throw new RuntimeException('Unexpected QA configuration');
}
$proof = $connection->selectOne('SELECT DATABASE() AS schema_name, @@port AS port_number, @@datadir AS data_path');
if ($proof->schema_name !== $connection->getDatabaseName()
    || (int) $proof->port_number !== 3307
    || strcasecmp(realpath($proof->data_path) ?: '', realpath(__DIR__.'/../mysql-data') ?: 'unavailable') !== 0) {
    throw new RuntimeException('Unexpected MySQL instance');
}
echo json_encode($proof, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR).PHP_EOL;
