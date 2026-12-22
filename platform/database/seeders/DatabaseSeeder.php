<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/** Safe to run again at any time: it adds what is missing and never overwrites the owner's changes. */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([RoleSeeder::class, ContentSeeder::class]);
    }
}
