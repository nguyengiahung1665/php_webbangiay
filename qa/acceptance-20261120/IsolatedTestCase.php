<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $connection = $app['config']->get('database.connections.mysql');
        if ($app['config']->get('database.default') !== 'mysql'
            || $connection['database'] !== 'sneakershop_qa_acceptance_20261120'
            || $connection['host'] !== '127.0.0.1'
            || ! empty($connection['url'])
            || (int) $connection['port'] !== 3307) {
            throw new \RuntimeException('Tests require the isolated sneakershop_qa MySQL server on port 3307.');
        }

        return $app;
    }
}
