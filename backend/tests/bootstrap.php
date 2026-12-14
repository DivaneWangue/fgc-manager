<?php

use Symfony\Component\Dotenv\Dotenv;

require dirname(__DIR__).'/vendor/autoload.php';

if (method_exists(Dotenv::class, 'bootEnv')) {
    (new Dotenv())->bootEnv(dirname(__DIR__).'/.env');
}

if ($_SERVER['APP_DEBUG']) {
    umask(0000);
}

// Recrée la base de test et charge les données de démonstration une fois par
// exécution. Chaque test tourne ensuite dans une transaction annulée à la fin
// (dama/doctrine-test-bundle). Mettre SKIP_TEST_DB_RESET=1 pour aller plus vite.
if (!($_SERVER['SKIP_TEST_DB_RESET'] ?? $_ENV['SKIP_TEST_DB_RESET'] ?? false)) {
    $console = escapeshellarg(PHP_BINARY).' '.escapeshellarg(dirname(__DIR__).'/bin/console').' --env=test --no-interaction --quiet ';
    foreach ([
        'doctrine:database:drop --force --if-exists',
        'doctrine:database:create',
        'doctrine:migrations:migrate',
        'doctrine:fixtures:load',
    ] as $command) {
        passthru($console.$command, $code);
        if (0 !== $code) {
            throw new RuntimeException("Test database setup failed: $command");
        }
    }
}
