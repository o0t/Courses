<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Content Disks
    |--------------------------------------------------------------------------
    |
    | Lesson files and introductory videos. With STORAGE_TYPE_DATA=S3 both go
    | to the MinIO disk; otherwise lesson files stay on a private local disk
    | (served only through the app) and intro videos on the public disk.
    |
    */

    'lesson_disk' => env('STORAGE_TYPE_DATA', 'SERVER') === 'S3' ? 'minio' : 'content',

    'intro_disk' => env('STORAGE_TYPE_DATA', 'SERVER') === 'S3' ? 'minio' : 'public',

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
