<?php

namespace Tests\Feature;

use Tests\TestCase;

class ContentStorageConfigTest extends TestCase
{
    /**
     * STORAGE_TYPE_DATA picks where lesson files and intro videos are kept.
     */
    public function test_storage_type_selects_the_disks(): void
    {
        $expected = [
            'SERVER' => ['content', 'public'],
            's3' => ['s3', 's3'],
            'MINIO' => ['minio', 'minio'],
        ];

        foreach ($expected as $value => [$lessonDisk, $introDisk]) {
            putenv("STORAGE_TYPE_DATA={$value}");
            $_ENV['STORAGE_TYPE_DATA'] = $_SERVER['STORAGE_TYPE_DATA'] = $value;

            $config = require config_path('content.php');

            $this->assertSame($lessonDisk, $config['lesson_disk'], $value);
            $this->assertSame($introDisk, $config['intro_disk'], $value);
        }

        putenv('STORAGE_TYPE_DATA');
        unset($_ENV['STORAGE_TYPE_DATA'], $_SERVER['STORAGE_TYPE_DATA']);
    }
}
