<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        $db = $app['config']['database.connections.pgsql'];
        if (! $app->environment('testing') || $app['config']['database.default'] !== 'pgsql' ||
            $db['host'] !== 'dbtest' || $db['database'] !== 'jobtrack_test' || ! empty($db['url'])) {
            throw new \LogicException('Tests require the isolated dbtest container.');
        }

        return $app;
    }
}
