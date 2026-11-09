<?php

declare(strict_types=1);

$user = function_exists('posix_geteuid') ? (posix_getpwuid(posix_geteuid())['name'] ?? 'default') : 'default';

return [
    'paths' => [
        resource_path('views'),
    ],

    'compiled' => env('VIEW_COMPILED_PATH', storage_path('framework/views/'.$user)),
];
