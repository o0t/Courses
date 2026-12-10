<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Disks
    |--------------------------------------------------------------------------
    |
    | Where lesson files and introductory videos live, chosen with
    | STORAGE_TYPE_DATA in .env:
    |
    |   SERVER  inside the project (default, used by the demo): lesson files on
    |           the private "content" disk, served only through the app, and
    |           intro videos on the public disk.
    |   S3      an Amazon S3 bucket, or any S3-compatible service, using the
    |           AWS_* settings (AWS_ENDPOINT for non-Amazon services).
    |   MINIO   a MinIO server, using the MINIO_* settings.
    |
    | Files on S3 or MinIO are sent through short-lived signed links.
    |
    */

    'storage' => $storage = strtoupper((string) env('STORAGE_TYPE_DATA', 'SERVER')),

    'lesson_disk' => match ($storage) {
        'S3' => 's3',
        'MINIO' => 'minio',
        default => 'content',
    },

    'intro_disk' => match ($storage) {
        'S3' => 's3',
        'MINIO' => 'minio',
        default => 'public',
    },

    /*
    |--------------------------------------------------------------------------
    | Upload Rules
    |--------------------------------------------------------------------------
    |
    | Sizes are in kilobytes. PHP's upload_max_filesize and post_max_size must
    | be at least as large, or big uploads fail before Laravel sees them.
    |
    */

    'video_extensions' => ['mp4', 'webm', 'mov', 'mkv'],

    'file_extensions' => ['pdf', 'txt', 'doc', 'docx'],

    'max_video_kb' => (int) env('CONTENT_MAX_VIDEO_KB', 2 * 1024 * 1024),

    'max_file_kb' => (int) env('CONTENT_MAX_FILE_KB', 50 * 1024),

];
