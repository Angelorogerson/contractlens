<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Ohne WithoutModelEvents: der Slug einer API entsteht im creating-Ereignis (E-07).
     */
    public function run(): void
    {
        $this->call(DemoSeeder::class);
    }
}
