<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class UserDetail extends Model
{
    use HasFactory;

    // Menentukan nama tabel jika berbeda dari nama model
    protected $table = 'user_details';

    // Menentukan kolom yang dapat diisi (fillable)
    protected $fillable = [
        'id', // UUID
        'user_id', 
        'birthdate', 
        'address', 
        'gender', 
        'highest_education', 
        'selected_fields', 
        'image'
    ];

    protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = (string) Str::uuid();  // Membuat UUID secara otomatis saat create
        });
    }

    // Menghapus relasi dengan User karena tidak ada foreign key
}
