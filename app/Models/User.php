<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'id', // UUID
        'fullname',
        'username',
        'email',
        'password',
        'whatsapp',
        'role_id',        
        'image',
        'status',
        'jabatan',
        'rekening',
        'masa_kerja',
        'address',
        'old_id',
        'salary',
        'date_of_birth',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
    ];

    protected $keyType = 'string'; // UUID type

     protected static function boot()
    {
        parent::boot();

        static::creating(function ($user) {
            $user->id = Str::uuid(); // Generate UUID ketika user dibuat
        });
    }


    public function details()
    {
        return $this->hasOne(UserDetail::class, 'user_id');
    }
    
     public function role()
    {
        return $this->belongsTo(Role::class, 'role_id'); // Menunjukkan bahwa 'role_id' di user terkait dengan ID di role
    }

    public function attendances(): HasMany
    {
        // 'user_id' adalah foreign key di tabel attendances
        return $this->hasMany(Attendance::class, 'user_id');
    }

    public function perizinans(): HasMany
    {
        // Menghubungkan user ke banyak data perizinan
        return $this->hasMany(Perizinan::class, 'user_id');
    }
}
