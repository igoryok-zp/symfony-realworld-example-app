<?php

use App\Kernel;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Component\Dotenv\Dotenv;

require __DIR__ . '/../vendor/autoload.php';

(new Dotenv())->bootEnv(__DIR__ . '/../.env');

$environment = $_SERVER['APP_ENV'] ?? null;
$debug = (bool) ($_SERVER['APP_DEBUG'] ?? false);

if (!is_string($environment)) {
    throw new \InvalidArgumentException('APP_ENV must be a string.');
}

$kernel = new Kernel($environment, $debug);
$kernel->boot();
/** @var ManagerRegistry */
$doctrine = $kernel->getContainer()->get('doctrine');

return $doctrine->getManager();
