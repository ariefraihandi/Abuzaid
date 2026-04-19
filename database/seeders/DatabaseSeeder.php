<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,        // Pastikan tabel roles terisi dulu
            UserSeeder::class,        // Lalu users
            UserDetailSeeder::class,  // Lalu detail user
            MenuSeeder::class,        // Terakhir, eksekusi pembuatan struktur menu
        ]);
    }
}