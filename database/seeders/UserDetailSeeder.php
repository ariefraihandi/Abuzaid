<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use App\Models\UserDetail;
use Illuminate\Support\Str;

class UserDetailSeeder extends Seeder
{
    public function run(): void
    {
        // Cari user administrator yang baru saja dibuat oleh UserSeeder
        $user = User::where('username', 'administrator')->first();

        if ($user) {
            UserDetail::firstOrCreate(
                ['user_id' => $user->id], // Hubungkan ke UUID milik user
                [
                    'id' => Str::uuid(),
                    'address' => 'Indonesia',
                    'gender' => 'male',
                    'highest_education' => 'Sarjana',
                    'selected_fields' => 'Laravel, PHP, SQL',
                ]
            );
        } else {
            $this->command->warn('User administrator tidak ditemukan! Pastikan UserSeeder sudah dijalankan.');
        }
    }
}