<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.connections.mysql');
        $database = $connection['database'];
        $allowed = $database === 'sneakershop_qa'
            || ($database === 'sneakershop_qa_after_fix' && getenv('SNEAKERSHOP_ACCEPTANCE_QA') === '1')
            || ($database === 'sneakershop_upgrade_phpunit' && getenv('SNEAKERSHOP_UPGRADE_QA') === '1');
        if ($app['config']->get('database.default') !== 'mysql'
            || ! $allowed
            || $connection['host'] !== '127.0.0.1'
            || ! empty($connection['url'])
            || (int) $connection['port'] !== 3307) {
            throw new \RuntimeException('Tests require an explicitly supported QA schema on the isolated MySQL server at port 3307.');
        }

        return $app;
    }
}
