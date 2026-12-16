<?php

use Tests\TestCase;

uses(TestCase::class);

test('normaliza o nome da conexao do banco para minusculas', function () {
    $environment = [
        'DB_CONNECTION' => getenv('DB_CONNECTION'),
        'DB_DATABASE' => getenv('DB_DATABASE'),
    ];

    putenv('DB_CONNECTION=PGSQL');
    putenv('DB_DATABASE=/tmp/workinhoo-config-test.sqlite');
    $_ENV['DB_CONNECTION'] = 'PGSQL';
    $_SERVER['DB_CONNECTION'] = 'PGSQL';
    $_ENV['DB_DATABASE'] = '/tmp/workinhoo-config-test.sqlite';
    $_SERVER['DB_DATABASE'] = '/tmp/workinhoo-config-test.sqlite';

    try {
        $config = require dirname(__DIR__, 2).'/../config/database.php';
        $queue = require dirname(__DIR__, 2).'/../config/queue.php';

        expect($config['default'])->toBe('pgsql');
        expect($queue['batching']['database'])->toBe('pgsql')
            ->and($queue['failed']['database'])->toBe('pgsql');
    } finally {
        foreach ($environment as $key => $value) {
            if ($value === false) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            } else {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
        }
    }
});
