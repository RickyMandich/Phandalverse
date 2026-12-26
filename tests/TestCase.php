<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // in produzione c'è MariaDB, nei test SQLite: le funzioni MariaDB usate dalle statistiche vanno definite qui
        $connection = $this->app['db']->connection();
        if ($connection->getDriverName() === 'sqlite') {
            $pdo = $connection->getPdo();
            $pdo->sqliteCreateFunction('LPAD', fn ($v, $len, $pad) => str_pad((string) $v, (int) $len, (string) $pad, STR_PAD_LEFT), 3);
            $pdo->sqliteCreateFunction('DATE_FORMAT', fn ($v, $format) => date(strtr($format, ['%d' => 'd', '%m' => 'm', '%Y' => 'Y']), strtotime($v)), 2);
            $pdo->sqliteCreateFunction('HOUR', fn ($v) => (int) date('G', strtotime($v)), 1);
            $pdo->sqliteCreateFunction('FLOOR', fn ($v) => (int) floor($v), 1);
            $pdo->sqliteCreateFunction('CONCAT', fn (...$parts) => implode('', $parts));
        }
    }
}
