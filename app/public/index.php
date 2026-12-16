<?php

use App\Kernel;

require_once dirname(__DIR__) . '/vendor/autoload_runtime.php';

return function (array $context) {
    $environment = $context['APP_ENV'] ?? null;
    $debug = (bool) ($context['APP_DEBUG'] ?? false);

    if (!is_string($environment)) {
        throw new \InvalidArgumentException('APP_ENV must be a string.');
    }

    return new Kernel($environment, $debug);
};
