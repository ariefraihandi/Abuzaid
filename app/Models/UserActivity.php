<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class UserActivity extends Model
{
    protected $table = 'users_activity';

    protected $fillable = [
        'user_id',
        'activity',
        'ip_address',
        'device_info',
        'description',
    ];

    // Mengaktifkan timestamps untuk menggunakan 'created_at' dan 'updated_at'
    public $timestamps = true;

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
