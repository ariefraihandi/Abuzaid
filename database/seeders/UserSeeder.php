<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Menggunakan firstOrCreate agar jika seeder di-run ulang, tidak terjadi duplicate entry error
        User::firstOrCreate(
            ['username' => 'administrator'], // Kondisi pencarian
            [
                'id' => Str::uuid(), // Generate UUID manual untuk berjaga-jaga
                'email' => 'admin@abuzaid-apps.com',
                'password' => Hash::make('Januari26'), // Password yang diminta
                'fullname' => 'Arief Raihandi Azka',
                'whatsapp' => '081234567890',
                'role_id' => '1', // Sesuai dengan ID Role Administrator
                'status' => 'active',
                'image' => 'default.webp',
                'jabatan' => 'Senior Web Developer',
            ]
        );
    }
}