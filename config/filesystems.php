<?php

/**
 * One closed bucket at Cloudflare R2, with "private" and "storage" as its two folders. Nobody reads it directly: the app
 * checks who asks and passes the file on. R2 knows neither the checksums that the package sends by default nor regions.
 */
$r2 = fn (string $root = ''): array => [
    'driver' => 's3',
    'key' => env('R2_ACCESS_KEY_ID'),
    'secret' => env('R2_SECRET_ACCESS_KEY'),
    'region' => 'auto',
    'bucket' => env('R2_BUCKET', ''),
    'endpoint' => env('R2_ENDPOINT'),
    'root' => $root,
    'use_path_style_endpoint' => true,
    'request_checksum_calculation' => 'when_required',
    'response_checksum_validation' => 'when_required',
    'http' => ['connect_timeout' => 5, 'timeout' => 30],
    'throw' => false,
    'report' => true,
];

$onR2 = (bool) env('FILES_ON_R2', false);
$site = rtrim(env('APP_URL', 'http://localhost'), '/');

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    |
    | Here you may specify the default filesystem disk that should be used
    | by the framework. The "local" disk, as well as a variety of cloud
    | based disks are available to your application for file storage.
    |
    */

    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Filesystem Disks
    |--------------------------------------------------------------------------
    |
    | Below you may configure as many filesystem disks as necessary, and you
    | may even configure multiple disks for the same driver. Examples for
    | most supported storage drivers are configured here for reference.
    |
    | Supported drivers: "local", "ftp", "sftp", "s3"
    |
    */

    'disks' => [

        // Files only some people may see, like lab reports. On R2 when FILES_ON_R2 is on, on this server otherwise.
        'local' => $onR2 ? $r2('private') : [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => false,
            'throw' => false,
            'report' => false,
        ],

        // Photos of public pages. Their address is the same in both places, so pages and articles never change.
        'public' => $onR2 ? [...$r2('storage'), 'url' => $site] : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => $site.'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        'thumbs' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        // The whole bucket, for "files:to-r2".
        'r2' => $r2(),

    ],

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    |
    | Here you may configure the symbolic links that will be created when the
    | `storage:link` Artisan command is executed. The array keys should be
    | the locations of the links and the values should be their targets.
    |
    */

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
