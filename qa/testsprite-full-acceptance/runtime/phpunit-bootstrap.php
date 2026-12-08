<?php
require_once dirname(__DIR__, 3).'/vendor/autoload.php';

use Illuminate\Foundation\Testing\RefreshDatabaseState;

if (getenv('DB_DATABASE') !== 'sneakershop_upgrade_phpunit'
    || getenv('DB_PORT') !== '3307'
    || getenv('DB_HOST') !== '127.0.0.1'
    || getenv('SNEAKERSHOP_UPGRADE_QA') !== '1') {
    throw new RuntimeException('Unexpected PHPUnit QA environment');
}

// The existing QA schema was checked for pending migrations before launching PHPUnit.
RefreshDatabaseState::$migrated = true;

class QaGuardFreshCommand extends Illuminate\Console\Command
{
    protected $signature = 'migrate:fresh';

    public function handle(): int
    {
        throw new RuntimeException('Destructive migration prohibited in this QA session');
    }
}

class QaGuardWipeCommand extends Illuminate\Console\Command
{
    protected $signature = 'db:wipe';

    public function handle(): int
    {
        throw new RuntimeException('Database wipe prohibited in this QA session');
    }
}

spl_autoload_register(static function (string $class): void {
    if ($class === 'Illuminate\Database\Console\Migrations\FreshCommand') {
        class_alias(QaGuardFreshCommand::class, $class);
    } elseif ($class === 'Illuminate\Database\Console\WipeCommand') {
        class_alias(QaGuardWipeCommand::class, $class);
    }
}, true, true);
