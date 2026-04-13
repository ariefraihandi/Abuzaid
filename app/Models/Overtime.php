<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Overtime extends Model
{
    use HasFactory;

    // Hapus 'end_time' dari fillable
    protected $fillable = [
        'user_id',
        'date',
        'start_time',
        'duration',
        'reason',
        'status',
        'created_by'
    ];

    protected $keyType = 'string';
    public $incrementing = false;

    /**
     * Otomatis generate UUID saat data dibuat
     */
    protected static function boot()
    {
        parent::boot();

        static::creating(function ($model) {
            if (empty($model->{$model->getKeyName()})) {
                $model->{$model->getKeyName()} = (string) Str::uuid();
            }
        });
    }

    /**
     * Relasi balik ke Pegawai (User)
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke Admin yang membuat penugasan
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}