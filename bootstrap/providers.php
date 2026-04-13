<?php

use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    ...array_values(require __DIR__ . '/modules.php'),
];
