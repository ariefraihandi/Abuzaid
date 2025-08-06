<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class OldUser extends Model
{
    use HasFactory;

    // Tentukan nama tabel jika berbeda dari konvensi (tabel 'old_users')
    protected $table = 'old_users';

    // Tentukan kolom-kolom yang boleh diisi mass assignment
    protected $fillable = [
        'name', 
        'email', 
        'password', 
        'role', 
        'username', 
        'wa', 
        'image', 
        'token', 
        'address', 
        'jabatan', 
        'salary', 
        'date_of_birth', 
        'status', 
        'masa_kerja', 
        'rekening'
    ];

    // Tentukan kolom yang tidak boleh diisi secara mass assignment (opsional)
    protected $guarded = ['id']; // Misalnya, 'id' tidak dapat diisi secara mass assignment

    // Tentukan format tanggal jika diperlukan (misalnya 'created_at' dan 'updated_at')
    protected $dates = ['created_at', 'updated_at', 'date_of_birth'];

    // Tentukan tipe data untuk kolom yang memiliki format khusus
    protected $casts = [
        'salary' => 'decimal:2',  // Menangani salary sebagai desimal dengan dua tempat desimal
    ];

    // Opsional: Anda bisa menambahkan relasi jika ada, misalnya relasi dengan model lain
}
