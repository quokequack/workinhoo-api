<?php

$localDisk = [
    'driver' => 'local',
    'root' => storage_path('app/private'),
    'serve' => true,
    'throw' => false,
    'report' => false,
];

$s3Disk = [
    'driver' => 's3',
    'key' => env('AWS_ACCESS_KEY_ID'),
    'secret' => env('AWS_SECRET_ACCESS_KEY'),
    'region' => env('AWS_DEFAULT_REGION'),
    'bucket' => env('AWS_BUCKET'),
    'url' => env('AWS_URL'),
    'endpoint' => env('AWS_ENDPOINT'),
    'use_path_style_endpoint' => env('AWS_USE_PATH_STYLE_ENDPOINT', false),
    'visibility' => 'private',
    'throw' => false,
    'report' => false,
];

$useS3 = env('FILESYSTEM_DISK', 'local') === 's3';

$privateDisk = static function (string $prefix) use ($localDisk, $s3Disk, $useS3): array {
    if ($useS3) {
        return [...$s3Disk, 'root' => $prefix];
    }

    return [...$localDisk, 'root' => storage_path("app/private/{$prefix}"), 'serve' => false];
};

$attachmentsDisk = $useS3 ? $s3Disk : $localDisk;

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

        // In production, FILESYSTEM_DISK=s3 makes the application-specific
        // disks durable while preserving the local setup for development/tests.
        'local' => $attachmentsDisk,

        'avatars' => $privateDisk(env('FILESYSTEM_AVATARS_PREFIX', 'avatars')),

        'portfolios' => $privateDisk(env('FILESYSTEM_PORTFOLIOS_PREFIX', 'portfolios')),

        'avaliacoes' => $privateDisk(env('FILESYSTEM_AVALIACOES_PREFIX', 'avaliacoes')),

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim(env('APP_URL', 'http://localhost'), '/').'/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => $s3Disk,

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
