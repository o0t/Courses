<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the demo site.
     */
    public function run(): void
    {
        $this->call([
            RoleSeedr::class,
            TagsSeeder::class,
            DemoSeeder::class,
            ArabicDemoSeeder::class,
        ]);
    }
}
